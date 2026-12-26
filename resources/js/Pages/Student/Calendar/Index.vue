<script setup lang="ts">
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { Download } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CalendarView from '@/Components/Student/Calendar/CalendarView.vue'
import EntryDetail from '@/Components/Student/Calendar/EntryDetail.vue'
import { canOpen } from '@/Components/Student/studentNav'
import { longDate, nowParts, t } from '@/Components/Calendar/dates'
import type { CalendarItem, Entry } from '@/Components/Student/Calendar/types'
import { i18n } from '@/Services/i18n'

defineProps<{ items: CalendarItem[] }>()
const page = usePage<any>()
const mayOpen = (href: string) => canOpen(href, page.props.student_permissions ?? null)
const opened = ref<Entry | null>(null)
const today = nowParts().date
const exportAll = computed(() => `/student/calendar/export?lang=${i18n.locale.value}`)
</script>

<template>
  <StudentLayout :title="t('ប្រតិទិន និងកាលវិភាគ', 'Calendar & Schedule')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 notranslate" translate="no">
      <header class="flex flex-wrap items-end justify-between gap-5 pb-7 pt-2">
        <div class="flex min-w-0 items-center gap-4">
          <img :src="'/images/glyphs/calendar.svg'" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
          <div class="min-w-0">
          <h1 class="text-[30px] font-light leading-[1.5] text-(color:--d-ink) sm:text-[42px] sm:leading-[1.45]">{{ t('ប្រតិទិន និងកាលវិភាគ', 'Calendar & Schedule') }}</h1>
          <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ longDate(today) }}</p>
          </div>
        </div>
        <a v-if="items.length" :href="exportAll" download class="dash-outline h-11 px-5 text-sm" :title="t('ទាញយកប្រតិទិន', 'Export calendar')" :data-tip-note="t('ឯកសារ .ics សម្រាប់ Google Calendar ទូរស័ព្ទ ឬ Outlook', 'An .ics file for Google Calendar, your phone or Outlook')"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយកប្រតិទិន', 'Export calendar') }}</a>
      </header>

      <CalendarView
        :items="items"
        :empty-note="t('ម៉ោងរៀន និងបន្ទប់នឹងបង្ហាញនៅទីនេះ ពេលសាលាផ្សាយកាលវិភាគ។', 'Class times and rooms appear here once the school publishes the timetable.')"
        :ahead-note="t('មិនទាន់មានអ្វីខាងមុខទេ។ កាលវិភាគនឹងបង្ហាញនៅទីនេះ ពេលសាលាផ្សាយ។', 'Nothing coming up. The timetable appears here once the school publishes it.')"
        @open="opened = $event"
      />
    </div>
    <EntryDetail :entry="opened" :may-open="mayOpen" @close="opened = null" />
  </StudentLayout>
</template>
