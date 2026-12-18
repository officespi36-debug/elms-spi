<script setup lang="ts">
// Latest announcements, pinned first as the server orders them. Unread and important are said
// in words (badge text / screen-reader text) as well as shown with a dot and colour.
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { AlertTriangle, Megaphone, Pin } from 'lucide-vue-next'
import UiCard from '@/Components/UI/UiCard.vue'
import UiBadge from '@/Components/UI/UiBadge.vue'
import UiSkeleton from '@/Components/UI/UiSkeleton.vue'
import UiEmptyState from '@/Components/UI/UiEmptyState.vue'
import { formatShortDate, latinDigits } from '@/utils/format'
import { tr } from '@/utils/tr'

type Item = {
  id: number
  title_en: string
  title_kh: string
  body_en: string
  body_kh: string
  priority?: string
  is_pinned?: boolean
  is_read?: boolean
  created_at?: string
  href?: string
}

const props = withDefaults(defineProps<{
  items?: Item[]
  unread?: number
  lang: string
  loading?: boolean
  max?: number
}>(), { items: () => [], unread: 0, max: 3 })

const km = computed(() => props.lang === 'km')

const rows = computed(() =>
  (props.items || []).slice(0, props.max).map((a) => ({
    id: a.id,
    href: a.href || '/student/notifications/announcements',
    title: latinDigits(km.value ? a.title_kh || a.title_en : a.title_en || a.title_kh),
    body: latinDigits(km.value ? a.body_kh || a.body_en : a.body_en || a.body_kh),
    date: formatShortDate(a.created_at, props.lang),
    unread: a.is_read === false,
    pinned: !!a.is_pinned,
    important: a.priority === 'high' || a.priority === 'urgent',
  })),
)
</script>

<template>
  <UiCard
    :title="tr('dash.news.title')"
    :subtitle="unread > 0 ? tr('dash.news.unread', { n: unread }) : undefined"
    :action-label="tr('dash.news.all')"
    action-href="/student/notifications/announcements"
    data-dash="news"
  >
    <ul v-if="loading" class="space-y-4" aria-hidden="true">
      <li v-for="n in 3" :key="n" class="space-y-2"><UiSkeleton class="h-4 w-4/5" /><UiSkeleton class="h-3 w-full" /></li>
    </ul>

    <ul v-else-if="rows.length" class="-mx-2 divide-y divide-border" role="list">
      <li v-for="a in rows" :key="a.id">
        <Link
          :href="a.href"
          prefetch="hover"
          cache-for="30s"
          class="group flex gap-3 px-2 py-3 rounded-control hover:bg-hover focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-2"
        >
          <span class="mt-2 w-2 h-2 shrink-0 rounded-full" :class="a.unread ? 'bg-primary' : 'bg-transparent'" aria-hidden="true"></span>
          <span class="min-w-0 flex-1">
            <span class="flex items-start gap-2">
              <span class="min-w-0 flex-1 text-label font-semibold text-fg leading-[1.6] line-clamp-2 group-hover:text-primary">
                <span v-if="a.unread" class="sr-only">{{ tr('dash.news.unreadOne') }}:</span>
                {{ a.title }}
              </span>
              <Pin v-if="a.pinned" class="w-4 h-4 mt-1 shrink-0 text-fg-muted" :stroke-width="2" :aria-label="tr('dash.news.pinned')" role="img" />
            </span>
            <span class="mt-0.5 block text-caption text-fg-secondary leading-[1.7] line-clamp-2">{{ a.body }}</span>
            <span class="mt-1.5 flex flex-wrap items-center gap-2">
              <UiBadge v-if="a.important" tone="danger" :icon="AlertTriangle">{{ tr('dash.news.important') }}</UiBadge>
              <span class="text-caption text-fg-muted tabular-nums">{{ a.date }}</span>
            </span>
          </span>
        </Link>
      </li>
    </ul>

    <UiEmptyState
      v-else
      compact
      :icon="Megaphone"
      :title="tr('dash.news.emptyTitle')"
      :description="tr('dash.news.emptyText')"
    />
  </UiCard>
</template>
