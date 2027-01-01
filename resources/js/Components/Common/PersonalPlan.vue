<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { labImage } from '@/Components/Student/Lab/work'
import { canOpen } from '@/Components/Student/studentNav'
import { i18n } from '@/Services/i18n'

// What to open next, from the answers to the first questions and the person's own records.
export interface PlanCard { kind: string; code?: string; km: string; en: string; href: string; why: { km: string; en: string }; ai?: boolean }
const props = defineProps<{ cards?: PlanCard[] }>()

const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const IMAGES: Record<string, string> = { skill: 'practice', course: 'courses' }
const page = usePage<any>()
const student = computed(() => page.props.auth?.user?.role === 'student')
const planned = computed(() => !!props.cards?.some(card => card.ai))
const title = computed(() => (planned.value ? t('ផែនការដែល E-LMS AI រៀបចំឲ្យអ្នក', 'Your plan from E-LMS AI') : t('ណែនាំសម្រាប់អ្នក', 'Suggested for you')))
// A student with a plan sees all of it; one without can have it made.
const link = computed(() => {
  if (!student.value) return { href: '/welcome', name: t('កែចម្លើយ', 'Change answers') }
  if (planned.value) return { href: '/welcome/ready', name: t('មើលផែនការទាំងមូល', 'See the whole plan') }
  return canOpen('/student/ai-tutor/chat', page.props.student_permissions ?? null) ? { href: '/welcome/ready', name: t('ឲ្យ AI រៀបចំ', 'Let AI arrange it') } : { href: '/welcome', name: t('កែគោលដៅ', 'Change goals') }
})
</script>

<template>
  <section v-if="cards?.length" :aria-label="title" class="dash-glow rounded-[24px] p-5 text-(color:--d-ink)" data-plan>
    <div class="flex items-center justify-between gap-3">
      <h2 class="text-[17px] font-normal leading-relaxed">{{ title }}</h2>
      <Link :href="link.href" class="inline-flex shrink-0 min-h-11 items-center text-sm text-(color:--d-muted) underline decoration-(--d-line-strong) underline-offset-4 hover:text-(color:--d-ink) sm:min-h-6" data-plan-edit>{{ link.name }}</Link>
    </div>
    <ul class="mt-3 grid gap-3 md:grid-flow-col md:auto-cols-fr">
      <li v-for="card in cards" :key="card.href" class="min-w-0">
        <Link :href="card.href" class="flex min-h-16 min-w-0 items-center gap-3 rounded-[20px] bg-(--d-raised)/50 px-4 py-2 hover:bg-(--d-raised)" :data-plan-card="card.kind">
          <img :src="card.code ? labImage(card.code) : `/images/duo/${IMAGES[card.kind] ?? card.kind}.svg`" alt="" width="36" height="36" class="size-9 shrink-0" />
          <span class="min-w-0 flex-1"><span class="block truncate text-[15px] leading-relaxed" :title="t(card.km, card.en)">{{ t(card.km, card.en) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)" :title="t(card.why.km, card.why.en)">{{ t(card.why.km, card.why.en) }}</span></span>
          <ArrowRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
        </Link>
      </li>
    </ul>
  </section>
</template>
