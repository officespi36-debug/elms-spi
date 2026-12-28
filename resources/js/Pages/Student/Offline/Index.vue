<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, shallowRef } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { ArrowRight, Check, Download, LoaderCircle, Lock, RefreshCw, Trash2, Wifi, WifiOff, X } from 'lucide-vue-next'
import LessonReader from '@/Components/Student/Offline/LessonReader.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, plain, primary, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t } from '@/Components/Student/Lab/work'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { ownWords, request } from '@/lab/api'
import { NoSpace, saveLesson, type Saving } from '@/offline/download'
import { canInstall, installApp, isInstalled } from '@/offline/install'
import { saveShell } from '@/offline/shell'
import { dropProgress, removeLesson, savedLessons, type OfflineCourse, type OfflineLesson, type SavedLesson } from '@/offline/store'
import { loadWaiting, syncProgress, syncState, waiting } from '@/offline/sync'

// Nothing on this page comes with the page itself, so the kept copy opens without internet.
const page = usePage<any>()
const me = computed<any>(() => page.props.auth?.user ?? {})
const online = ref(navigator.onLine)

// ---- Saved lessons
const lessons = ref<SavedLesson[]>([])
const ready = ref(false)
const blocked = ref(false)
const room = ref<{ used: number; free: number } | null>(null)
const reload = async () => {
  try { lessons.value = await savedLessons(me.value.id); blocked.value = false } catch { blocked.value = true }
  ready.value = true
  const space = await navigator.storage?.estimate?.().catch(() => null)
  room.value = space?.quota ? { used: lessons.value.reduce((sum, row) => sum + row.bytes, 0), free: Math.max(0, space.quota - (space.usage ?? 0)) } : null
}
const groups = computed(() => {
  const found = new Map<number, { id: number; title: SavedLesson['course']['title']; lessons: SavedLesson[] }>()
  for (const row of lessons.value) { if (!found.has(row.course.id)) found.set(row.course.id, { ...row.course, lessons: [] }); found.get(row.course.id)!.lessons.push(row) }
  return [...found.values()]
})
// A lesson opens when the one before it is finished, here or at school: the same order as online.
const doneHere = computed(() => new Set(lessons.value.filter(row => row.done).map(row => row.id)))
const opens = (row: SavedLesson) => row.done || row.open || (row.before !== null && doneHere.value.has(row.before))
const size = (bytes: number) => (bytes >= 1e9 ? `${(bytes / 1e9).toFixed(1)} GB` : bytes >= 1e6 ? `${(bytes / 1e6).toFixed(bytes < 1e7 ? 1 : 0)} MB` : `${Math.max(1, Math.round(bytes / 1e3))} KB`)

const openId = ref(0)
const reading = computed(() => lessons.value.find(row => row.id === openId.value) ?? null)
const following = computed(() => reading.value && lessons.value.find(row => row.course.id === reading.value!.course.id && row.before === reading.value!.id) || null)
const changed = async () => { await Promise.all([reload(), loadWaiting(me.value.id)]); if (online.value) send() }

const removing = ref<SavedLesson | null>(null)
const unsent = computed(() => new Set(waiting.value.map(row => row.lesson)))
const remove = async () => { if (!removing.value) return; await removeLesson(me.value.id, removing.value.id); removing.value = null; await reload() }

// ---- Sending
const send = async () => { await syncProgress(me.value.id); await reload() }
const syncText = computed(() => {
  const n = waiting.value.filter(row => row.state === 'waiting').length
  if (syncState.value === 'sending') return t('កំពុងផ្ញើវឌ្ឍនភាព', 'Sending your progress')
  if (syncState.value === 'signin') return t('សូមចូលគណនីរបស់អ្នកម្តងទៀត ដើម្បីផ្ញើវឌ្ឍនភាព។', 'Sign in to your account again to send your progress.')
  if (n && !online.value) return t(`វឌ្ឍនភាព ${n} មេរៀនរក្សាទុកក្នុងឧបករណ៍ ហើយនឹងផ្ញើពេលមានអ៊ីនធឺណិត។`, `Progress of ${n} lesson${n === 1 ? '' : 's'} is kept here and is sent when you are online.`)
  if (n) return t(`វឌ្ឍនភាព ${n} មេរៀនមិនទាន់ផ្ញើ។`, `Progress of ${n} lesson${n === 1 ? '' : 's'} is not sent yet.`)
  return ''
})
const refused = computed(() => waiting.value.filter(row => row.state === 'refused'))
const drop = async (id: number) => { await dropProgress(me.value.id, id); await loadWaiting(me.value.id) }

// ---- Lessons to save
type Tab = 'saved' | 'more'
const tab = ref<Tab>(new URLSearchParams(location.search).get('tab') === 'more' ? 'more' : 'saved')
const show = (key: Tab) => { tab.value = key; history.replaceState(history.state, '', key === 'more' ? '/student/offline?tab=more' : '/student/offline'); if (key === 'more' && !courses.value) loadCourses() }
const courses = shallowRef<OfflineCourse[] | null>(null)
const coursesProblem = ref('')
const loadCourses = async () => {
  coursesProblem.value = ''
  try { courses.value = (await request<{ courses: OfflineCourse[] }>('/api/v1/offline/courses')).courses } catch (e) { coursesProblem.value = (e as Error).message }
}
const saved = computed(() => new Map(lessons.value.map(row => [row.id, row])))
const older = (row: OfflineLesson) => { const mine = saved.value.get(row.id); return !!mine && mine.changed !== row.changed }
const canSave = (row: OfflineLesson) => row.allowed && (!saved.value.has(row.id) || older(row))
const withVideo = ref(true)

const queue = ref<{ course: OfflineCourse; lesson: OfflineLesson }[]>([])
const current = ref<{ id: number } & Saving | null>(null)
const failed = ref<Record<number, string>>({})
const total = ref(0)
let stopper: AbortController | null = null
const add = (course: OfflineCourse, rows: OfflineLesson[]) => {
  const waitingIds = new Set(queue.value.map(row => row.lesson.id))
  const fresh = rows.filter(row => canSave(row) && !waitingIds.has(row.id) && current.value?.id !== row.id)
  fresh.forEach(row => delete failed.value[row.id])
  queue.value.push(...fresh.map(lesson => ({ course, lesson })))
  total.value += fresh.length
  if (!current.value) work()
}
const work = async () => {
  stopper = new AbortController()
  // The page that opens the lessons is kept first: without it the lessons would be of no use.
  if (!await keepPage()) { queue.value = []; total.value = 0; coursesProblem.value = t('មិនអាចរក្សាទុកទំព័រនេះក្នុងឧបករណ៍បានទេ។ សូមសាកម្តងទៀត ឬប្រើ Chrome, Edge ឬ Safari ថ្មី។', 'This page could not be kept on the device. Try again, or use a recent Chrome, Edge or Safari.'); return }
  for (let row = queue.value.shift(); row; row = queue.value.shift()) {
    const { course, lesson } = row
    current.value = { id: lesson.id, part: 'text', percent: null }
    try { await saveLesson(me.value.id, course, lesson, withVideo.value, stopper.signal, now => { current.value = { id: lesson.id, ...now } }) } catch (e) {
      if (stopper.signal.aborted) break
      if (e instanceof NoSpace) { failed.value[lesson.id] = t('ឧបករណ៍អស់កន្លែងទុក។ សូមលុបមេរៀនខ្លះ ឬទាញយកដោយគ្មានវីដេអូ។', 'No room on this device. Remove some lessons, or save without videos.'); queue.value = []; break }
      failed.value[lesson.id] = (e as Error).message || t('ទាញយកមិនបាន។ សូមសាកម្តងទៀត។', 'Could not be saved. Try again.')
    }
    await reload()
  }
  current.value = null
  total.value = 0
}
const stop = () => { queue.value = []; stopper?.abort() }
const partText = (now: Saving) => `${{ text: t('អត្ថបទ', 'Text'), video: t('វីដេអូ', 'Video'), file: t('ឯកសារ', 'Files') }[now.part]}${now.percent === null ? '' : ` ${now.percent}%`}`

// ---- The page itself
const kept = ref<boolean | null>(null)
const keepPage = async () => (kept.value = await saveShell(page.version ?? '', me.value.id, me.value.avatar_url?.startsWith('/') ? [me.value.avatar_url] : []))
const readOnline = () => { online.value = navigator.onLine; if (online.value) { if (tab.value === 'more' && !courses.value) loadCourses() } }
const guard = (e: BeforeUnloadEvent) => { if (current.value) e.preventDefault() }
onMounted(async () => {
  window.addEventListener('online', readOnline)
  window.addEventListener('offline', readOnline)
  window.addEventListener('beforeunload', guard)
  await Promise.all([reload(), loadWaiting(me.value.id)])
  if (!online.value) { kept.value = true; return }
  if (!lessons.value.length && tab.value === 'saved') show('more')
  else if (tab.value === 'more') loadCourses()
  keepPage()
})
onUnmounted(() => { stop(); window.removeEventListener('online', readOnline); window.removeEventListener('offline', readOnline); window.removeEventListener('beforeunload', guard) })
const steps = computed(() => [
  { icon: 'download', name: t('ទាញយកមេរៀន', 'Save lessons'), about: t('ពេលមានអ៊ីនធឺណិត', 'While you are online') },
  { icon: 'lesson', name: t('រៀនគ្មានអ៊ីនធឺណិត', 'Study without internet'), about: t('បើកទំព័រនេះវិញ', 'Open this same page') },
  { icon: 'history', name: t('វឌ្ឍនភាពត្រូវបានកត់ត្រា', 'Progress is recorded'), about: t('ក្នុងឧបករណ៍របស់អ្នក', 'On your device') },
  { icon: 'offline', name: t('ផ្ញើស្វ័យប្រវត្តិ', 'Sent by itself'), about: t('ពេលមានអ៊ីនធឺណិតវិញ', 'When you are online again') },
])
</script>

<template>
  <StudentLayout :title="t('រៀនក្រៅបណ្តាញ', 'Offline Learning')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-offline>
      <LessonReader v-if="reading" :key="'reader'" :lesson="reading" :next="following && opens({ ...following, open: true }) ? following : null" :online="online" @close="openId = 0" @next="openId = following!.id" @changed="changed" />
      <template v-else>
        <header class="flex flex-wrap items-center gap-x-6 gap-y-3 pb-5 pt-2">
          <img :src="glyph('offline')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
          <div class="min-w-0 flex-1 basis-60"><h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('រៀនក្រៅបណ្តាញ', 'Offline Learning') }}</h1><p :class="quiet">{{ t('រក្សាទុកមេរៀនក្នុងឧបករណ៍ រួចរៀនពេលគ្មានអ៊ីនធឺណិត', 'Keep lessons on this device and study without internet') }}</p></div>
          <p role="status" class="inline-flex h-11 items-center gap-2.5 rounded-full border border-(--d-line) bg-(--d-panel) px-5 text-[15px]" :data-online="online"><component :is="online ? Wifi : WifiOff" class="size-[18px]" :class="online ? 'text-(color:--d-done)' : bad" aria-hidden="true" />{{ online ? t('មានអ៊ីនធឺណិត', 'Online') : t('គ្មានអ៊ីនធឺណិត', 'Offline') }}</p>
        </header>

        <section v-if="syncText || refused.length" class="mb-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5" data-sync>
          <div v-if="syncText" class="flex flex-wrap items-center gap-x-5 gap-y-3"><img :src="glyph('history')" alt="" width="32" height="32" class="size-8" /><p role="status" class="min-w-0 flex-1 basis-60 text-[15px] leading-relaxed">{{ syncText }}</p><button v-if="online" type="button" :class="plain" :disabled="syncState === 'sending'" data-send @click="send"><RefreshCw class="size-4" :class="syncState === 'sending' && 'animate-spin'" aria-hidden="true" />{{ t('ផ្ញើឥឡូវ', 'Send now') }}</button></div>
          <ul v-if="refused.length" :class="syncText && 'mt-4 border-t border-(--d-line) pt-3'" class="space-y-2"><li v-for="row in refused" :key="row.lesson" class="flex items-start gap-3" data-refused><span class="min-w-0 flex-1 text-[15px] leading-relaxed"><b class="font-medium">{{ say(row.title) }}</b><span class="block" :class="bad">{{ ownWords(row.reason, isKm()) }}</span></span><button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:bg-(--d-raised)" :aria-label="t('លុបចេញ', 'Remove')" @click="drop(row.lesson)"><X class="size-4" aria-hidden="true" /></button></li></ul>
        </section>

        <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in [{ key: 'saved' as const, name: t('មេរៀនដែលបានទាញយក', 'Downloaded lessons'), count: lessons.length }, { key: 'more' as const, name: t('ទាញយកបន្ថែម', 'Save more'), count: 0 }]" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="show(row.key)">{{ row.name }} <span v-if="row.count" class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>

        <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
          <div class="min-w-0 space-y-6">
            <p v-if="blocked" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 text-[15px] leading-relaxed" :class="bad" role="alert">{{ t('កម្មវិធីមើលអ៊ីនធឺណិតនេះមិនអនុញ្ញាតឲ្យរក្សាទុកមេរៀនទេ។ សូមបិទរបៀបឯកជន (Private) រួចសាកម្តងទៀត។', 'This browser does not allow lessons to be kept. Leave private mode and try again.') }}</p>

            <!-- Saved -->
            <template v-if="tab === 'saved'">
              <section v-for="group in groups" :key="group.id" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-4 pb-2 pt-5 sm:px-6" :data-group="group.id">
                <h2 class="flex items-center gap-3 text-[18px] font-medium leading-relaxed"><img :src="glyph('courses')" alt="" width="30" height="30" class="size-[30px] shrink-0" />{{ say(group.title) }}</h2>
                <ul class="mt-2 divide-y divide-(--d-line)"><li v-for="row in group.lessons" :key="row.id" class="flex items-center gap-1" :data-saved="row.id">
                  <button type="button" class="nav-motion -mx-2 flex min-w-0 flex-1 cursor-pointer items-center gap-3.5 rounded-xl px-2 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60 disabled:cursor-default disabled:hover:bg-transparent" :disabled="!opens(row)" @click="openId = row.id">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full" :class="row.done ? 'bg-(--d-done) text-white dark:text-black' : 'border border-(--d-line-strong) text-[14px] tabular-nums text-(color:--d-muted)'"><Check v-if="row.done" class="size-4" :stroke-width="3" aria-hidden="true" /><Lock v-else-if="!opens(row)" class="size-4" aria-hidden="true" /><template v-else>{{ row.order + 1 }}</template></span>
                    <span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed" :class="!opens(row) && 'text-(color:--d-muted)'">{{ say(row.title) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.videoSaved ? t('មានវីដេអូ', 'With video') : row.video ? t('គ្មានវីដេអូ', 'Without video') : t('អត្ថបទ', 'Text'), size(row.bytes), !opens(row) ? t('បញ្ចប់មេរៀនមុនសិន', 'Finish the lesson before it first') : unsent.has(row.id) ? t('មិនទាន់ផ្ញើ', 'Not sent yet') : ''].filter(Boolean).join(' · ') }}</span></span>
                    <ArrowRight v-if="opens(row)" class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
                  </button>
                  <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t(`លុប ${say(row.title)} ចេញពីឧបករណ៍`, `Remove ${say(row.title)} from this device`)" :data-remove="row.id" @click="removing = row"><Trash2 class="size-[18px]" aria-hidden="true" /></button>
                </li></ul>
              </section>
              <section v-if="ready && !lessons.length && !blocked" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-none><img :src="glyph('download')" alt="" width="64" height="64" class="mx-auto size-16" /><h2 class="mt-5 text-[22px] leading-relaxed">{{ t('មិនទាន់មានមេរៀនក្នុងឧបករណ៍នេះ', 'No lessons on this device yet') }}</h2><p class="mx-auto mt-1 max-w-md" :class="quiet">{{ online ? t('ទាញយកមេរៀនឥឡូវ ដើម្បីរៀនពេលគ្មានអ៊ីនធឺណិត។', 'Save lessons now to study without internet later.') : t('ពេលមានអ៊ីនធឺណិត សូមមកទីនេះ ដើម្បីទាញយកមេរៀន។', 'Come back here when you are online to save lessons.') }}</p><button v-if="online" type="button" class="mt-6" :class="primary" @click="show('more')">{{ t('ជ្រើសមេរៀន', 'Choose lessons') }}</button></section>
            </template>

            <!-- More -->
            <template v-else>
              <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px]"><input v-model="withVideo" type="checkbox" class="size-5 accent-(--d-accent-fill)" data-with-video />{{ t('ទាញយកវីដេអូផង (ប្រើទិន្នន័យច្រើន)', 'Also save videos (uses more data)') }}</label>
                <button v-if="current" type="button" :class="plain" data-stop @click="stop"><X class="size-4" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}<span v-if="total > 1" class="tabular-nums">{{ total - queue.length }}/{{ total }}</span></button>
              </div>
              <p v-if="coursesProblem" role="alert" class="flex flex-wrap items-center gap-4 text-[15px] leading-relaxed"><span :class="bad">{{ coursesProblem }}</span><button type="button" :class="plain" @click="loadCourses">{{ t('សាកម្តងទៀត', 'Try again') }}</button></p>
              <div v-else-if="!courses" role="status" class="space-y-5"><span class="sr-only">{{ t('កំពុងផ្ទុក', 'Loading') }}</span><div v-for="i in 2" :key="i" class="space-y-4 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-6" aria-hidden="true"><span class="block h-4 w-56 max-w-[70%] rounded-full bg-(--d-raised)"></span><span v-for="n in 3" :key="n" class="block h-11 rounded-xl bg-(--d-raised)/60"></span></div></div>
              <template v-else>
                <section v-for="course in courses" :key="course.id" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-4 pb-2 pt-5 sm:px-6" :data-course="course.id">
                  <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="flex min-w-0 flex-1 basis-60 items-center gap-3 text-[18px] font-medium leading-relaxed"><img :src="glyph('courses')" alt="" width="30" height="30" class="size-[30px] shrink-0" />{{ say(course.title) }}</h2><button v-if="course.lessons.filter(canSave).length > 1" type="button" :class="plain" :data-all="course.id" @click="add(course, course.lessons)"><Download class="size-4" aria-hidden="true" />{{ t(`ទាញយក ${course.lessons.filter(canSave).length} មេរៀន`, `Save ${course.lessons.filter(canSave).length} lessons`) }}</button></div>
                  <p v-if="course.lessons.length && !course.lessons.some(row => row.allowed)" class="py-4" :class="quiet">{{ t('គ្រូមិនទាន់អនុញ្ញាតឲ្យទាញយកមេរៀនក្នុងវគ្គនេះទេ។', 'The teacher does not allow the lessons of this course to be saved yet.') }}</p>
                  <p v-else-if="!course.lessons.length" class="py-4" :class="quiet">{{ t('វគ្គនេះមិនទាន់មានមេរៀន។', 'This course has no lessons yet.') }}</p>
                  <ul v-else class="mt-2 divide-y divide-(--d-line)"><li v-for="(row, i) in course.lessons" :key="row.id" class="flex min-h-16 items-center gap-3.5 py-2.5" :data-lesson="row.id">
                    <span class="w-7 shrink-0 text-center text-[14px] tabular-nums text-(color:--d-muted)">{{ i + 1 }}</span>
                    <span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed">{{ say(row.title) }}</span><span v-if="failed[row.id]" class="block text-[13px] leading-relaxed" :class="bad" role="alert">{{ failed[row.id] }}</span><span v-else class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.video === 'file' ? t('វីដេអូ', 'Video') : row.video ? t('វីដេអូអនឡាញ', 'Online video') : t('អត្ថបទ', 'Text'), row.files ? t(`ឯកសារ ${row.files}`, `${row.files} file${row.files === 1 ? '' : 's'}`) : '', older(row) ? t('មានកំណែថ្មី', 'A newer version is ready') : ''].filter(Boolean).join(' · ') }}</span></span>
                    <span v-if="current?.id === row.id" class="inline-flex items-center gap-2 text-[14px] tabular-nums text-(color:--d-accent)" role="status"><LoaderCircle class="size-4 animate-spin" aria-hidden="true" />{{ partText(current) }}</span>
                    <span v-else-if="queue.some(q => q.lesson.id === row.id)" class="text-[14px] text-(color:--d-muted)">{{ t('រង់ចាំ', 'Waiting') }}</span>
                    <span v-else-if="!row.allowed" class="max-w-36 text-right text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('គ្រូមិនអនុញ្ញាត', 'Not allowed by the teacher') }}</span>
                    <button v-else-if="canSave(row)" type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full border border-(--d-line-strong) transition-colors hover:border-(--d-ink)" :aria-label="t(`ទាញយក ${say(row.title)}`, `Save ${say(row.title)}`)" :data-save="row.id" @click="add(course, [row])"><Download class="size-[18px]" aria-hidden="true" /></button>
                    <span v-else class="inline-flex items-center gap-2 text-[14px] text-(color:--d-done)" data-have><Check class="size-4" :stroke-width="2.6" aria-hidden="true" />{{ t('មានហើយ', 'Saved') }}</span>
                  </li></ul>
                </section>
                <section v-if="!courses.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center"><img :src="glyph('courses')" alt="" width="64" height="64" class="mx-auto size-16" /><h2 class="mt-5 text-[22px] leading-relaxed">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សា', 'You have no courses yet') }}</h2><a href="/student/browse" class="mt-6 inline-flex" :class="primary">{{ t('រកវគ្គសិក្សា', 'Find a course') }}</a></section>
              </template>
            </template>
          </div>

          <aside class="grid gap-6 md:grid-cols-2 xl:grid-cols-1">
            <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-6" data-install>
              <img :src="glyph('phone')" alt="" width="40" height="40" class="size-10" /><h2 class="mt-3 text-[18px] font-medium leading-relaxed">{{ isInstalled ? t('បានដំឡើងកម្មវិធីហើយ', 'The app is installed') : t('ដំឡើងកម្មវិធី', 'Install the app') }}</h2>
              <p class="mt-1" :class="quiet">{{ isInstalled ? t('អ្នកកំពុងប្រើវាជាកម្មវិធី។', 'You are using it as an app.') : canInstall ? t('បើកពីអេក្រង់ដើម លឿន និងមិនចាំបាច់វាយអាសយដ្ឋាន។', 'Open it from your home screen, without typing an address.') : t('Chrome ឬ Edge៖ បើកម៉ឺនុយ ⋮ រួចជ្រើស «ដំឡើងកម្មវិធី»។ iPhone៖ ចុចប៊ូតុងចែករំលែក រួច «Add to Home Screen»។', 'Chrome or Edge: open the ⋮ menu and choose “Install app”. iPhone: press Share, then “Add to Home Screen”.') }}</p>
              <button v-if="canInstall && !isInstalled" type="button" class="mt-4" :class="primary" @click="installApp">{{ t('ដំឡើង', 'Install') }}</button>
            </section>
            <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-6">
              <img :src="glyph('saved')" alt="" width="40" height="40" class="size-10" /><h2 class="mt-3 text-[18px] font-medium leading-relaxed">{{ t('ក្នុងឧបករណ៍នេះ', 'On this device') }}</h2>
              <dl class="mt-2 space-y-1.5 text-[15px] leading-relaxed"><div class="flex justify-between gap-4"><dt class="text-(color:--d-muted)">{{ t('មេរៀន', 'Lessons') }}</dt><dd class="tabular-nums">{{ lessons.length }}<template v-if="room && lessons.length"> · {{ size(room.used) }}</template></dd></div><div v-if="room" class="flex justify-between gap-4"><dt class="text-(color:--d-muted)">{{ t('កន្លែងទំនេរ', 'Free space') }}</dt><dd class="tabular-nums">{{ size(room.free) }}</dd></div><div class="flex justify-between gap-4"><dt class="text-(color:--d-muted)">{{ t('បើកពេលគ្មានអ៊ីនធឺណិត', 'Opens without internet') }}</dt><dd :class="kept ? 'text-(color:--d-done)' : ''" :data-kept="kept">{{ kept === null ? t('កំពុងរៀបចំ', 'Getting ready') : kept ? t('បាន', 'Yes') : t('មិនទាន់', 'Not yet') }}</dd></div></dl>
            </section>
            <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-6 md:col-span-2 xl:col-span-1">
              <h2 class="text-[18px] font-medium leading-relaxed">{{ t('របៀបដំណើរការ', 'How it works') }}</h2>
              <ol class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-1"><li v-for="step in steps" :key="step.icon" class="flex items-center gap-3.5"><img :src="glyph(step.icon)" alt="" width="30" height="30" class="size-[30px] shrink-0" /><span class="min-w-0"><span class="block text-[15px] leading-relaxed">{{ step.name }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ step.about }}</span></span></li></ol>
            </section>
          </aside>
        </div>
      </template>

      <PanelDialog :open="!!removing" :title="t('លុបមេរៀននេះចេញពីឧបករណ៍?', 'Remove this lesson from the device?')" :image="glyph('download')" @close="removing = null">
        <p v-if="removing" class="text-[15px] leading-relaxed">{{ say(removing.title) }} · {{ size(removing.bytes) }}</p>
        <p class="mt-1" :class="quiet">{{ t('វឌ្ឍនភាពរបស់អ្នកមិនបាត់ទេ ហើយអ្នកអាចទាញយកវាវិញបាន។', 'Your progress is not lost, and you can save the lesson again.') }}</p>
        <template #actions><button type="button" :class="primary" data-remove-now @click="remove">{{ t('លុបចេញ', 'Remove') }}</button><button type="button" :class="plain" @click="removing = null">{{ t('បោះបង់', 'Cancel') }}</button></template>
      </PanelDialog>
    </div>
  </StudentLayout>
</template>
