<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ChevronDown } from 'lucide-vue-next'
import { glyph, labImage, programOf, say, t, type Text } from '@/Components/Student/Lab/work'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'

interface Program extends Text { key: string }
interface Lab extends Text { code: string; program: string; level: number; open: boolean; exercises: { title: Text; steps: Text[] }[]; sent: number; waiting: number; students: number }
const props = defineProps<{ programs: Program[]; labs: Lab[] }>()

const program = ref('')
const groups = computed(() => props.programs.filter(row => !program.value || row.key === program.value).map(row => ({ ...row, labs: props.labs.filter(lab => lab.program === row.key) })))
const waiting = computed(() => props.labs.reduce((sum, lab) => sum + lab.waiting, 0))
const level = (value: number) => [t('ងាយ', 'Easy'), t('មធ្យម', 'Medium'), t('ពិបាក', 'Hard')][value]
</script>

<template>
  <TeacherLayout :title="t('បន្ទប់អនុវត្តតាមជំនាញ', 'Practice labs')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-teacher-labs>
      <header class="flex flex-wrap items-center gap-4 pb-5">
        <img :src="glyph('lab')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" />
        <div class="min-w-0 flex-1"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('បន្ទប់អនុវត្តតាមជំនាញ', 'Practice labs') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('លំហាត់ដែលនិស្សិតធ្វើ និងការងារដែលបានប្រគល់ក្នុងវគ្គរបស់អ្នក', 'The exercises students do, and the work handed in to your courses') }}</p></div>
        <Link href="/teacher/practice-work" class="inline-flex h-11 items-center rounded-full border border-(--d-line-strong) px-5 text-sm hover:border-(--d-ink)" data-grade>{{ waiting ? t(`ដាក់ពិន្ទុ ${waiting}`, `Grade ${waiting}`) : t('ការងារដែលបានប្រគល់', 'Work handed in') }}</Link>
      </header>

      <p v-if="!programs.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center text-[16px] leading-relaxed" data-none>{{ t('ការិយាល័យមិនទាន់ចាត់តាំងជំនាញឲ្យអ្នកទេ។ សូមទាក់ទងអ្នកគ្រប់គ្រង។', 'The office has not given you a program yet. Please contact an administrator.') }}</p>
      <div v-if="programs.length > 1" role="group" :aria-label="t('ជំនាញ', 'Program')" class="mb-5 flex flex-wrap gap-2"><button v-for="row in [{ key: '', km: 'ទាំងអស់', en: 'All' }, ...programs]" :key="row.key" type="button" :aria-pressed="program === row.key" class="h-11 cursor-pointer rounded-full border px-4 text-sm" :class="program === row.key ? 'border-(--d-accent) text-(color:--d-ink)' : 'border-(--d-line) text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="program = row.key">{{ say(row) }}</button></div>

      <section v-for="group in groups" :key="group.key" class="mb-8" :data-program="group.key">
        <h2 class="mb-3 flex items-center gap-3 text-[18px] font-medium leading-relaxed"><img :src="programOf(group.key)?.image" alt="" width="26" height="26" class="size-[26px]" />{{ say(group) }}<span class="text-[15px] font-normal tabular-nums text-(color:--d-muted)">{{ group.labs.length }}</span></h2>
        <ul class="divide-y divide-(--d-line) overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)">
          <li v-for="lab in group.labs" :key="lab.code" :data-lab="lab.code">
            <details class="group/lab">
              <summary class="flex min-h-[68px] cursor-pointer list-none items-center gap-4 px-5 py-3 hover:bg-(--d-raised)/50 [&::-webkit-details-marker]:hidden">
                <img :src="labImage(lab.code)" alt="" width="36" height="36" class="size-9 shrink-0" />
                <span class="min-w-0 flex-1"><span class="block text-[16px] leading-relaxed">{{ say(lab) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ [lab.code, level(lab.level), t(`${lab.exercises.length} លំហាត់`, `${lab.exercises.length} exercise${lab.exercises.length === 1 ? '' : 's'}`), ...(lab.open ? [] : [t('បានបិទ', 'Closed')])].join(' · ') }}</span></span>
                <span v-if="lab.sent" class="shrink-0 text-right text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`ប្រគល់ ${lab.sent}`, `${lab.sent} handed in`) }}<span v-if="lab.waiting" class="block text-(color:--d-accent)">{{ t(`រង់ចាំពិន្ទុ ${lab.waiting}`, `${lab.waiting} to grade`) }}</span></span>
                <ChevronDown class="size-4 shrink-0 text-(color:--d-muted) group-open/lab:rotate-180" aria-hidden="true" />
              </summary>
              <div class="grid gap-x-8 gap-y-5 border-t border-(--d-line) px-5 py-5 md:grid-cols-2">
                <div v-for="(exercise, index) in lab.exercises" :key="index"><h3 class="text-[15px] font-medium leading-relaxed">{{ say(exercise.title) }}</h3><ol class="mt-1.5 list-decimal space-y-1 pl-5 text-[14px] leading-relaxed text-(color:--d-muted)"><li v-for="(row, i) in exercise.steps" :key="i">{{ say(row) }}</li></ol></div>
              </div>
            </details>
          </li>
        </ul>
      </section>
    </div>
  </TeacherLayout>
</template>
