<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { CheckCheck, FileText, LoaderCircle, Search } from 'lucide-vue-next'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, t, when } from '@/Components/Student/Lab/work'
import NotificationList, { type NotificationItem } from '@/Components/Student/Topbar/NotificationList.vue'
import { useNotificationRead } from '@/composables/useNotificationRead'
import StudentLayout from '@/Layouts/StudentLayout.vue'

type Tab = 'all' | 'unread' | 'announcements' | 'assignments'
const props = defineProps<{ tab: Tab; open: string | null; items: NotificationItem[] }>()

const { isRead, setRead, markAll } = useNotificationRead()
const state = (item: NotificationItem) => ({ notification_key: item.key!, is_read: item.read })
const rows = computed(() => props.items.map(item => ({ ...item, read: isRead(state(item)) })))

const tab = ref<Tab>(props.tab)
watch(() => props.tab, value => { tab.value = value })
// What was unread when the tab was opened stays in it, so a row does not vanish under the pointer.
const kept = ref(new Set<string>())
const show = (key: Tab) => {
  tab.value = key
  kept.value = new Set(rows.value.filter(row => !row.read).map(row => row.key!))
  window.history.replaceState(window.history.state, '', `/student/notifications${key === 'all' ? '' : `?tab=${key}`}`)
}
kept.value = new Set(rows.value.filter(row => !row.read).map(row => row.key!))

const WORK = ['assignment', 'quiz', 'feedback']
const lists = computed<Record<Tab, NotificationItem[]>>(() => ({
  all: rows.value,
  unread: rows.value.filter(row => !row.read || kept.value.has(row.key!)),
  announcements: rows.value.filter(row => row.type === 'announcement'),
  assignments: rows.value.filter(row => WORK.includes(row.type)),
}))
const unread = computed(() => rows.value.filter(row => !row.read).length)
const tabs = computed(() => [
  { key: 'all' as const, name: t('ទាំងអស់', 'All'), count: rows.value.length },
  { key: 'unread' as const, name: t('មិនទាន់អាន', 'Unread'), count: unread.value },
  { key: 'announcements' as const, name: t('សេចក្តីប្រកាស', 'Announcements'), count: lists.value.announcements.length },
  { key: 'assignments' as const, name: t('ដំណឹងកិច្ចការ', 'Assignment alerts'), count: lists.value.assignments.length },
])

const words = ref('')
const STEP = 40
const limit = ref(STEP)
watch([tab, words], () => { limit.value = STEP })
const shown = computed(() => {
  const w = words.value.trim().toLowerCase()
  return lists.value[tab.value].filter(row => !w || [row.title_km, row.title_en, row.desc_km, row.desc_en, row.body_km, row.body_en, row.label_km, row.label_en].some(text => text?.toLowerCase().includes(w)))
})

// Rows without a page of their own are read here; the others lead to the feature they are about.
const reading = ref<string | null>(null)
const read = computed(() => rows.value.find(row => row.key === reading.value && row.body_km !== undefined) ?? null)
const open = async (item: NotificationItem) => {
  if (item.body_km !== undefined) {
    reading.value = item.key!
    setRead(state(item))
    return
  }
  await setRead(state(item))
  if (item.link) router.visit(item.link)
}
watch(() => props.open, key => { const row = key && rows.value.find(item => item.key === key && item.body_km !== undefined); if (row) open(row) }, { immediate: true })

const saving = ref(false)
const readAll = async () => {
  saving.value = true
  if (await markAll(rows.value.map(state), true)) kept.value = new Set()
  saving.value = false
}
interface File { name: string; url?: string; note: string }
const files = computed<File[]>(() => (read.value?.files ?? []).map(raw => (typeof raw === 'string' ? { name: raw, note: '' } : {
  name: raw.name || raw.file_name || t('ឯកសារ', 'File'), note: [raw.size, raw.type].filter(Boolean).join(' · '),
  url: typeof raw.url === 'string' && /^(https?:\/\/|\/(?!\/))/.test(raw.url) ? raw.url : undefined,
})))
// Announcements may hold simple formatting; only the text is shown.
const plain = (html: string) => {
  if (!/<[a-z]/i.test(html)) return html
  return new DOMParser().parseFromString(html.replace(/<(br|\/p|\/li|\/h\d|\/div)[^>]*>/gi, '\n$&'), 'text/html').body.textContent?.replace(/\n{3,}/g, '\n\n').trim() ?? ''
}
</script>

<template>
  <StudentLayout :title="t('ការជូនដំណឹង', 'Notifications')">
    <div class="mx-auto w-full max-w-[1080px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-notifications>
      <header class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4 pb-5 pt-2">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('bell')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0"><h1 class="text-[28px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ការជូនដំណឹង', 'Notifications') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)" data-unread>{{ unread ? t(`មិនទាន់អាន ${unread}`, `${unread} unread`) : t('អ្នកបានអានអស់ហើយ', 'You have read everything') }}</p></div></div>
        <button v-if="unread" type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="saving" data-read-all @click="readAll"><LoaderCircle v-if="saving" class="size-4 animate-spin" aria-hidden="true" /><CheckCheck v-else class="size-4" aria-hidden="true" />{{ t('សម្គាល់ថាអានទាំងអស់', 'Mark all as read') }}</button>
      </header>

      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="show(row.key)">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>

      <label v-if="rows.length > 8" class="relative mt-5 block"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('ស្វែងរកការជូនដំណឹង', 'Search notifications')" /></label>

      <section class="mt-5 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-2 pb-2 sm:px-3">
        <NotificationList v-if="shown.length" :items="shown.slice(0, limit)" :lang="isKm() ? 'km' : 'en'" @open="open" />
        <div v-else class="px-6 py-16 text-center" data-none><img :src="glyph(tab === 'announcements' ? 'announcement' : tab === 'assignments' ? 'assignment' : 'bell')" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-4 text-[17px] leading-relaxed">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : tab === 'unread' ? t('អ្នកបានអានអស់ហើយ', 'You have read everything') : t('មិនទាន់មានការជូនដំណឹងនៅទីនេះទេ', 'Nothing here yet') }}</p></div>
        <p v-if="shown.length > limit" class="px-3 py-3"><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" @click="limit += STEP">{{ t(`បង្ហាញបន្ថែម (នៅសល់ ${shown.length - limit})`, `Show more (${shown.length - limit} left)`) }}</button></p>
      </section>
    </div>

    <PanelDialog :open="!!read" :title="read ? t(read.title_km, read.title_en) : ''" :note="read ? [t(read.label_km ?? '', read.label_en ?? ''), read.from, when(read.created_at ?? null)].filter(Boolean).join(' · ') : ''" :image="glyph(read?.type === 'announcement' ? 'announcement' : 'bell')" @close="reading = null">
      <template v-if="read">
        <p class="whitespace-pre-line text-[16px] leading-[1.85] [overflow-wrap:anywhere]" data-body>{{ plain(t(read.body_km ?? '', read.body_en ?? '')) }}</p>
        <ul v-if="files.length" class="mt-6 space-y-2.5"><li v-for="file in files" :key="file.name"><component :is="file.url ? 'a' : 'div'" v-bind="file.url ? { href: file.url, target: '_blank', rel: 'noopener noreferrer' } : {}" class="flex min-h-12 items-center gap-3 rounded-xl border border-(--d-line) px-4 py-2.5 text-[15px] leading-relaxed" :class="file.url && 'hover:border-(--d-line-strong)'"><FileText class="size-5 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span class="min-w-0"><span class="block truncate">{{ file.name }}</span><span v-if="file.note" class="block text-[13px] text-(color:--d-muted)">{{ file.note }}</span></span></component></li></ul>
      </template>
    </PanelDialog>
  </StudentLayout>
</template>
