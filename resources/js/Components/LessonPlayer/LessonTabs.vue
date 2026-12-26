<script setup lang="ts">
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { useLanguage } from '@/Services/i18n'

export type LessonTabId = 'content' | 'overview' | 'resources' | 'assessments' | 'discussion'

const props = defineProps<{
  modelValue: LessonTabId
  resourcesCount: number
  hasNotes: boolean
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
    ...(props.hasNotes ? [{ id: 'content' as LessonTabId, label: isKm.value ? 'ខ្លឹមសារមេរៀន' : 'Lesson notes' }] : []),
    { id: 'overview', label: isKm.value ? 'ការពិពណ៌នា' : 'Description' },
    { id: 'resources', label: isKm.value ? 'ឯកសារ' : 'Materials' },
  ]
  if ((props.assessmentsCount ?? 0) > 0) {
    base.push({ id: 'assessments', label: isKm.value ? 'តេស្ត និងកិច្ចការ' : 'Tests & work' })
  }
  base.push({ id: 'discussion', label: isKm.value ? 'ការពិភាក្សា' : 'Discussion' })
  return base
})

const countOf = (id: LessonTabId) => ({ resources: props.resourcesCount, assessments: props.assessmentsCount ?? 0, discussion: props.discussionCount } as Partial<Record<LessonTabId, number>>)[id] ?? 0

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

watch([() => props.modelValue, currentLang, () => props.resourcesCount, () => props.assessmentsCount, () => props.hasNotes, () => props.discussionCount], updateIndicator)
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
  <div class="border-b border-(--d-line) px-4 sm:px-6">
    <div role="tablist" :aria-label="isKm ? 'ផ្នែកមេរៀន' : 'Lesson sections'" class="relative [scrollbar-width:none] flex gap-6 overflow-x-auto">
      <button
        v-for="(tab, idx) in tabs"
        :id="`tab-${tab.id}`"
        :key="tab.id"
        :ref="(el) => { tabRefs[tab.id] = el as HTMLElement }"
        role="tab"
        type="button"
        :aria-selected="modelValue === tab.id"
        :aria-controls="`panel-${tab.id}`"
        :tabindex="modelValue === tab.id ? 0 : -1"
        class="inline-flex min-h-14 cursor-pointer items-center gap-2 whitespace-nowrap text-[15px] transition-colors"
        :class="modelValue === tab.id ? 'text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'"
        @click="emit('update:modelValue', tab.id)"
        @keydown="handleKeydown($event, idx)"
      >
        {{ tab.label }}
        <span v-if="countOf(tab.id)" class="text-sm tabular-nums text-(color:--d-muted)">{{ countOf(tab.id) }}</span>
      </button>
      <span aria-hidden="true" class="absolute bottom-0 h-0.5 bg-(--d-accent) transition-all duration-200" :style="indicatorStyle"></span>
    </div>
  </div>
</template>
