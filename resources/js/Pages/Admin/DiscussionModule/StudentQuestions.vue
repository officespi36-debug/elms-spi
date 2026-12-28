<script setup lang="ts">
import { computed, ref } from 'vue'
import { ChevronRight, Search } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import type { QuestionRow } from '@/Components/Discussions/desk'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t, when, type Text } from '@/Components/Student/Lab/work'
import AdminLayout from '@/Layouts/AdminLayout.vue'

interface Row extends QuestionRow { teacher: Text | null }
const props = defineProps<{ questions: Row[] }>()

type Tab = 'waiting' | 'answered'
const tab = ref<Tab>('waiting')
const words = ref('')
const inTab = (key: Tab) => props.questions.filter(row => (row.state === 'waiting') === (key === 'waiting'))
const tabs = computed(() => ([['waiting', t('រង់ចាំចម្លើយ', 'Waiting for an answer')], ['answered', t('បានឆ្លើយ', 'Answered')]] as [Tab, string][]).map(([key, name]) => ({ key, name, count: inTab(key).length })))
const shown = computed(() => { const w = words.value.trim().toLowerCase(); return inTab(tab.value).filter(row => !w || [row.title, row.detail, row.course, row.course_kh, row.student, row.student_kh, row.teacher?.km, row.teacher?.en, row.code].some(text => text?.toLowerCase().includes(w))) })
const who = (row: Row) => t(row.student_kh ?? '', row.student ?? '')
const days = (row: Row) => Math.floor((Date.now() - Date.parse(row.asked_at ?? '')) / 86_400_000)
const age = (row: Row) => (row.state !== 'waiting' ? t('បានឆ្លើយ', 'Answered') : !(days(row) > 0) ? t('ថ្ងៃនេះ', 'Today') : t(`រង់ចាំ ${days(row)} ថ្ងៃ`, `Waiting ${days(row)} day${days(row) === 1 ? '' : 's'}`))

const openId = ref(0)
const opened = computed(() => props.questions.find(row => row.id === openId.value) ?? null)
</script>

<template>
  <AdminLayout plain :title="t('សំណួរនិស្សិត', 'Student questions')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-questions>
      <header class="flex flex-wrap items-center justify-between gap-4 pb-5">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('quiz')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('សំណួរនិស្សិត', 'Student questions') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សំណួរដែលនិស្សិតផ្ញើទៅគ្រូ។ រង់ចាំយូរជាងគេនៅខាងលើ។', 'Questions students sent to their teachers. The longest waiting is on top.') }}</p></div></div>
        <label v-if="questions.length" class="relative block w-full sm:w-80"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('សំណួរ ឈ្មោះ ឬវគ្គ', 'Question, name or course')" /></label>
      </header>
      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-8 border-b border-(--d-line)"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>

      <section class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4">
        <ul v-if="shown.length" class="divide-y divide-(--d-line)"><li v-for="row in shown" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-question="row.id" @click="openId = row.id">
          <PersonAvatar :name="row.student" class="size-11" />
          <span class="grid min-w-0 flex-1 gap-x-6 gap-y-1 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_9rem] lg:items-center"><span class="min-w-0"><span class="block truncate text-[15px] font-medium leading-relaxed">{{ row.title }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ who(row) }} · {{ when(row.asked_at) }}</span></span>
            <span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ t(row.course_kh, row.course) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.teacher ? say(row.teacher) : t('មិនទាន់មានគ្រូ', 'No teacher yet') }}</span></span>
            <span class="text-sm leading-relaxed" :class="row.state === 'waiting' ? 'text-(color:--d-accent)' : 'text-(color:--d-done)'">{{ age(row) }}</span></span>
          <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
        <div v-else class="px-3 py-14 text-center" data-none><img :src="glyph('quiz')" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-4 text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : tab === 'waiting' ? t('គ្មានសំណួររង់ចាំចម្លើយទេ', 'No question is waiting') : t('មិនទាន់មានចម្លើយទេ', 'Nothing has been answered yet') }}</p></div>
      </section>

      <PanelDialog :open="!!opened" :title="opened?.title ?? ''" :note="opened ? `${t(opened.course_kh, opened.course)}${opened.lesson ? ` · ${t(opened.lesson_kh ?? opened.lesson, opened.lesson)}` : ''}` : ''" :image="glyph('quiz')" @close="openId = 0">
        <div v-if="opened" class="space-y-5">
          <div class="flex gap-3.5"><PersonAvatar :name="opened.student" class="size-10" /><div class="min-w-0 flex-1"><p class="text-[14px] leading-relaxed"><span class="font-medium">{{ who(opened) }}</span><span class="text-(color:--d-muted)"> · {{ when(opened.asked_at) }}</span></p><p class="whitespace-pre-line text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ opened.detail || opened.title }}</p></div></div>
          <div v-if="opened.answer" class="flex gap-3.5"><PersonAvatar :name="opened.answered_by" class="size-10" /><div class="min-w-0 flex-1"><p class="text-[14px] leading-relaxed"><span class="font-medium">{{ opened.answered_by }}</span><span class="text-(color:--d-muted)"> · {{ when(opened.answered_at) }}</span></p><p class="whitespace-pre-line text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ opened.answer }}</p></div></div>
          <p v-else class="rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed">{{ opened.teacher ? t(`${say(opened.teacher)} មិនទាន់ឆ្លើយទេ។`, `${say(opened.teacher)} has not answered yet.`) : t('វគ្គនេះមិនទាន់មានគ្រូ ដូច្នេះគ្មានអ្នកឆ្លើយទេ។', 'This course has no teacher yet, so nobody can answer.') }}</p>
        </div>
      </PanelDialog>
    </div>
  </AdminLayout>
</template>
