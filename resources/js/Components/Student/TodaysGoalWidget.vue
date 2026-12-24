<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { BookOpen, ClipboardCheck, Check, Plus, X } from 'lucide-vue-next'
import DashCard from '@/Components/Student/DashCard.vue'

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
const hiddenIds = ref<string[]>([])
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

const visibleGoals = computed(() => goals.value.filter(g => !hiddenIds.value.includes(g.id)))
const totalCount = computed(() => visibleGoals.value.length)
const completedCount = computed(() => visibleGoals.value.filter(g => g.isCompleted).length)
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

// Deleting hides the goal at once and tells the server only when the undo time is over,
// so a mistaken tap can be taken back. Hidden goals stay out of the list even if another
// response or a refresh still contains them.
const UNDO_MS = 8000
const undoGoal = ref<GoalItem | null>(null)
const undoButtonRef = ref<HTMLButtonElement | null>(null)
let undoTimer: ReturnType<typeof setTimeout> | null = null

const unhide = (goalId: string) => {
  hiddenIds.value = hiddenIds.value.filter(id => id !== goalId)
}

const commitDelete = async () => {
  if (undoTimer) clearTimeout(undoTimer)
  undoTimer = null
  const goalId = undoGoal.value?.id
  if (!goalId) return
  undoGoal.value = null

  try {
    const response = await fetch(`/student/goals/${encodeURIComponent(goalId)}`, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: getCsrfHeaders(),
      keepalive: true, // still sent when the student leaves the page before the undo time ends
    })

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    goals.value = goals.value.filter(g => g.id !== goalId)
  } catch {
    unhide(goalId)
    goalError.value = props.currentLang === 'km'
      ? 'មិនអាចលុបគោលដៅបានទេ'
      : 'Could not delete study goal'
  }
}

const deleteGoal = async (goal: GoalItem) => {
  if (pendingIds.value[goal.id]) return
  goalError.value = null
  commitDelete() // an earlier delete still waiting for undo becomes final
  hiddenIds.value.push(goal.id)
  undoGoal.value = goal
  undoTimer = setTimeout(commitDelete, UNDO_MS)
  await nextTick()
  undoButtonRef.value?.focus({ preventScroll: true })
}

const undoDelete = () => {
  if (undoTimer) clearTimeout(undoTimer)
  undoTimer = null
  if (undoGoal.value) unhide(undoGoal.value.id)
  undoGoal.value = null
}

onMounted(() => window.addEventListener('pagehide', commitDelete))
onBeforeUnmount(() => {
  window.removeEventListener('pagehide', commitDelete)
  commitDelete()
})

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
  { icon: BookOpen, en: 'Complete 1 lesson today', km: 'បញ្ចប់មេរៀន 1 ថ្ងៃនេះ', href: '/student/my-courses/current' },
  { icon: ClipboardCheck, en: 'Practice 1 course quiz', km: 'អនុវត្ត Quiz 1 វគ្គ', href: '/student/quizzes/practice' },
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
  <DashCard dash-icon="goals" :title="currentLang === 'km' ? 'គោលដៅថ្ងៃនេះ' : 'Today\'s goals'">
    <template v-if="!isLoading" #actions>
      <button
        @click="openAddInput"
        type="button"
        class="nav-motion -mr-2 h-8 pl-1.5 pr-2 rounded-lg inline-flex items-center gap-1 text-[13px] font-medium whitespace-nowrap text-[#6a3df0] dark:text-[#b9a5ff] hover:bg-[#7045F5]/[0.08] dark:hover:bg-white/[0.07] transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
        :aria-expanded="isAddingGoal"
      >
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ currentLang === 'km' ? 'បន្ថែម' : 'Add' }}
      </button>
    </template>

    <div v-if="isLoading" class="space-y-4 animate-pulse" aria-busy="true">
      <div class="h-2 w-full bg-slate-100 dark:bg-white/[0.06] rounded-full"></div>
      <div v-for="n in 3" :key="n" class="h-11 w-full bg-slate-100 dark:bg-white/[0.06] rounded-lg"></div>
    </div>

    <template v-else>
      <!-- Progress -->
      <div v-if="totalCount > 0">
        <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden" aria-hidden="true">
          <div
            class="nav-motion h-full rounded-full transition-[width] duration-500 ease-out"
            :class="progressPercent === 100 ? 'bg-emerald-600 dark:bg-[#61bd97]' : 'bg-[#6a3df0] dark:bg-[#a196f1]'"
            :style="{ width: `${progressPercent}%` }"
          ></div>
        </div>
        <p class="mt-2 text-[13px] leading-relaxed" :class="progressPercent === 100 ? 'font-medium text-emerald-700 dark:text-[#82d9b4]' : 'text-slate-600 dark:text-slate-300'">
          <template v-if="progressPercent === 100">{{ currentLang === 'km' ? 'សម្រេចគោលដៅទាំងអស់ហើយ' : 'All goals done' }}</template>
          <template v-else>{{ currentLang === 'km' ? `រួចរាល់ ${completedCount} ក្នុង ${totalCount} គោលដៅ` : `${completedCount} of ${totalCount} goals done` }}</template>
        </p>
      </div>

      <!-- Add a goal -->
      <form v-if="isAddingGoal" class="mt-4 flex flex-col gap-2" @submit.prevent="saveNewGoal">
        <input
          ref="goalInputRef"
          v-model="newGoalTitle"
          type="text"
          maxlength="120"
          :aria-label="currentLang === 'km' ? 'គោលដៅថ្មី' : 'New goal'"
          :placeholder="currentLang === 'km' ? 'ថ្ងៃនេះអ្នកចង់រៀនអ្វី?' : 'What do you want to study today?'"
          class="w-full h-11 px-3.5 rounded-[10px] bg-white dark:bg-student-inset border border-slate-300 dark:border-white/20 text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-500 dark:placeholder:text-slate-400 focus:outline-none focus:border-[#7045F5] focus:ring-1 focus:ring-[#7045F5]"
          @keydown.esc.prevent="cancelAddGoal"
        />
        <div class="flex items-center justify-end gap-2">
          <button
            @click="cancelAddGoal"
            type="button"
            class="nav-motion h-9 px-3 rounded-[10px] text-[13px] font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/[0.07] transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
          >{{ currentLang === 'km' ? 'បោះបង់' : 'Cancel' }}</button>
          <button
            type="submit"
            :disabled="!newGoalTitle.trim() || isSaving"
            class="nav-motion h-9 px-4 rounded-[10px] bg-[#6a3df0] hover:bg-[#5a2fd8] text-white text-[13px] font-semibold disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
          >{{ isSaving ? (currentLang === 'km' ? 'កំពុងរក្សាទុក...' : 'Saving...') : (currentLang === 'km' ? 'រក្សាទុក' : 'Save') }}</button>
        </div>
      </form>

      <p v-if="goalError" role="alert" class="mt-3 text-[13px] font-medium text-rose-700 dark:text-rose-400">{{ goalError }}</p>

      <div v-if="undoGoal" role="status" class="mt-3 flex items-center justify-between gap-3 rounded-[10px] bg-slate-100 dark:bg-white/[0.07] pl-3.5 pr-1.5 py-1.5 text-[13px] text-slate-700 dark:text-slate-200">
        <span class="min-w-0">{{ currentLang === 'km' ? 'បានលុបគោលដៅ' : 'Goal deleted' }}</span>
        <button
          ref="undoButtonRef"
          @click="undoDelete"
          type="button"
          class="nav-motion h-9 px-3 shrink-0 rounded-lg font-semibold text-[#6a3df0] dark:text-[#b9a5ff] hover:bg-[#7045F5]/[0.08] dark:hover:bg-white/[0.07] transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
        >{{ currentLang === 'km' ? 'មិនលុបវិញ' : 'Undo' }}</button>
      </div>

      <!-- Goals -->
      <TransitionGroup
        v-if="visibleGoals.length > 0"
        name="goal-list"
        tag="ul"
        class="relative mt-3 flex-1 flex flex-col divide-y divide-slate-100 dark:divide-white/[0.07]"
      >
        <li v-for="item in visibleGoals" :key="item.id" class="group flex flex-1 items-center gap-2 py-2.5 min-h-[3.75rem] max-h-24">
          <button
            @click="toggleGoal(item.id)"
            type="button"
            role="checkbox"
            :aria-checked="item.isCompleted"
            class="flex-1 min-w-0 flex items-start gap-3 text-left rounded-md cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
          >
            <span
              class="nav-motion mt-0.5 w-5 h-5 rounded-md border-2 flex items-center justify-center shrink-0 transition-colors duration-200"
              :class="item.isCompleted ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-400 dark:border-white/40 group-hover:border-[#6a3df0] dark:group-hover:border-[#b9a5ff]'"
            >
              <Check v-if="item.isCompleted" class="w-3.5 h-3.5" :stroke-width="3" aria-hidden="true" />
            </span>
            <span
              class="nav-motion min-w-0 text-sm leading-[1.6] break-words line-clamp-2 transition-colors duration-200"
              :class="item.isCompleted ? 'line-through decoration-slate-400 text-slate-500 dark:text-slate-400' : 'font-medium text-slate-800 dark:text-slate-100'"
            >{{ currentLang === 'km' ? (item.titleKm || item.title) : item.title }}</span>
          </button>
          <!-- Delete sits before Open, so the Open links stay on the card's right edge. -->
          <button
            @click="deleteGoal(item)"
            type="button"
            class="nav-motion w-8 h-8 shrink-0 rounded-lg inline-flex items-center justify-center [@media(hover:hover)]:opacity-0 group-hover:opacity-100 focus-visible:opacity-100 text-slate-400 hover:text-rose-700 dark:hover:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-[color,background-color,opacity] duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
            :aria-label="currentLang === 'km' ? 'លុបគោលដៅ' : 'Delete goal'"
            :title="currentLang === 'km' ? 'លុបគោលដៅ' : 'Delete goal'"
          >
            <X class="w-4 h-4" aria-hidden="true" />
          </button>
          <button
            @click="handleOpenTask(item)"
            type="button"
            class="nav-motion -mr-2 h-8 px-2 shrink-0 rounded-lg text-[13px] font-medium text-[#6a3df0] dark:text-[#b9a5ff] hover:bg-[#7045F5]/[0.08] dark:hover:bg-white/[0.07] transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
          >{{ currentLang === 'km' ? 'បើក' : 'Open' }}</button>
        </li>
      </TransitionGroup>

      <!-- No goals yet -->
      <div v-else-if="!isAddingGoal" class="flex-1 flex flex-col gap-4">
        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
          {{ currentLang === 'km' ? 'ជ្រើសរើសគោលដៅសម្រាប់ថ្ងៃនេះ' : 'Choose a goal for today' }}
        </p>
        <div class="flex flex-col gap-3">
          <button
            v-for="q in QUICK_GOALS"
            :key="q.en"
            @click="quickAddGoal(q.en, q.km, q.href)"
            :disabled="isSaving"
            type="button"
            class="nav-motion min-h-14 py-2 pl-2.5 pr-4 rounded-full border border-slate-200 bg-slate-50 dark:bg-white/[0.025] dark:border-white/15 flex items-center gap-2.5 text-left text-sm font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-white/[0.07] disabled:opacity-50 transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
          >
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-violet-100 text-violet-700 dark:bg-violet-400/15 dark:text-violet-300">
              <component :is="q.icon" class="size-[18px]" aria-hidden="true" />
            </span>
            <span class="flex-1">{{ currentLang === 'km' ? q.km : q.en }}</span>
            <Plus class="size-4 shrink-0 text-slate-500 dark:text-slate-300" aria-hidden="true" />
          </button>
        </div>
      </div>
    </template>
  </DashCard>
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
