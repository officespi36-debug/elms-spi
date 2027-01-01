<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'

// What to open next, from the answers to the first questions and the person's own records.
export interface PlanCard { kind: string; code?: string; km: string; en: string; href: string; why: { km: string; en: string } }
defineProps<{ cards?: PlanCard[] }>()

const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const IMAGES: Record<string, string> = { skill: 'practice', course: 'courses' }
const page = usePage<any>()
const edit = computed(() => (page.props.auth?.user?.role === 'student' ? t('កែគោលដៅ', 'Change goals') : t('កែចម្លើយ', 'Change answers')))
</script>

<template>
  <section v-if="cards?.length" :aria-label="t('ណែនាំសម្រាប់អ្នក', 'Suggested for you')" class="rounded-[24px] border border-(--d-line) bg-(--d-panel) p-4 text-(color:--d-ink)" data-plan>
    <div class="flex items-center justify-between gap-3">
      <h2 class="text-[15px] font-medium leading-relaxed">{{ t('ណែនាំសម្រាប់អ្នក', 'Suggested for you') }}</h2>
      <Link href="/welcome" class="inline-flex min-h-11 items-center text-sm text-(color:--d-muted) underline decoration-(--d-line-strong) underline-offset-4 hover:text-(color:--d-ink) sm:min-h-6" data-plan-edit>{{ edit }}</Link>
    </div>
    <ul class="mt-2 grid gap-2 md:grid-cols-3">
      <li v-for="card in cards" :key="card.href" class="min-w-0">
        <Link :href="card.href" class="flex min-h-14 min-w-0 items-center gap-3 rounded-2xl bg-(--d-raised)/50 px-3 py-2 hover:bg-(--d-raised)" :data-plan-card="card.kind">
          <img :src="`/images/duo/${IMAGES[card.kind] ?? card.kind}.svg`" alt="" width="32" height="32" class="size-8 shrink-0" />
          <span class="min-w-0 flex-1"><span class="block truncate text-[15px] leading-relaxed" :title="t(card.km, card.en)">{{ t(card.km, card.en) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)" :title="t(card.why.km, card.why.en)">{{ t(card.why.km, card.why.en) }}</span></span>
          <ArrowRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
        </Link>
      </li>
    </ul>
  </section>
</template>
