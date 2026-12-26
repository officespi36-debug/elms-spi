<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { ListTree, X } from 'lucide-vue-next'
import LessonOutline from './LessonOutline.vue'
import { useLanguage } from '@/Services/i18n'
import type { SidebarChapter, SidebarLesson } from './outline'

// The course outline: beside the lesson on wide screens, in a drawer on phones.
const props = defineProps<{
  chapters: SidebarChapter[]
  currentLessonId: number | string
  currentWatched?: number
  progressPercent: number
  completedCount: number
  totalCount: number
  aboveDock?: boolean
}>()
const emit = defineEmits<{ 'toggle-chapter': [SidebarChapter]; 'toggle-expand-all': []; 'select-lesson': [SidebarLesson]; 'prefetch-lesson': [SidebarLesson] }>()

const { currentLang } = useLanguage()
const t = (k: string, e: string) => (currentLang.value === 'km' ? k : e)
const outline = computed(() => {
  const { aboveDock: _, ...rest } = props
  return rest
})
const aside = ref<HTMLElement | null>(null)
const drawerOpen = ref(false)
const closeButton = ref<HTMLButtonElement | null>(null)
const openButton = ref<HTMLButtonElement | null>(null)

// Only the panel scrolls to the open lesson, never the page.
onMounted(() => {
  const row = aside.value?.querySelector<HTMLElement>('[aria-current="step"]')
  if (row && aside.value) aside.value.scrollTop += row.getBoundingClientRect().top - aside.value.getBoundingClientRect().top - aside.value.clientHeight / 2
})
const onKey = (event: KeyboardEvent) => { if (event.key === 'Escape') drawerOpen.value = false }
watch(drawerOpen, async open => {
  document[open ? 'addEventListener' : 'removeEventListener']('keydown', onKey as EventListener)
  await nextTick()
  ;(open ? closeButton : openButton).value?.focus()
})
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
const choose = (lesson: SidebarLesson) => {
  drawerOpen.value = false
  emit('select-lesson', lesson)
}
</script>

<template>
  <aside ref="aside" class="hidden overflow-y-auto rounded-[18px] border border-(--d-line) bg-(--d-panel) [scrollbar-width:thin] lg:sticky lg:top-24 lg:block lg:max-h-[calc(100vh-7rem)]" :aria-label="t('មាតិកាវគ្គសិក្សា', 'Course content')">
    <LessonOutline v-bind="outline" @toggle-chapter="emit('toggle-chapter', $event)" @toggle-expand-all="emit('toggle-expand-all')" @select-lesson="choose" @prefetch-lesson="emit('prefetch-lesson', $event)" />
  </aside>

  <div class="lg:hidden">
    <button ref="openButton" type="button" class="fixed left-4 z-30 flex h-12 cursor-pointer items-center gap-2 rounded-full bg-(--d-accent-fill) px-4 text-sm text-(color:--d-on-accent)" :class="aboveDock ? 'bottom-20' : 'bottom-5'" :aria-label="t('បើកមាតិកាវគ្គសិក្សា', 'Open course content')" @click="drawerOpen = true">
      <ListTree class="size-[18px]" aria-hidden="true" /><span class="tabular-nums">{{ completedCount }}/{{ totalCount }}</span>
    </button>
    <div v-if="drawerOpen" class="fixed inset-0 z-50 flex items-end bg-black/60" @click.self="drawerOpen = false">
      <div role="dialog" aria-modal="true" :aria-label="t('មាតិកាវគ្គសិក្សា', 'Course content')" class="relative max-h-[82vh] w-full overflow-y-auto rounded-t-[18px] bg-(--d-panel)">
        <button ref="closeButton" type="button" class="absolute right-3 top-3 z-10 grid size-11 cursor-pointer place-items-center rounded-full text-(color:--d-muted)" :aria-label="t('បិទ', 'Close')" @click="drawerOpen = false"><X class="size-5" aria-hidden="true" /></button>
        <LessonOutline v-bind="outline" class="pt-10" @toggle-chapter="emit('toggle-chapter', $event)" @toggle-expand-all="emit('toggle-expand-all')" @select-lesson="choose" @prefetch-lesson="emit('prefetch-lesson', $event)" />
      </div>
    </div>
  </div>
</template>
