<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { Check, ChevronRight, LoaderCircle, Lock, LockOpen, Pin, PinOff, Search, Trash2 } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import type { TopicRow } from '@/Components/Discussions/desk'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, t, when } from '@/Components/Student/Lab/work'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ownWords } from '@/lab/api'

const props = defineProps<{ topics: TopicRow[]; open: number | null }>()

type Tab = 'all' | 'quiet' | 'solved'
const tab = ref<Tab>('all')
const words = ref('')
const inTab = (key: Tab) => props.topics.filter(row => key === 'all' || (key === 'solved' ? row.solved : !row.solved && !row.replies.length))
const tabs = computed(() => ([['all', t('ទាំងអស់', 'All')], ['quiet', t('គ្មានចម្លើយ', 'Without a reply')], ['solved', t('ដោះស្រាយរួច', 'Solved')]] as [Tab, string][]).map(([key, name]) => ({ key, name, count: inTab(key).length })))
const shown = computed(() => { const w = words.value.trim().toLowerCase(); return inTab(tab.value).filter(row => !w || [row.title, row.body, row.course, row.course_kh, row.author.name, row.author.name_kh].some(text => text?.toLowerCase().includes(w))) })
const nameOf = (row: { name: string; name_kh: string }) => t(row.name_kh, row.name)

const openId = ref(props.open ?? 0)
const opened = computed(() => props.topics.find(row => row.id === openId.value) ?? null)
const busy = ref('')
const problem = ref('')
const said = ref('')
const sure = ref(false)
watch(openId, () => { sure.value = false; problem.value = '' })
const options = (done?: () => void) => ({
  preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' }, onFinish: () => { busy.value = '' },
  onSuccess: (page: any) => { done?.(); said.value = page.props.flash?.success ? ownWords(page.props.flash.success, isKm()) : '' },
  onError: (errors: Record<string, string>) => { problem.value = ownWords(String(Object.values(errors)[0]), isKm()) },
})
const change = (data: { pinned?: boolean; locked?: boolean }) => { busy.value = Object.keys(data)[0]; router.patch(`/admin/discussions/topics/${openId.value}`, data, options()) }
const remove = () => {
  if (!sure.value) { sure.value = true; return }
  busy.value = 'delete'
  router.delete(`/admin/discussions/topics/${openId.value}`, options(() => { openId.value = 0 }))
}
</script>

<template>
  <AdminLayout plain :title="t('ការពិភាក្សា', 'Discussions')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-topics>
      <header class="flex flex-wrap items-center justify-between gap-4 pb-5">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('discussion')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('ការពិភាក្សា', 'Discussions') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ប្រធានបទដែលនិស្សិត និងគ្រូបើកក្នុងវគ្គសិក្សា', 'Topics students and teachers opened in their courses') }}</p></div></div>
        <label v-if="topics.length" class="relative block w-full sm:w-80"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('ប្រធានបទ ឈ្មោះ ឬវគ្គ', 'Topic, name or course')" /></label>
      </header>
      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>
      <p v-if="said" role="status" class="sr-only" data-said>{{ said }}</p>

      <section class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4">
        <ul v-if="shown.length" class="divide-y divide-(--d-line)"><li v-for="row in shown" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-topic="row.id" @click="openId = row.id">
          <PersonAvatar :name="row.author.name" class="size-11" />
          <span class="grid min-w-0 flex-1 gap-x-6 gap-y-1 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_9rem] lg:items-center"><span class="min-w-0"><span class="flex min-w-0 items-center gap-2 text-[15px] font-medium leading-relaxed"><Pin v-if="row.pinned" class="size-4 shrink-0 text-(color:--d-accent)" :aria-label="t('បានខ្ទាស់', 'Pinned')" /><Lock v-if="row.locked" class="size-4 shrink-0 text-(color:--d-muted)" :aria-label="t('បានបិទ', 'Closed')" /><span class="truncate">{{ row.title }}</span></span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ nameOf(row.author) }} · {{ when(row.active_at) }}</span></span>
            <span class="block min-w-0 truncate text-[15px] leading-relaxed">{{ t(row.course_kh, row.course) }}</span>
            <span class="text-sm leading-relaxed" :class="row.solved ? 'text-(color:--d-done)' : row.replies.length ? 'text-(color:--d-muted)' : 'text-(color:--d-accent)'">{{ row.solved ? t('ដោះស្រាយរួច', 'Solved') : row.replies.length ? t(`ចម្លើយ ${row.replies.length}`, `${row.replies.length} ${row.replies.length === 1 ? 'reply' : 'replies'}`) : t('គ្មានចម្លើយ', 'No reply yet') }}</span></span>
          <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
        <div v-else class="px-3 py-14 text-center" data-none><img :src="glyph('discussion')" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-4 text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : topics.length ? t('គ្មានប្រធានបទនៅទីនេះទេ', 'No topics here') : t('មិនទាន់មានអ្នកបើកប្រធានបទទេ។ ពេលនិស្សិត ឬគ្រូបើក វានឹងបង្ហាញនៅទីនេះ។', 'Nobody has opened a topic yet. They appear here when a student or a teacher does.') }}</p></div>
      </section>

      <PanelDialog :open="!!opened" wide :title="opened?.title ?? ''" :note="opened ? `${t(opened.course_kh, opened.course)} · ${when(opened.at)}` : ''" :image="glyph('discussion')" @close="openId = 0">
        <ol v-if="opened" class="space-y-5">
          <li v-for="(row, i) in [{ ...opened.author, id: 0, text: opened.body ?? '', at: opened.at }, ...opened.replies]" :key="i" class="flex gap-3.5"><PersonAvatar :name="row.name" class="size-10" /><div class="min-w-0 flex-1"><p class="text-[14px] leading-relaxed"><span class="font-medium">{{ nameOf(row) }}</span><span v-if="row.teacher" class="text-(color:--d-accent)"> · {{ t('គ្រូ', 'Teacher') }}</span><span class="text-(color:--d-muted)"> · {{ when(row.at) }}</span></p><p class="whitespace-pre-line text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ row.text }}</p></div></li>
        </ol>
        <p v-if="problem" role="alert" class="mt-3 text-sm" :class="bad">{{ problem }}</p>
        <template v-if="opened" #actions>
          <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="!!busy" data-pin @click="change({ pinned: !opened.pinned })"><component :is="opened.pinned ? PinOff : Pin" class="size-4" aria-hidden="true" />{{ opened.pinned ? t('ដោះខ្ទាស់', 'Unpin') : t('ខ្ទាស់ខាងលើ', 'Pin to the top') }}</button>
          <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="!!busy" data-lock @click="change({ locked: !opened.locked })"><component :is="opened.locked ? LockOpen : Lock" class="size-4" aria-hidden="true" />{{ opened.locked ? t('បើកឲ្យឆ្លើយវិញ', 'Allow replies') : t('បិទការឆ្លើយ', 'Close replies') }}</button>
          <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :class="bad" :disabled="!!busy" data-delete @click="remove"><LoaderCircle v-if="busy === 'delete'" class="size-4 animate-spin" aria-hidden="true" /><component :is="sure ? Check : Trash2" v-else class="size-4" aria-hidden="true" />{{ sure ? t('បាទ លុបជាមួយចម្លើយទាំងអស់', 'Yes, delete with all replies') : t('លុបប្រធានបទ', 'Delete the topic') }}</button>
        </template>
      </PanelDialog>
    </div>
  </AdminLayout>
</template>
