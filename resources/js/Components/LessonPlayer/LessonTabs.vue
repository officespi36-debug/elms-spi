<script setup lang="ts">
import { ref, computed, watch, onMounted, nextTick } from 'vue'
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

const tabs = computed<Array<{ id: LessonTabId; label: string }>>(() => {
  const base: Array<{ id: LessonTabId; label: string }> = [
    { id: 'overview', label: isKm.value ? 'ការពិពណ៌នា' : 'Description' },
    { id: 'content', label: isKm.value ? 'ខ្លឹមសារមេរៀន' : 'Lesson Content' },
    { id: 'resources', label: isKm.value ? 'ឯកសារ' : 'Materials' },
  ]
  if ((props.assessmentsCount ?? 0) > 0) {
    base.push({ id: 'assessments', label: isKm.value ? 'តេស្តសមត្ថភាព' : 'Test' })
  }
  base.push({ id: 'discussion', label: isKm.value ? 'ការពិភាក្សា' : 'Discussion' })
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
  <div
    class="sticky top-[68px] z-20 bg-white/95 dark:bg-[#1e1f20]/95 backdrop-blur-md border border-slate-200/80 dark:border-[#2d2f31] border-b-slate-200/80 px-4 sm:px-6 pt-3 rounded-t-[20px]"
  >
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
        class="pb-3.5 px-1 min-h-[44px] text-xs sm:text-sm whitespace-nowrap flex items-center gap-2 transition-colors duration-200 cursor-pointer focus:outline-none focus-visible:text-indigo-600 dark:focus-visible:text-indigo-300"
        :class="
          modelValue === tab.id
            ? 'text-indigo-600 dark:text-indigo-400 font-bold'
            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-medium'
        "
      >
        <span>{{ tab.label }}</span>
        <span
          v-if="tab.id === 'resources' && resourcesCount > 0"
          class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300"
        >
          {{ resourcesCount }}
        </span>
        <span
          v-if="tab.id === 'assessments' && (assessmentsCount ?? 0) > 0"
          class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300"
        >
          {{ assessmentsCount }}
        </span>
        <span
          v-if="tab.id === 'discussion' && discussionCount > 0"
          class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums bg-violet-50 dark:bg-violet-950/50 text-violet-700 dark:text-violet-300"
        >
          {{ discussionCount }}
        </span>
      </button>

      <!-- Animated sliding underline -->
      <span
        aria-hidden="true"
        class="absolute bottom-0 h-[2.5px] rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] transition-all duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
        :style="indicatorStyle"
      ></span>
    </div>
  </div>
</template>
