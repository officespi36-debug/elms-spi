<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import {
  GraduationCap,
  CalendarDays,
  MapPin,
  ArrowLeft,
} from 'lucide-vue-next'

interface AcademicEventItem {
  id: string
  title: string
  title_kh?: string
  type: string
  type_kh?: string
  category?: string
  date: string
  date_key?: string | null
  location?: string
  location_kh?: string
  status?: string
  description?: string
  description_kh?: string
}

const props = withDefaults(defineProps<{
  academicEvents?: AcademicEventItem[]
}>(), {
  academicEvents: () => [],
})

const isKm = computed(() => i18n.locale.value === 'km')

const selectedCategory = ref<'all' | 'term' | 'enrollment' | 'exam' | 'payment'>('all')

const filteredEvents = computed(() => {
  return (props.academicEvents || []).filter((ev) => {
    if (selectedCategory.value === 'all') return true
    return ev.category === selectedCategory.value
  })
})

const badgeClass = (category?: string) => {
  switch (category) {
    case 'exam':
      return 'bg-rose-500/12 text-rose-600 dark:text-rose-300'
    case 'payment':
      return 'bg-amber-500/12 text-amber-600 dark:text-amber-300'
    case 'enrollment':
      return 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-300'
    default:
      return 'bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff]'
  }
}
</script>

<template>
  <StudentLayout :title="isKm ? 'ព្រឹត្តិការណ៍សិក្សា' : 'Academic Events'">
    <div class="space-y-6 pb-8">
      <!-- Header -->
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff] flex items-center justify-center shrink-0">
            <GraduationCap class="w-6 h-6" />
          </div>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">
              {{ isKm ? 'ព្រឹត្តិការណ៍សិក្សា និងកាលបរិច្ឆេទសំខាន់ៗ' : 'Academic Events & Key Dates' }}
            </h1>
            <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              {{ isKm ? 'កាលបរិច្ឆេទឆ្នាំសិក្សា ឆមាស ការចុះឈ្មោះ ការប្រឡង និងថ្ងៃផុតកំណត់បង់ថ្លៃសិក្សា' : 'Official academic year terms, enrollment windows, exams, and tuition deadlines' }}
            </p>
          </div>
        </div>

        <Link
          href="/student/calendar"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#313338] transition self-start md:self-auto"
        >
          <ArrowLeft class="w-3.5 h-3.5" />
          <span>{{ isKm ? 'ត្រឡប់ទៅប្រតិទិន' : 'Back to Calendar' }}</span>
        </Link>
      </div>

      <!-- Category Filter Pills -->
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-for="cat in [
            { id: 'all', km: 'ទាំងអស់', en: 'All' },
            { id: 'term', km: 'ឆ្នាំសិក្សា / ឆមាស', en: 'Terms' },
            { id: 'enrollment', km: 'ការចុះឈ្មោះ', en: 'Enrollment' },
            { id: 'exam', km: 'ការប្រឡង', en: 'Exams' },
            { id: 'payment', km: 'បង់ថ្លៃសិក្សា', en: 'Payments' },
          ]"
          :key="cat.id"
          type="button"
          @click="selectedCategory = cat.id as any"
          :class="[
            selectedCategory === cat.id
              ? 'bg-[#7045F5] text-white shadow-sm'
              : 'bg-white dark:bg-student-panel text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-student-line hover:bg-slate-50 dark:hover:bg-student-raised',
            'px-3.5 py-2 rounded-xl text-xs font-semibold transition',
          ]"
        >
          {{ isKm ? cat.km : cat.en }}
        </button>
      </div>

      <!-- Events Grid -->
      <div
        v-if="filteredEvents.length === 0"
        class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-12 text-center"
      >
        <GraduationCap class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" />
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
          {{ isKm ? 'មិនទាន់មានព្រឹត្តិការណ៍សិក្សានៅឡើយទេ' : 'No academic events scheduled' }}
        </p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div
          v-for="ev in filteredEvents"
          :key="ev.id"
          class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 shadow-sm flex flex-col justify-between gap-3"
        >
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span :class="[badgeClass(ev.category), 'px-2.5 py-1 rounded-full text-[11px] font-semibold']">
                {{ isKm ? (ev.type_kh || ev.type) : ev.type }}
              </span>
              <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ ev.status }}</span>
            </div>

            <h3 class="text-base font-bold text-slate-900 dark:text-white">
              {{ isKm ? (ev.title_kh || ev.title) : ev.title }}
            </h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
              {{ isKm ? (ev.description_kh || ev.description) : ev.description }}
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-slate-100 dark:border-student-line text-xs text-slate-500 dark:text-slate-400">
            <span class="inline-flex items-center gap-1"><CalendarDays class="w-3.5 h-3.5" /> {{ ev.date }}</span>
            <span v-if="ev.location" class="inline-flex items-center gap-1"><MapPin class="w-3.5 h-3.5" /> {{ isKm ? (ev.location_kh || ev.location) : ev.location }}</span>
          </div>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
