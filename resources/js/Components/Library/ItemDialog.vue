<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, Bookmark, Download, ExternalLink, Eye, X } from 'lucide-vue-next'
import FilePreview from '@/Components/Common/FilePreview.vue'
import { formatMoment } from '@/composables/cambodiaTime'
import { useDialog } from '@/composables/useDialog'
import { i18n } from '@/Services/i18n'
import ItemCover from './ItemCover.vue'
import { authorOf, canPreview, categoryName, formatName, nameOf, t, titleOf, type LibraryEntry, type Named } from './library'

// One item of the library: what it is, then reading it here or downloading it.
const props = defineProps<{ item: LibraryEntry | null; program?: Named; subject?: Named }>()
const emit = defineEmits<{ close: []; save: [item: LibraryEntry]; downloaded: [item: LibraryEntry]; opened: [item: LibraryEntry]; reading: [reading: boolean] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => !!props.item), panel, () => emit('close'))

const reading = ref(false)
watch(() => props.item?.key, () => { reading.value = false })
watch(() => reading.value && !!props.item, value => emit('reading', value))
const read = () => { if (props.item) { reading.value = true; emit('opened', props.item) } }

const player = computed(() => {
  const url = props.item?.link ?? ''
  const youtube = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/)
  if (youtube) return `https://www.youtube-nocookie.com/embed/${youtube[1]}?rel=0`
  const vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/)
  return vimeo ? `https://player.vimeo.com/video/${vimeo[1]}` : null
})
const date = (value: string) => formatMoment(value, i18n.locale.value === 'km', false)
const facts = computed(() => {
  const r = props.item
  if (!r) return []
  return [
    { name: t('ជំនាញ', 'Program'), value: nameOf(props.program) },
    { name: t('មុខវិជ្ជា', 'Subject'), value: nameOf(props.subject) },
    { name: t('មេរៀន', 'Lesson'), value: r.lesson ? t(r.lesson.kh_title || r.lesson.title, r.lesson.title) : '' },
    { name: t('ឆ្នាំបោះពុម្ព', 'Year'), value: r.year ? String(r.year) : '' },
    { name: t('ឯកសារ', 'File'), value: [formatName(r.format), r.size].filter(Boolean).join(' · ') },
    { name: t('ដាក់ចូល', 'Added'), value: date(r.added) },
    { name: t('អ្នកបានទាញយក', 'You downloaded it'), value: r.downloaded_at ? date(r.downloaded_at) : '' },
  ].filter(fact => fact.value)
})
</script>

<template>
  <div v-if="item" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="library-item" class="flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:rounded-[22px]" :class="reading ? 'sm:max-w-[1040px]' : 'sm:max-w-[680px]'">
      <div class="flex items-center gap-2 border-b border-(--d-line) py-2.5 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <button v-if="reading" type="button" class="-ml-3 grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('ថយក្រោយ', 'Back')" data-back @click="reading = false"><ArrowLeft class="size-5" aria-hidden="true" /></button>
        <p class="min-w-0 flex-1 truncate text-[15px] leading-relaxed" :class="reading ? 'font-medium' : 'text-(color:--d-muted)'">{{ reading ? titleOf(item) : categoryName(item.category) }}</p>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :class="item.saved && 'text-[#c96a08]! dark:text-[#ffb547]!'" :aria-pressed="item.saved" :aria-label="item.saved ? t('ដកចេញពីការរក្សាទុក', 'Remove from saved') : t('រក្សាទុក', 'Save')" data-save-item @click="emit('save', item)"><Bookmark class="size-5" :fill="item.saved ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
      </div>

      <div v-if="reading" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto p-3 sm:p-5" data-reader>
        <h2 id="library-item" class="sr-only">{{ titleOf(item) }}</h2>
        <iframe v-if="player" :src="player" :title="titleOf(item)" class="aspect-video w-full rounded-xl border-0 bg-black" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        <video v-else-if="item.format === 'video'" :src="item.preview" controls playsinline class="max-h-[72vh] w-full rounded-xl bg-black"></video>
        <FilePreview v-else :name="item.name" :url="item.preview" />
      </div>
      <div v-else class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 py-6 sm:px-7">
        <div class="flex gap-5 sm:gap-7">
          <ItemCover :cover="item.cover" :category="item.category" :format="item.format" class="w-28 shrink-0 self-start sm:w-44" />
          <div class="min-w-0 flex-1">
            <h2 id="library-item" class="text-[20px] font-medium leading-[1.55] [overflow-wrap:anywhere] sm:text-[24px]">{{ titleOf(item) }}</h2>
            <p v-if="authorOf(item)" class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ authorOf(item) }}</p>
            <Link v-if="item.course" :href="`/student/courses/${item.course.id}/overview`" class="mt-2 inline-block text-[15px] leading-relaxed text-(color:--d-ink) underline decoration-(--d-line-strong) underline-offset-4 hover:decoration-current">{{ titleOf(item.course) }}</Link>
          </div>
        </div>
        <p v-if="item.about" class="mt-6 whitespace-pre-line text-[15px] leading-[1.8] [overflow-wrap:anywhere]">{{ item.about }}</p>
        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-(--d-line) pt-5 sm:grid-cols-3">
          <div v-for="fact in facts" :key="fact.name" class="min-w-0"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt><dd class="text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ fact.value }}</dd></div>
        </dl>
        <p v-if="!item.link && !item.download" class="mt-5 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('ឯកសារនេះអានបាននៅទីនេះប៉ុណ្ណោះ។', 'This one can only be read here.') }}</p>
        <p v-else-if="item.download && !canPreview(item)" class="mt-5 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t(`ឯកសារ ${formatName(item.format)} មើលក្នុងទំព័រមិនបានទេ។ សូមទាញយកដើម្បីបើក។`, `${formatName(item.format)} files cannot be shown on the page. Download it to open it.`) }}</p>
      </div>

      <div v-if="!reading || item.download" class="flex flex-col gap-2.5 border-t border-(--d-line) px-5 py-4 sm:flex-row sm:px-7">
        <button v-if="!reading && canPreview(item)" type="button" class="h-12 cursor-pointer px-4 text-sm sm:flex-1" :class="item.download ? 'dash-outline' : 'dash-solid'" data-read @click="read"><Eye class="size-4" aria-hidden="true" />{{ item.format === 'video' ? t('មើលវីដេអូ', 'Watch') : t('មើលជាមុន', 'Preview') }}</button>
        <a v-else-if="!reading && item.link" :href="item.link" target="_blank" rel="noopener noreferrer" class="dash-solid h-12 px-4 text-sm sm:flex-1" data-link @click="emit('opened', item)"><ExternalLink class="size-4" aria-hidden="true" />{{ t('បើកតំណ', 'Open the link') }}</a>
        <a v-if="item.download" :href="item.download" class="dash-solid h-12 px-4 text-sm sm:flex-1" data-download @click="emit('downloaded', item)"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក', 'Download') }}<span v-if="item.size" class="font-normal opacity-80">{{ item.size }}</span></a>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* The file fills the dialog, so only the file itself scrolls. */
[data-reader] :deep([data-preview] iframe) { height: calc(92dvh - 252px); min-height: 240px; }
</style>
