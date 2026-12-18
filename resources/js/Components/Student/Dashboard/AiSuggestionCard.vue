<script setup lang="ts">
// One AI suggestion with its reason. The server's recommendation text (desc) is the reason it
// gives; the first suggestion that only repeats the hero's "resume" link is skipped.
import { computed } from 'vue'
import { ArrowRight, MessageCircle, Sparkles } from 'lucide-vue-next'
import UiCard from '@/Components/UI/UiCard.vue'
import UiBadge from '@/Components/UI/UiBadge.vue'
import UiButton from '@/Components/UI/UiButton.vue'
import UiSkeleton from '@/Components/UI/UiSkeleton.vue'
import UiEmptyState from '@/Components/UI/UiEmptyState.vue'
import { latinDigits } from '@/utils/format'
import { tr } from '@/utils/tr'

type Rec = {
  id: number | string
  type?: string
  title: string
  title_km?: string
  badge?: string
  badge_km?: string
  desc: string
  desc_km?: string
  actionLabel: string
  actionLabel_km?: string
  actionHref: string
}

const props = withDefaults(defineProps<{
  items?: Rec[]
  /** The hero's link: a suggestion that only repeats it is skipped */
  exclude?: string | null
  lang: string
  loading?: boolean
}>(), { items: () => [], exclude: null })

const km = computed(() => props.lang === 'km')
const pick = (en?: string, kh?: string) => latinDigits(km.value ? kh || en : en || kh)

const rec = computed(() => {
  const list = props.items || []
  const chosen = list.find((r) => !props.exclude || r.actionHref !== props.exclude) || list[0]
  if (!chosen) return null
  return {
    badge: pick(chosen.badge, chosen.badge_km),
    title: pick(chosen.title, chosen.title_km),
    reason: pick(chosen.desc, chosen.desc_km),
    action: pick(chosen.actionLabel, chosen.actionLabel_km),
    href: chosen.actionHref || '/student/ai-tutor/chat',
  }
})
</script>

<template>
  <UiCard
    :title="tr('dash.ai.title')"
    :action-label="tr('dash.ai.ask')"
    action-href="/student/ai-tutor/chat"
    :action-prefetch="false"
    class="flex flex-col"
    data-dash="ai"
  >
    <div v-if="loading" class="space-y-3" aria-hidden="true">
      <UiSkeleton class="h-6 w-28" />
      <UiSkeleton class="h-5 w-3/4" />
      <UiSkeleton :lines="2" />
    </div>

    <div v-else-if="rec" class="flex-1 flex flex-col items-start">
      <UiBadge tone="primary" :icon="Sparkles">{{ rec.badge || tr('dash.ai.badge') }}</UiBadge>
      <h3 class="mt-3 text-body font-semibold text-fg leading-[1.55] line-clamp-2">{{ rec.title }}</h3>
      <p class="mt-2 text-label text-fg-secondary leading-[1.7] line-clamp-3">
        <span class="font-semibold text-fg">{{ tr('dash.ai.why') }}</span>
        {{ rec.reason }}
      </p>
      <div class="mt-auto pt-4">
        <UiButton :href="rec.href" variant="secondary" size="sm" :icon-right="ArrowRight">{{ rec.action }}</UiButton>
      </div>
    </div>

    <UiEmptyState
      v-else
      compact
      :icon="MessageCircle"
      :title="tr('dash.ai.emptyTitle')"
      :description="tr('dash.ai.emptyText')"
      :action-label="tr('dash.ai.ask')"
      action-href="/student/ai-tutor/chat"
    />
  </UiCard>
</template>
