<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, Pencil, Trash2 } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import Steps from '@/Components/Student/Lab/Steps.vue'
import ProjectBody from '@/Components/Student/Portfolio/ProjectBody.vue'
import ProjectStatus from '@/Components/Student/Portfolio/ProjectStatus.vue'
import ReviewList from '@/Components/Student/Portfolio/ReviewList.vue'
import { change, editable, keep, type Project, type Review } from '@/Components/Student/Portfolio/project'
import { bad, panel } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t, when, type Text } from '@/Components/Student/Lab/work'

const props = defineProps<{ project: Project & { mine: boolean; by: Text | null }; reviews: Review[] }>()
const project = ref({ ...props.project })
const busy = ref(false)
const problem = ref('')
const run = async (task: () => Promise<unknown>) => {
  if (busy.value) return
  busy.value = true
  problem.value = ''
  try { await task() } catch (error) { problem.value = (error as Error).message } finally { busy.value = false }
}
const show = (event: Event) => run(async () => {
  const box = event.target as HTMLInputElement
  try {
    const answer = await change(`/${project.value.id}/visibility`, 'PUT', { on_show: box.checked })
    project.value = { ...project.value, ...answer.project }
    keep(answer.project, `/student/portfolio/${project.value.id}`)
  } catch (error) { box.checked = project.value.on_show; throw error }
})
const reopen = () => {
  const ask = project.value.status === 'approved'
    ? t('កែគម្រោងនេះម្តងទៀត? វាត្រូវការគ្រូអនុម័តម្តងទៀត។', 'Change this project? The teacher has to approve it again.')
    : t('ដកគម្រោងមកកែវិញ?', 'Take the project back to change it?')
  if (confirm(ask)) void run(async () => { await change(`/${project.value.id}/reopen`, 'POST'); router.visit(`/student/portfolio/${project.value.id}/edit`, { replace: true }) })
}
const remove = () => {
  if (confirm(t('លុបគម្រោងនេះ និងឯកសាររបស់វា?', 'Delete this project and its files?'))) void run(async () => { await change(`/${project.value.id}`, 'DELETE'); router.visit('/student/portfolio', { replace: true }) })
}
const approved = computed(() => project.value.status === 'approved')
const steps = computed(() => [
  { name: t('បង្កើត', 'Create'), done: true },
  { name: t('ប្រគល់', 'Submit'), done: project.value.status !== 'draft' },
  { name: t('គ្រូពិនិត្យ', 'Teacher review'), done: approved.value },
  { name: t('បង្ហាញស្នាដៃ', 'Showcase'), done: approved.value && project.value.on_show },
])
</script>

<template>
  <StudentLayout :title="project.title">
    <div class="mx-auto w-full max-w-[1280px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-project-page>
      <header class="pb-6 pt-1">
        <Link :href="project.mine ? '/student/portfolio' : '/student/portfolio?tab=showcase'" class="inline-flex min-h-10 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ project.mine ? t('សំណុំស្នាដៃ', 'Project Portfolio') : t('បង្ហាញស្នាដៃ', 'Showcase') }}</Link>
        <div class="mt-1 flex min-w-0 items-center gap-4"><img :src="glyph('portfolio')" alt="" width="48" height="48" class="size-11 shrink-0 sm:size-12" /><div class="min-w-0"><h1 class="text-[24px] font-light leading-[1.5] [overflow-wrap:anywhere] sm:text-[32px]">{{ project.title }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ [say(project.by), say(project.course)].filter(Boolean).join(' · ') }}</p></div></div>
        <Steps v-if="project.mine" :steps="steps" class="mt-5 max-w-3xl" />
      </header>
      <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <article :class="panel"><p v-if="project.summary" class="mb-5 text-[18px] leading-relaxed text-(color:--d-muted) [overflow-wrap:anywhere]">{{ project.summary }}</p><ProjectBody :project="project" /></article>
        <aside class="min-w-0 space-y-5">
          <section :class="panel" class="space-y-4">
            <ProjectStatus :status="project.status" />
            <dl class="space-y-2 text-sm leading-relaxed"><div v-if="project.submitted_at" class="flex justify-between gap-4"><dt class="text-(color:--d-muted)">{{ t('បានប្រគល់', 'Handed in') }}</dt><dd class="text-right">{{ when(project.submitted_at) }}</dd></div><div v-if="project.reviewed_at && project.status !== 'submitted'" class="flex justify-between gap-4"><dt class="text-(color:--d-muted)">{{ t('បានពិនិត្យ', 'Reviewed') }}</dt><dd class="text-right">{{ when(project.reviewed_at) }}</dd></div></dl>
            <template v-if="project.mine">
              <label v-if="approved" class="flex cursor-pointer items-start gap-3 border-t border-(--d-line) pt-4 text-[15px] leading-relaxed"><input type="checkbox" :checked="project.on_show" :disabled="busy" class="mt-1 size-[18px] shrink-0 accent-(--d-accent)" data-on-show @change="show" />{{ t('បង្ហាញដល់និស្សិតផ្សេង', 'Show it to other students') }}</label>
              <Link v-if="editable(project.status)" :href="`/student/portfolio/${project.id}/edit`" class="dash-solid h-11 w-full px-5 text-sm"><Pencil class="size-4" aria-hidden="true" />{{ t('កែគម្រោង', 'Edit project') }}</Link>
              <button v-else type="button" class="dash-outline h-11 w-full cursor-pointer px-5 text-sm" :disabled="busy" data-reopen @click="reopen"><Pencil class="size-4" aria-hidden="true" />{{ approved ? t('កែម្តងទៀត', 'Edit again') : t('ដកមកកែវិញ', 'Take back to edit') }}</button>
              <p v-if="problem" role="alert" :class="['text-sm leading-relaxed', bad]">{{ problem }}</p>
            </template>
          </section>
          <ReviewList :reviews="reviews" />
          <button v-if="project.mine" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 px-1 text-sm text-(color:--d-muted) hover:text-[#c22744] dark:hover:text-[#ff8b9c]" :disabled="busy" data-delete @click="remove"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុបគម្រោង', 'Delete project') }}</button>
        </aside>
      </div>
    </div>
  </StudentLayout>
</template>
