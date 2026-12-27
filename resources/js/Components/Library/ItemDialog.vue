<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, BookOpen, Bookmark, CalendarDays, Download, ExternalLink, FileText, GraduationCap, Layers, Presentation, X } from 'lucide-vue-next'
import FilePreview from '@/Components/Common/FilePreview.vue'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import { formatMoment } from '@/composables/cambodiaTime'
import { useDialog } from '@/composables/useDialog'
import { i18n } from '@/Services/i18n'
import ItemCover from './ItemCover.vue'
import { authorOf, canPreview, categoryGlyph, categoryName, formatName, nameOf, t, titleOf, type LibraryEntry, type Named } from './library'

// The PDF reader is large, so it is only fetched when a book is opened.
const BookReader = defineAsyncComponent(() => import('./BookReader.vue'))

// One item of the library: what it is, then reading it here or downloading it.
const props = defineProps<{ item: LibraryEntry | null; program?: Named; subject?: Named }>()
const emit = defineEmits<{ close: []; save: [item: LibraryEntry]; downloaded: [item: LibraryEntry]; opened: [item: LibraryEntry]; reading: [reading: boolean] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => !!props.item), panel, () => emit('close'))

const reading = ref(false)
watch(() => props.item?.key, () => { reading.value = false })
const isBook = computed(() => reading.value && props.item?.format === 'pdf')
watch(() => reading.value && !!props.item, value => emit('reading', value))
const read = () => { if (props.item) { reading.value = true; emit('opened', props.item) } }

const date = (value: string) => formatMoment(value, i18n.locale.value === 'km', false)
const facts = computed(() => {
  const r = props.item
  if (!r) return []
  return [
    { name: t('ជំនាញ', 'Program'), icon: GraduationCap, value: nameOf(props.program) },
    { name: t('មុខវិជ្ជា', 'Subject'), icon: Layers, value: nameOf(props.subject) },
    { name: t('មេរៀន', 'Lesson'), icon: Presentation, value: r.lesson ? t(r.lesson.kh_title || r.lesson.title, r.lesson.title) : '' },
    { name: t('ឆ្នាំបោះពុម្ព', 'Year'), icon: BookOpen, value: r.year ? String(r.year) : '' },
    { name: t('ឯកសារ', 'File'), icon: FileText, value: [formatName(r.format), r.size].filter(Boolean).join(' · ') },
    { name: t('ដាក់ចូល', 'Added'), icon: CalendarDays, value: date(r.added) },
    { name: t('អ្នកបានទាញយក', 'You downloaded it'), icon: Download, value: r.downloaded_at ? date(r.downloaded_at) : '' },
  ].filter(fact => fact.value)
})
</script>

<template>
  <div v-if="item" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center notranslate" :class="!isBook && 'sm:p-6'" translate="no" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="library-item" class="flex w-full flex-col overflow-hidden bg-(--d-panel) text-(color:--d-ink) outline-none" :class="isBook ? 'h-dvh' : ['max-h-[94dvh] rounded-t-[22px] border border-(--d-line) sm:rounded-[22px]', reading ? 'sm:max-w-[1080px]' : 'sm:max-w-[760px]']">
      <div class="flex items-center gap-2 border-b border-(--d-line) py-2 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <button v-if="reading" type="button" class="-ml-3 grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('ថយក្រោយ', 'Back')" data-back @click="reading = false"><ArrowLeft class="size-5" aria-hidden="true" /></button>
        <p v-if="reading" class="min-w-0 flex-1 truncate text-[16px] font-medium leading-relaxed">{{ titleOf(item) }}<span v-if="isBook && authorOf(item)" class="ml-3 text-[14px] font-normal text-(color:--d-muted) max-sm:hidden">{{ authorOf(item) }}</span></p>
        <p v-else class="flex min-w-0 flex-1 items-center gap-2.5 text-[15px] leading-relaxed text-(color:--d-muted)"><img :src="categoryGlyph(item.category)" alt="" width="24" height="24" class="size-6" />{{ categoryName(item.category) }}</p>
        <a v-if="isBook && item.download" :href="item.download" class="grid size-11 shrink-0 place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('ទាញយក', 'Download')" :title="t('ទាញយក', 'Download')" @click="emit('downloaded', item)"><Download class="size-5" aria-hidden="true" /></a>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :class="item.saved && 'text-[#c96a08]! dark:text-[#ffb547]!'" :aria-pressed="item.saved" :aria-label="item.saved ? t('ដកចេញពីការរក្សាទុក', 'Remove from saved') : t('រក្សាទុក', 'Save')" data-save-item @click="emit('save', item)"><Bookmark class="size-5" :fill="item.saved ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" data-close @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
      </div>

      <template v-if="isBook">
        <h2 id="library-item" class="sr-only">{{ titleOf(item) }}</h2>
        <BookReader :key="item.key" :url="item.preview" :name="item.name" :book-key="item.key" :size="item.size" class="flex-1" />
      </template>
      <div v-else-if="reading" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto p-3 sm:p-5" data-reader>
        <h2 id="library-item" class="sr-only">{{ titleOf(item) }}</h2>
        <FilePreview :name="item.name" :url="item.preview" />
      </div>

      <div v-else class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 py-6 sm:px-7">
        <div class="flex gap-5 sm:gap-7">
          <ItemCover :cover="item.cover" :title="titleOf(item)" :category="item.category" :format="item.format" class="w-28 shrink-0 self-start sm:w-48" />
          <div class="min-w-0 flex-1">
            <h2 id="library-item" class="text-[20px] font-medium leading-[1.5] [overflow-wrap:anywhere] sm:text-[24px]">{{ titleOf(item) }}</h2>
            <Link v-if="item.course" :href="`/student/courses/${item.course.id}/overview`" class="mt-1 block max-w-full truncate text-[15px] leading-relaxed underline decoration-(--d-line-strong) underline-offset-4 hover:decoration-current">{{ titleOf(item.course) }}</Link>
            <div v-if="item.course && item.author" class="mt-4 flex items-center gap-3" data-teacher>
              <PersonAvatar :name="item.author" :src="item.course.teacher_photo" class="teacher size-12" />
              <div class="min-w-0"><p class="truncate text-[15px] font-medium leading-relaxed">{{ authorOf(item) }}</p><p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('សាស្ត្រាចារ្យប្រចាំវគ្គ', 'Teacher of this course') }}</p></div>
            </div>
            <p v-else-if="authorOf(item)" class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ដោយ', 'By') }} {{ authorOf(item) }}</p>
            <p v-if="item.about" class="mt-4 whitespace-pre-line text-[15px] leading-[1.8] [overflow-wrap:anywhere] max-sm:hidden">{{ item.about }}</p>
          </div>
        </div>
        <p v-if="item.about" class="mt-5 whitespace-pre-line text-[15px] leading-[1.8] [overflow-wrap:anywhere] sm:hidden">{{ item.about }}</p>
        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-5 border-t border-(--d-line) pt-5" :class="facts.length === 4 ? '' : 'sm:grid-cols-3'">
          <div v-for="fact in facts" :key="fact.name" class="flex min-w-0 gap-3"><component :is="fact.icon" class="mt-1 size-5 shrink-0 text-(color:--d-muted)" :stroke-width="1.7" aria-hidden="true" /><div class="min-w-0"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt><dd class="text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ fact.value }}</dd></div></div>
        </dl>
        <p v-if="!item.link && !item.download" class="mt-5 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('ឯកសារនេះអានបាននៅទីនេះប៉ុណ្ណោះ។', 'This one can only be read here.') }}</p>
        <p v-else-if="item.download && !canPreview(item)" class="mt-5 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t(`ឯកសារ ${formatName(item.format)} មើលក្នុងទំព័រមិនបានទេ។ សូមទាញយកដើម្បីបើក។`, `${formatName(item.format)} files cannot be shown on the page. Download it to open it.`) }}</p>
      </div>

      <div v-if="!reading || (item.download && !isBook)" class="flex flex-col gap-2.5 border-t border-(--d-line) px-5 py-4 sm:flex-row sm:px-7">
        <button v-if="!reading && canPreview(item)" type="button" class="dash-solid h-12 cursor-pointer px-4 text-[15px] sm:flex-1" data-read @click="read"><BookOpen class="size-[18px]" aria-hidden="true" />{{ item.format === 'pdf' ? t('បើកអាន', 'Read') : t('មើលជាមុន', 'Preview') }}</button>
        <a v-else-if="!reading && item.link" :href="item.link" target="_blank" rel="noopener noreferrer" class="dash-solid h-12 px-4 text-[15px] sm:flex-1" data-link @click="emit('opened', item)"><ExternalLink class="size-[18px]" aria-hidden="true" />{{ t('បើកតំណ', 'Open the link') }}</a>
        <a v-if="item.download" :href="item.download" class="h-12 px-4 text-[15px] sm:flex-1" :class="!reading && canPreview(item) ? 'dash-outline' : 'dash-solid'" data-download @click="emit('downloaded', item)"><Download class="size-[18px]" aria-hidden="true" />{{ t('ទាញយក', 'Download') }}<span v-if="item.size" class="font-normal opacity-80">{{ item.size }}</span></a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.teacher:not(img) { background: #2f6fe0; border-color: transparent; color: #fff; font-size: 18px; font-weight: 500; }
</style>
