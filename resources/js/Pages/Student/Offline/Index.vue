<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CheckCircle2, Download, Smartphone, Trash2, Wifi, WifiOff } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { canInstall, installApp, isInstalled } from '@/offline/install'
import { deleteOfflineCourse, getAllOfflineCourses, type OfflineCourseRecord } from '@/offline/sync'
import StudentLayout from '@/Layouts/StudentLayout.vue'

const isKm = computed(() => i18n.locale.value === 'km')
const t = (km: string, en: string) => (isKm.value ? km : en)
const title = computed(() => t('រៀនក្រៅបណ្តាញ / PWA', 'Offline Learning / PWA'))

const isOnline = ref(navigator.onLine)
const readOnline = () => { isOnline.value = navigator.onLine }

const courses = ref<OfflineCourseRecord[]>([])
const isLoading = ref(true)
const removingId = ref<number | null>(null)
const removeFailed = ref(false)
const load = async () => {
  courses.value = (await getAllOfflineCourses()).sort((a, b) => b.downloadedAt - a.downloadedAt)
  isLoading.value = false
}
const remove = async (id: number) => {
  removingId.value = id
  removeFailed.value = !(await deleteOfflineCourse(id))
  await load()
  removingId.value = null
}
const savedOn = (time: number) => new Date(time).toLocaleDateString('en-GB')

onMounted(() => {
  load()
  window.addEventListener('online', readOnline)
  window.addEventListener('offline', readOnline)
})
onUnmounted(() => {
  window.removeEventListener('online', readOnline)
  window.removeEventListener('offline', readOnline)
})

const panel = 'rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel'
</script>

<template>
  <StudentLayout :title="title" :breadcrumbs="[{ label: 'Dashboard', href: '/student/dashboard' }, { label: title }]">
    <div class="space-y-6 pb-8">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ title }}</h1>
        <p role="status" class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
          <Wifi v-if="isOnline" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
          <WifiOff v-else class="w-4 h-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />
          {{ isOnline ? t('មានអ៊ីនធឺណិត', 'Online') : t('គ្មានអ៊ីនធឺណិត', 'Offline') }}
        </p>
      </header>

      <section :class="[panel, 'flex flex-col gap-5 p-6 sm:flex-row sm:items-center']">
        <Smartphone class="w-9 h-9 shrink-0 text-blue-600 dark:text-blue-300" aria-hidden="true" />
        <div class="min-w-0 flex-1">
          <h2 class="font-semibold text-slate-900 dark:text-white">{{ t('ដំឡើង E-LMS ជាកម្មវិធី', 'Install E-LMS as an app') }}</h2>
          <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            <template v-if="isInstalled">{{ t('កម្មវិធីនេះត្រូវបានដំឡើងនៅលើឧបករណ៍របស់អ្នករួចហើយ។', 'The app is installed on this device.') }}</template>
            <template v-else-if="canInstall">{{ t('បើក E-LMS ពីអេក្រង់ដើម ដោយមិនចាំបាច់បើកកម្មវិធីរុករក។', 'Open E-LMS from your home screen, without the browser.') }}</template>
            <template v-else>{{ t('នៅលើ Android ឬកុំព្យូទ័រ សូមបើកម៉ឺនុយ Chrome ឬ Edge រួចជ្រើស «Install app»។ នៅលើ iPhone សូមចុច Share ក្នុង Safari រួចជ្រើស «Add to Home Screen»។', 'On Android or a computer, open the Chrome or Edge menu and choose “Install app”. On iPhone, tap Share in Safari, then “Add to Home Screen”.') }}</template>
          </p>
        </div>
        <CheckCircle2 v-if="isInstalled" class="w-6 h-6 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
        <button v-else-if="canInstall" type="button" class="inline-flex items-center justify-center gap-2 h-11 px-5 shrink-0 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors cursor-pointer" @click="installApp">
          <Download class="w-4 h-4" aria-hidden="true" />{{ t('ដំឡើង', 'Install') }}
        </button>
      </section>

      <section aria-labelledby="offline-courses">
        <h2 id="offline-courses" class="text-base font-semibold text-slate-900 dark:text-white">{{ t('វគ្គសិក្សាដែលបានរក្សាទុកក្នុងឧបករណ៍នេះ', 'Courses saved on this device') }}</h2>
        <p class="mt-1 mb-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
          {{ t('ព័ត៌មានមេរៀនត្រូវបានរក្សាទុក នៅពេលអ្នកបើកវគ្គសិក្សា។ ការបើកទំព័រវគ្គសិក្សា និងវីដេអូ នៅតែត្រូវការអ៊ីនធឺណិត។', 'Lesson information is saved when you open a course. Opening a course page or a video still needs the internet.') }}
        </p>
        <p v-if="removeFailed" role="alert" class="mb-3 text-sm font-medium text-red-700 dark:text-red-300">{{ t('មិនអាចលុបបានទេ។ សូមព្យាយាមម្តងទៀត។', 'Could not remove the course. Please try again.') }}</p>

        <div v-if="isLoading" :class="[panel, 'h-20 animate-pulse']" aria-hidden="true"></div>
        <ul v-else-if="courses.length" role="list" :class="[panel, 'divide-y divide-slate-200 dark:divide-student-line']">
          <li v-for="course in courses" :key="course.id" class="flex items-center justify-between gap-4 px-5 py-4">
            <div class="min-w-0">
              <Link :href="`/student/learn/${course.id}`" class="font-medium text-slate-900 dark:text-white hover:underline underline-offset-4 break-words">{{ course.title }}</Link>
              <p class="text-sm text-slate-600 dark:text-slate-300">
                {{ t(`${course.totalLessons ?? 0} មេរៀន`, `${course.totalLessons ?? 0} lessons`) }} · {{ t('រក្សាទុក', 'Saved') }} {{ savedOn(course.downloadedAt) }}
              </p>
            </div>
            <button type="button" :disabled="removingId !== null" :aria-label="`${t('លុបចេញពីឧបករណ៍', 'Remove from device')}: ${course.title}`" class="flex w-11 h-11 shrink-0 items-center justify-center rounded-full text-slate-500 dark:text-slate-300 hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-500/15 dark:hover:text-red-300 transition-colors cursor-pointer disabled:opacity-50" @click="remove(course.id)">
              <Trash2 class="w-[18px] h-[18px]" aria-hidden="true" />
            </button>
          </li>
        </ul>
        <div v-else :class="[panel, 'px-5 py-5 text-sm text-slate-600 dark:text-slate-300']">
          {{ t('មិនទាន់មានវគ្គសិក្សាដែលបានរក្សាទុកទេ។', 'No courses saved yet.') }}
          <Link href="/student/my-courses/enrolled" class="font-medium text-blue-700 dark:text-blue-300 hover:underline">{{ t('ទៅវគ្គសិក្សារបស់ខ្ញុំ', 'Go to my courses') }}</Link>
        </div>
      </section>
    </div>
  </StudentLayout>
</template>
