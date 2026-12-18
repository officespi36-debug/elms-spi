<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { Check, Plus, X } from 'lucide-vue-next'
import UiCard from '@/Components/UI/UiCard.vue'
import UiButton from '@/Components/UI/UiButton.vue'
import UiProgress from '@/Components/UI/UiProgress.vue'
import UiSkeleton from '@/Components/UI/UiSkeleton.vue'
import { tr } from '@/utils/tr'
import { latinDigits } from '@/utils/format'

export interface GoalItem {
  id: string
  title: string
  titleKm?: string
  isCompleted: boolean
  targetRoute?: string
  createdAt: number
}

interface LegacyGoalPayload {
  items?: Array<{
    id?: string | number
    titleEn?: string
    titleKm?: string
    title?: string
    completed?: boolean
    isCompleted?: boolean
    href?: string
    targetRoute?: string
    createdAt?: number
  }>
}

const props = withDefaults(
  defineProps<{
    initialGoals?: LegacyGoalPayload | GoalItem[] | null
    userId?: string | number | null
    currentLang?: 'km' | 'en'
    isLoading?: boolean
    onOpenTask?: (task: GoalItem) => void
  }>(),
  {
    initialGoals: null,
    userId: null,
    currentLang: 'en',
    isLoading: false,
    onOpenTask: undefined,
  }
)

const emit = defineEmits<{
  (e: 'open-task', task: GoalItem): void
  (e: 'progress', value: { done: number; total: number; percent: number }): void
}>()

const mapGoalPayload = (payload: LegacyGoalPayload | GoalItem[] | null | undefined): GoalItem[] => {
  if (Array.isArray(payload)) {
    return payload.map((item, index) => ({
      id: String(item.id ?? index),
      title: String(item.title ?? ''),
      titleKm: item.titleKm ? String(item.titleKm) : undefined,
      isCompleted: Boolean(item.isCompleted),
      targetRoute: item.targetRoute || '/student/my-courses/enrolled',
      createdAt: Number(item.createdAt || Date.now()),
    }))
  }

  if (payload && Array.isArray(payload.items)) {
    return payload.items.map((item, index) => ({
      id: String(item.id ?? index),
      title: item.titleEn || item.title || item.titleKm || '',
      titleKm: item.titleKm || item.titleEn || item.title,
      isCompleted: Boolean(item.isCompleted ?? item.completed),
      targetRoute: item.targetRoute || item.href || '/student/my-courses/enrolled',
      createdAt: Number(item.createdAt || Date.now()),
    }))
  }

  return []
}

const goals = ref<GoalItem[]>(mapGoalPayload(props.initialGoals))
const isAddingGoal = ref(false)
const isSaving = ref(false)
const pendingIds = ref<Record<string, boolean>>({})
const goalError = ref<string | null>(null)
const newGoalTitle = ref('')
const goalInputRef = ref<HTMLInputElement | null>(null)

const getCsrfHeaders = (): Record<string, string> => {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  }
  if (typeof document !== 'undefined') {
    const meta = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content
    if (meta) {
      headers['X-CSRF-TOKEN'] = meta
    } else {
      const xsrfMatch = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
      if (xsrfMatch) {
        headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfMatch[1])
      }
    }
  }
  return headers
}

const syncFromProps = () => {
  goals.value = mapGoalPayload(props.initialGoals)
}

// `goals` is already built from the props above, so there is no re-sync on mount:
// replacing the list right after mounting re-rendered the <TransitionGroup>, which
// measures every row (getBoundingClientRect) and forced a full-page style + layout
// in the middle of loading the dashboard. Later prop changes are handled here.
watch(
  () => props.initialGoals,
  () => {
    syncFromProps()
  },
  { deep: true }
)

const totalCount = computed(() => goals.value.length)
const completedCount = computed(() => goals.value.filter(g => g.isCompleted).length)
const progressPercent = computed(() =>
  totalCount.value === 0 ? 0 : Math.round((completedCount.value / totalCount.value) * 100)
)

// Let the page show the same progress elsewhere (the welcome banner's ring).
watch([completedCount, totalCount], () => {
  emit('progress', { done: completedCount.value, total: totalCount.value, percent: progressPercent.value })
}, { immediate: true })

const toggleGoal = async (goalId: string) => {
  const target = goals.value.find(g => g.id === goalId)
  if (!target || pendingIds.value[goalId]) return

  goalError.value = null
  const previous = target.isCompleted
  target.isCompleted = !previous
  pendingIds.value[goalId] = true

  try {
    const response = await fetch(`/student/goals/${encodeURIComponent(goalId)}`, {
      method: 'PATCH',
      credentials: 'same-origin',
      headers: getCsrfHeaders(),
      body: JSON.stringify({ is_completed: target.isCompleted }),
    })

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    const data = await response.json().catch(() => null)
    if (data?.todayGoals) {
      goals.value = mapGoalPayload(data.todayGoals)
    }
  } catch {
    target.isCompleted = previous
    goalError.value = props.currentLang === 'km'
      ? 'មិនអាចរក្សាទុកការផ្លាស់ប្តូរគោលដៅបានទេ'
      : 'Could not update study goal'
  } finally {
    pendingIds.value[goalId] = false
  }
}

const deleteGoal = async (goalId: string) => {
  if (pendingIds.value[goalId]) return
  goalError.value = null
  const snapshot = [...goals.value]
  goals.value = goals.value.filter(g => g.id !== goalId)
  pendingIds.value[goalId] = true

  try {
    const response = await fetch(`/student/goals/${encodeURIComponent(goalId)}`, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: getCsrfHeaders(),
    })

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    const data = await response.json().catch(() => null)
    if (data?.todayGoals) {
      goals.value = mapGoalPayload(data.todayGoals)
    }
  } catch {
    goals.value = snapshot
    goalError.value = props.currentLang === 'km'
      ? 'មិនអាចលុបគោលដៅបានទេ'
      : 'Could not delete study goal'
  } finally {
    pendingIds.value[goalId] = false
  }
}

const openAddInput = async () => {
  isAddingGoal.value = !isAddingGoal.value
  goalError.value = null
  if (isAddingGoal.value) {
    await nextTick()
    goalInputRef.value?.focus()
  } else {
    newGoalTitle.value = ''
  }
}

const cancelAddGoal = () => {
  newGoalTitle.value = ''
  goalError.value = null
  isAddingGoal.value = false
}

const saveNewGoal = async () => {
  const trimmed = newGoalTitle.value.trim()
  if (!trimmed || isSaving.value) return

  isSaving.value = true
  goalError.value = null

  try {
    const response = await fetch('/student/goals', {
      method: 'POST',
      credentials: 'same-origin',
      headers: getCsrfHeaders(),
      body: JSON.stringify({
        title: trimmed,
        title_km: trimmed,
        target_route: '/student/my-courses/enrolled',
      }),
    })

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    const data = await response.json().catch(() => null)
    if (data?.todayGoals) {
      goals.value = mapGoalPayload(data.todayGoals)
    } else if (data?.goal) {
      goals.value.push(data.goal)
    }

    newGoalTitle.value = ''
    isAddingGoal.value = false
  } catch {
    goalError.value = props.currentLang === 'km'
      ? 'មិនអាចរក្សាទុកគោលដៅទៅ Database បានទេ'
      : 'Could not save study goal to database'
  } finally {
    isSaving.value = false
  }
}

const QUICK_GOALS = [
  { en: 'Complete 1 lesson today', km: 'បញ្ចប់មេរៀន 1 ថ្ងៃនេះ', href: '/student/my-courses/current' },
  { en: 'Practice 1 course quiz', km: 'អនុវត្ត Quiz 1 វគ្គ', href: '/student/quizzes/practice' },
]

const quickAddGoal = async (titleEn: string, titleKm: string, targetRoute: string) => {
  if (isSaving.value) return
  isSaving.value = true
  goalError.value = null

  try {
    const response = await fetch('/student/goals', {
      method: 'POST',
      credentials: 'same-origin',
      headers: getCsrfHeaders(),
      body: JSON.stringify({
        title: titleEn,
        title_km: titleKm,
        target_route: targetRoute,
      }),
    })

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    const data = await response.json().catch(() => null)
    if (data?.todayGoals) {
      goals.value = mapGoalPayload(data.todayGoals)
    } else if (data?.goal) {
      goals.value.push(data.goal)
    }
  } catch {
    goalError.value = props.currentLang === 'km'
      ? 'មិនអាចរក្សាទុកគោលដៅទៅ Database បានទេ'
      : 'Could not save study goal to database'
  } finally {
    isSaving.value = false
  }
}

const handleOpenTask = (task: GoalItem) => {
  if (props.onOpenTask) {
    props.onOpenTask(task)
    return
  }
  emit('open-task', task)
  if (task.targetRoute) {
    router.visit(task.targetRoute)
  }
}
</script>

<template>
  <UiCard :title="tr('dash.goals.title')" :aria-busy="isLoading || undefined" class="flex flex-col">
    <template v-if="!isLoading" #action>
      <button
        type="button"
        class="shrink-0 -my-2.5 -mr-2 inline-flex items-center gap-1 min-h-11 px-2 rounded-control text-label font-semibold text-primary hover:bg-hover cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
        :aria-expanded="isAddingGoal"
        @click="openAddInput"
      >
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ tr('dash.goals.add') }}
      </button>
    </template>

    <div v-if="isLoading" class="space-y-3">
      <UiSkeleton class="h-2 w-full" />
      <UiSkeleton v-for="n in 3" :key="n" class="h-11 w-full" />
    </div>

    <template v-else>
      <div v-if="totalCount > 0">
        <UiProgress
          :value="progressPercent"
          size="sm"
          :tone="progressPercent === 100 ? 'success' : 'primary'"
          :label="tr('dash.goals.title')"
          :value-text="tr('dash.goals.progress', { done: completedCount, total: totalCount })"
        />
        <p class="mt-2 text-caption" :class="progressPercent === 100 ? 'font-medium text-success' : 'text-fg-secondary'">
          <template v-if="progressPercent === 100">{{ tr('dash.goals.allDone') }}</template>
          <template v-else>{{ tr('dash.goals.progress', { done: completedCount, total: totalCount }) }}</template>
        </p>
      </div>

      <form v-if="isAddingGoal" class="mt-4 flex flex-col gap-2" @submit.prevent="saveNewGoal">
        <input
          ref="goalInputRef"
          v-model="newGoalTitle"
          type="text"
          maxlength="120"
          :aria-label="tr('dash.goals.new')"
          :placeholder="tr('dash.goals.placeholder')"
          class="w-full h-11 px-3 rounded-control bg-surface border border-border-strong text-label text-fg placeholder:text-fg-muted outline-none focus:border-primary focus:ring-1 focus:ring-primary"
          @keydown.esc.prevent="cancelAddGoal"
        />
        <div class="flex items-center justify-end gap-2">
          <UiButton variant="ghost" size="sm" @click="cancelAddGoal">{{ tr('dash.goals.cancel') }}</UiButton>
          <UiButton variant="primary" size="sm" type="submit" :disabled="!newGoalTitle.trim()" :loading="isSaving">
            {{ isSaving ? tr('dash.goals.saving') : tr('dash.goals.save') }}
          </UiButton>
        </div>
      </form>

      <p v-if="goalError" role="alert" class="mt-3 text-caption font-medium text-danger">{{ goalError }}</p>

      <TransitionGroup
        v-if="goals.length > 0"
        name="goal-list"
        tag="ul"
        class="relative mt-2 flex flex-col divide-y divide-border"
      >
        <li v-for="item in goals" :key="item.id" class="group flex items-center gap-1 py-1.5 min-h-14">
          <button
            type="button"
            role="checkbox"
            :aria-checked="item.isCompleted"
            class="flex-1 min-w-0 flex items-start gap-3 py-1.5 text-left rounded-control cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            @click="toggleGoal(item.id)"
          >
            <span
              class="mt-0.5 w-5 h-5 rounded-[6px] border-2 flex items-center justify-center shrink-0"
              :class="item.isCompleted ? 'bg-success border-success text-on-primary' : 'border-border-strong group-hover:border-primary'"
            >
              <Check v-if="item.isCompleted" class="w-3.5 h-3.5" :stroke-width="3" aria-hidden="true" />
            </span>
            <span
              class="min-w-0 text-label break-words line-clamp-2"
              :class="item.isCompleted ? 'line-through text-fg-muted' : 'font-medium text-fg'"
            >{{ latinDigits(currentLang === 'km' ? (item.titleKm || item.title) : item.title) }}</span>
          </button>
          <button
            type="button"
            class="w-11 h-11 pointer-fine:w-9 pointer-fine:h-9 shrink-0 rounded-control inline-flex items-center justify-center pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 focus-visible:opacity-100 text-fg-muted hover:text-danger hover:bg-danger-soft cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
            :aria-label="tr('dash.goals.delete')"
            :title="tr('dash.goals.delete')"
            @click="deleteGoal(item.id)"
          >
            <X class="w-4 h-4" aria-hidden="true" />
          </button>
          <button
            type="button"
            class="-mr-2 min-h-11 px-2 shrink-0 rounded-control text-label font-semibold text-primary hover:bg-hover cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
            @click="handleOpenTask(item)"
          >{{ tr('dash.goals.open') }}</button>
        </li>
      </TransitionGroup>

      <div v-else-if="!isAddingGoal" class="py-2">
        <p class="text-label text-fg-secondary">{{ tr('dash.goals.empty') }}</p>
        <div class="mt-3 flex flex-col gap-2">
          <button
            v-for="q in QUICK_GOALS"
            :key="q.en"
            type="button"
            :disabled="isSaving"
            class="min-h-11 px-3 rounded-control border border-border-strong flex items-center gap-2.5 text-left text-label font-medium text-fg hover:bg-hover disabled:opacity-55 cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
            @click="quickAddGoal(q.en, q.km, q.href)"
          >
            <Plus class="w-4 h-4 shrink-0 text-fg-muted" aria-hidden="true" />
            {{ currentLang === 'km' ? q.km : q.en }}
          </button>
        </div>
      </div>
    </template>
  </UiCard>
</template>

<style scoped>
.goal-list-enter-active,
.goal-list-leave-active {
  transition: opacity 200ms ease-out;
}
.goal-list-enter-from,
.goal-list-leave-to {
  opacity: 0;
}
.goal-list-move {
  transition: transform 200ms ease-out;
}
</style>
