<script setup lang="ts">
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { BookOpen, ClipboardCheck, FileText, Info, MessageSquare } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

export type LessonTabId = 'content' | 'overview' | 'resources' | 'assessments' | 'discussion'

const props = defineProps<{
  modelValue: LessonTabId
  resourcesCount: number
  assessmentsCount?: number
  discussionCount: number
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', tab: LessonTabId): void
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const tabs = computed<Array<{ id: LessonTabId; label: string; icon: any }>>(() => {
  const base: Array<{ id: LessonTabId; label: string; icon: any }> = [
    { id: 'content', label: isKm.value ? 'ខ្លឹមសារមេរៀន' : 'Lesson Content', icon: BookOpen },
    { id: 'overview', label: isKm.value ? 'ការពិពណ៌នា' : 'Description', icon: Info },
    { id: 'resources', label: isKm.value ? 'ឯកសារ' : 'Materials', icon: FileText },
  ]
  if ((props.assessmentsCount ?? 0) > 0) {
    base.push({ id: 'assessments', label: isKm.value ? 'តេស្តសមត្ថភាព' : 'Test', icon: ClipboardCheck })
  }
  base.push({ id: 'discussion', label: isKm.value ? 'ការពិភាក្សា' : 'Discussion', icon: MessageSquare })
  return base
})

const tabRefs = ref<Record<string, HTMLElement | null>>({})
const indicatorStyle = ref({ left: '0px', width: '0px' })

const updateIndicator = async () => {
  await nextTick()
  const el = tabRefs.value[props.modelValue]
  if (el) {
    indicatorStyle.value = {
      left: `${el.offsetLeft}px`,
      width: `${el.offsetWidth}px`,
    }
  }
}

watch([() => props.modelValue, currentLang, () => props.resourcesCount, () => props.assessmentsCount], updateIndicator)
onMounted(updateIndicator)

const handleKeydown = (e: KeyboardEvent, currentIdx: number) => {
  const list = tabs.value
  if (e.key === 'ArrowRight') {
    e.preventDefault()
    const next = list[(currentIdx + 1) % list.length]
    emit('update:modelValue', next.id)
    tabRefs.value[next.id]?.focus()
  } else if (e.key === 'ArrowLeft') {
    e.preventDefault()
    const prev = list[(currentIdx - 1 + list.length) % list.length]
    emit('update:modelValue', prev.id)
    tabRefs.value[prev.id]?.focus()
  }
}
</script>

<template>
  <div class="border-b border-slate-100 dark:border-student-line px-4 sm:px-6 pt-2 bg-slate-50/40 dark:bg-student-panel">
    <div role="tablist" :aria-label="isKm ? 'ផ្នែកមេរៀន' : 'Lesson sections'" class="relative flex items-center gap-5 sm:gap-6 overflow-x-auto no-scrollbar">
      <button
        v-for="(tab, idx) in tabs"
        :key="tab.id"
        :ref="(el) => { tabRefs[tab.id] = el as HTMLElement }"
        :id="`tab-${tab.id}`"
        role="tab"
        type="button"
        :aria-selected="modelValue === tab.id"
        :aria-controls="`panel-${tab.id}`"
        @click="emit('update:modelValue', tab.id)"
        @keydown="handleKeydown($event, idx)"
        class="pb-3.5 pt-2 px-1 text-xs sm:text-[13px] whitespace-nowrap inline-flex items-center gap-1.5 transition-colors duration-200 cursor-pointer focus:outline-none"
        :class="
          modelValue === tab.id
            ? 'text-indigo-600 dark:text-indigo-400 font-bold'
            : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium'
        "
      >
        <component :is="tab.icon" class="w-3.5 h-3.5 shrink-0" />
        <span>{{ tab.label }}</span>
        <span
          v-if="tab.id === 'resources' && resourcesCount > 0"
          class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300"
        >
          {{ resourcesCount }}
        </span>
        <span
          v-if="tab.id === 'assessments' && (assessmentsCount ?? 0) > 0"
          class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300"
        >
          {{ assessmentsCount }}
        </span>
        <span
          v-if="tab.id === 'discussion' && discussionCount > 0"
          class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-violet-50 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300"
        >
          {{ discussionCount }}
        </span>
      </button>

      <!-- Animated sliding underline -->
      <span
        aria-hidden="true"
        class="absolute bottom-0 h-[2.5px] rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) transition-all duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
        :style="indicatorStyle"
      ></span>
    </div>
  </div>
</template>
