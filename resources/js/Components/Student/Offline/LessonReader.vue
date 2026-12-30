<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { ArrowLeft, ArrowRight, Check, Download } from 'lucide-vue-next'
import { bad, primary, plain, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t } from '@/Components/Student/Lab/work'
import { lessonHtml } from '@/offline/lessonText'
import { keepProgress, readBlob, updateLesson, type SavedLesson } from '@/offline/store'

// One saved lesson: everything shown here is read from this device.
const props = defineProps<{ lesson: SavedLesson; next: SavedLesson | null; online: boolean }>()
const emit = defineEmits<{ close: []; next: []; changed: [] }>()

const html = computed(() => lessonHtml(props.lesson.text))
const address = ref('')
const player = ref<HTMLVideoElement | null>(null)
const watched = ref(0)
const length = ref(0)
const missing = ref(false)
const damaged = ref(false)
const free = () => { if (address.value) URL.revokeObjectURL(address.value); address.value = '' }

// Only what was really played counts; jumping forward does not.
let before = 0
let kept = 0
const measure = () => {
  const video = player.value
  if (!video) return
  let total = before
  for (let i = 0; i < video.played.length; i++) total += Math.max(0, video.played.end(i) - Math.max(before, video.played.start(i)))
  watched.value = Math.min(length.value || total, Math.max(watched.value, total))
}
let busy = Promise.resolve()
const keep = (done = false) => {
  const { user, id, title } = props.lesson
  const seconds = Math.floor(watched.value)
  kept = seconds
  const of = Math.floor(length.value)
  busy = busy.then(async () => { await keepProgress(user, id, title, seconds, of, done); await updateLesson(user, id, done ? { done: true, watched: seconds } : { watched: seconds }); emit('changed') }).catch(() => {})
  return busy
}
const onTime = () => { measure(); if (watched.value - kept >= 10) keep() }
const onPause = () => { measure(); if (watched.value - kept >= 1) keep() }
const onReady = () => {
  const video = player.value!
  length.value = Number.isFinite(video.duration) ? video.duration : props.lesson.length
  if (before > 0 && before < length.value - 3) video.currentTime = before
}

watch(() => props.lesson.id, async () => {
  free()
  missing.value = false
  damaged.value = false
  before = kept = watched.value = props.lesson.watched
  length.value = props.lesson.length
  window.scrollTo({ top: 0 })
  if (!props.lesson.videoSaved) return
  const id = props.lesson.id
  const blob = await readBlob(props.lesson.user, id, 'video').catch(() => undefined)
  if (id !== props.lesson.id) return
  if (blob) address.value = URL.createObjectURL(blob)
  else missing.value = true
}, { immediate: true })
onBeforeUnmount(() => { onPause(); free() })

const share = computed(() => (length.value ? Math.min(100, Math.round((watched.value / length.value) * 100)) : 0))
const enough = computed(() => !props.lesson.video || share.value >= 90)
const why = computed(() => (enough.value ? '' : address.value
  ? t(`មើលវីដេអូឲ្យបានយ៉ាងតិច 90% ទើបអាចបញ្ចប់មេរៀន។ ឥឡូវ ${share.value}%។`, `Watch at least 90% of the video to finish the lesson. Now ${share.value}%.`)
  : t('មេរៀននេះមានវីដេអូ។ សូមមើលវានៅពេលមានអ៊ីនធឺណិត ទើបអាចបញ្ចប់។', 'This lesson has a video. Watch it when you are online to finish the lesson.')))
const saving = ref(false)
const finish = async () => { saving.value = true; measure(); await keep(true); saving.value = false }

const openFile = async (id: string, name: string) => {
  const blob = await readBlob(props.lesson.user, props.lesson.id, id).catch(() => undefined)
  if (!blob) return
  const url = URL.createObjectURL(blob)
  const link = Object.assign(document.createElement('a'), { href: url, download: name })
  link.click()
  setTimeout(() => URL.revokeObjectURL(url), 60_000)
}
</script>

<template>
  <article data-reader class="mx-auto max-w-[920px]">
    <button type="button" class="-ml-2 inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl px-2 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-back @click="emit('close')"><ArrowLeft class="size-5" aria-hidden="true" />{{ t('មេរៀនទាំងអស់', 'All lessons') }}</button>
    <header class="mt-3"><p :class="quiet">{{ say(lesson.course.title) }}<template v-if="say(lesson.module)"> · {{ say(lesson.module) }}</template></p><h1 class="text-[26px] font-light leading-[1.5] sm:text-[34px]">{{ say(lesson.title) }}</h1></header>

    <video v-if="address" ref="player" :src="address" controls playsinline class="mt-6 aspect-video w-full rounded-[28px] bg-black" @loadedmetadata="onReady" @timeupdate="onTime" @pause="onPause" @ended="onPause" @error="address && (damaged = true)"></video>
    <p v-if="damaged" role="alert" class="mt-3 text-[15px] leading-relaxed" :class="bad" data-damaged>{{ t('វីដេអូនេះចាក់មិនបាន។ សូមលុបមេរៀននេះ រួចទាញយកម្តងទៀត។', 'This video cannot be played. Remove the lesson and save it again.') }}</p>
    <p v-if="!address && lesson.video" class="mt-6 flex items-center gap-4 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5" data-no-video><img :src="glyph('video')" alt="" width="36" height="36" class="size-9 shrink-0" /><span class="text-[15px] leading-relaxed">{{ lesson.video.kind === 'online' ? t('វីដេអូនេះអាចមើលបានតែពេលមានអ៊ីនធឺណិត។', 'This video can only be watched online.') : missing ? t('វីដេអូលែងមានក្នុងឧបករណ៍នេះ។ សូមទាញយកម្តងទៀត។', 'The video is no longer on this device. Save the lesson again.') : t('វីដេអូមិនបានរក្សាទុកក្នុងឧបករណ៍នេះទេ។', 'The video is not saved on this device.') }}</span></p>

    <section v-if="lesson.summary || lesson.objectives.length" class="mt-7">
      <p v-if="lesson.summary" class="text-[17px] leading-[1.85]">{{ lesson.summary }}</p>
      <ul v-if="lesson.objectives.length" class="mt-3 space-y-1.5"><li v-for="(goal, i) in lesson.objectives" :key="i" class="flex gap-2.5 text-[15px] leading-relaxed"><Check class="mt-1 size-4 shrink-0 text-(color:--d-done)" aria-hidden="true" />{{ goal }}</li></ul>
    </section>
    <div v-if="html" class="lesson-text mt-7" v-html="html"></div>
    <p v-else-if="!lesson.video && !lesson.files.length" class="mt-7" :class="quiet">{{ t('មេរៀននេះមិនទាន់មានអត្ថបទ។', 'This lesson has no text yet.') }}</p>

    <section v-if="lesson.files.length" class="mt-8">
      <h2 class="text-[19px] font-medium leading-relaxed">{{ t('ឯកសារ', 'Files') }}</h2>
      <ul class="mt-2 divide-y divide-(--d-line) rounded-[28px] border border-(--d-line) bg-(--d-panel) px-4"><li v-for="file in lesson.files" :key="file.id" class="flex min-h-14 items-center gap-3.5 py-2"><img :src="glyph('document')" alt="" width="26" height="26" class="size-[26px] shrink-0" /><span class="min-w-0 flex-1 truncate text-[15px]">{{ file.title }}</span><button v-if="file.saved" type="button" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg px-3 text-sm text-(color:--d-accent) hover:bg-(--d-raised)" @click="openFile(file.id, file.name)"><Download class="size-4" aria-hidden="true" />{{ t('បើក', 'Open') }}</button><span v-else class="text-[13px] text-(color:--d-muted)">{{ t('មានតែពេលអនឡាញ', 'Online only') }}</span></li></ul>
    </section>

    <footer class="mt-9 flex flex-wrap items-center gap-3 border-t border-(--d-line) pt-6">
      <p v-if="lesson.done" class="inline-flex h-11 items-center gap-2 text-[15px] text-(color:--d-done)" data-done><Check class="size-5" :stroke-width="2.4" aria-hidden="true" />{{ t('បានបញ្ចប់មេរៀននេះ', 'Lesson finished') }}</p>
      <button v-else type="button" :class="primary" :disabled="!enough || saving" data-finish @click="finish"><Check class="size-4" aria-hidden="true" />{{ t('បញ្ចប់មេរៀន', 'Finish the lesson') }}</button>
      <button v-if="lesson.done && next" type="button" :class="plain" data-next @click="emit('next')">{{ t('មេរៀនបន្ទាប់', 'Next lesson') }}<ArrowRight class="size-4" aria-hidden="true" /></button>
      <p v-if="!lesson.done && why" class="basis-full" :class="quiet">{{ why }}</p>
      <p v-else-if="lesson.done && !online" class="basis-full" :class="quiet">{{ t('រក្សាទុកក្នុងឧបករណ៍ហើយ។ វានឹងផ្ញើទៅសាលា ពេលមានអ៊ីនធឺណិត។', 'Kept on this device. It is sent to the school when you are online.') }}</p>
    </footer>
  </article>
</template>

<style scoped>
.lesson-text { font-size: 17px; line-height: 1.9; overflow-wrap: anywhere; }
.lesson-text :deep(:is(p, ul, ol, pre, blockquote, .table-box)) { margin: 0 0 1.1em; }
.lesson-text :deep(:is(h1, h2, h3, h4)) { margin: 1.6em 0 0.5em; font-weight: 500; line-height: 1.6; }
.lesson-text :deep(:is(h1, h2)) { font-size: 22px; }
.lesson-text :deep(:is(h3, h4)) { font-size: 19px; }
.lesson-text :deep(ul) { list-style: disc; padding-left: 1.4em; }
.lesson-text :deep(ol) { list-style: decimal; padding-left: 1.5em; }
.lesson-text :deep(li) { margin: 0.25em 0; }
.lesson-text :deep(a) { color: var(--d-accent); text-decoration: underline; text-underline-offset: 3px; }
.lesson-text :deep(img) { max-width: 100%; border-radius: 22px; }
.lesson-text :deep(blockquote) { border-left: 3px solid var(--d-line-strong); padding-left: 1em; color: var(--d-muted); }
.lesson-text :deep(code) { font-size: 0.88em; background: var(--d-raised); border-radius: 6px; padding: 0.15em 0.4em; }
.lesson-text :deep(pre) { background: #14161b; color: #e8eaee; border-radius: 22px; padding: 1em 1.2em; overflow-x: auto; line-height: 1.7; }
.lesson-text :deep(pre code) { background: none; padding: 0; overflow-wrap: normal; }
.lesson-text :deep(.table-box) { overflow-x: auto; }
.lesson-text :deep(:is(th, td)) { border: 1px solid var(--d-line); padding: 0.45em 0.8em; text-align: left; font-size: 15px; }
</style>
