<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowRight, Check, CircleAlert, Plus, RefreshCw, Target, X } from 'lucide-vue-next'
import AppButton from '@/Components/Student/AppButton.vue'
import IconButton from '@/Components/Student/IconButton.vue'
import StateMessage from '@/Components/Student/StateMessage.vue'
import SurfaceCard from '@/Components/Student/SurfaceCard.vue'

// The server sends goals in two shapes (dashboard payload and goal API), so every field is read leniently.
interface RawGoal {
  id?: string | number
  title?: string
  titleEn?: string
  titleKm?: string
  completed?: boolean
  isCompleted?: boolean
  href?: string
  targetRoute?: string
}
interface Goal { id: string; title: string; titleKm: string; done: boolean; href: string }

const props = defineProps<{
  goals?: { items?: RawGoal[] } | RawGoal[] | null
  lang: string
  loading?: boolean
  error?: boolean
}>()
const emit = defineEmits<{ progress: [value: { done: number; total: number }]; retry: [] }>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)

const DEFAULT_HREF = '/student/my-courses/enrolled'
const read = (payload: typeof props.goals): Goal[] =>
  ((Array.isArray(payload) ? payload : payload?.items) ?? []).map((g, i) => {
    const title = g.titleEn || g.title || g.titleKm || ''
    return {
      id: String(g.id ?? i),
      title,
      titleKm: g.titleKm || title,
      done: Boolean(g.isCompleted ?? g.completed),
      href: g.targetRoute || g.href || DEFAULT_HREF,
    }
  })

const goals = ref<Goal[]>(read(props.goals))
watch(() => props.goals, () => { goals.value = read(props.goals) }, { deep: true })

const doneCount = computed(() => goals.value.filter(g => g.done).length)
const percent = computed(() => (goals.value.length ? Math.round((doneCount.value / goals.value.length) * 100) : 0))
watch([doneCount, () => goals.value.length], () => emit('progress', { done: doneCount.value, total: goals.value.length }), { immediate: true })

const problem = ref('')
const pending = ref(new Set<string>())
const saving = ref(false)

// Sends one change and takes over the list the server answers with. Throws when it was not saved.
const save = async (method: 'POST' | 'PATCH' | 'DELETE', url: string, body?: unknown) => {
  const response = await fetch(url, {
    method,
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || '',
    },
    body: body ? JSON.stringify(body) : undefined,
  })
  if (!response.ok) throw new Error(`HTTP ${response.status}`)
  const data = await response.json().catch(() => null)
  if (data?.todayGoals) goals.value = read(data.todayGoals)
  else if (data?.goal) goals.value.push(...read([data.goal]))
}

const toggle = async (goal: Goal) => {
  if (pending.value.has(goal.id)) return
  problem.value = ''
  pending.value.add(goal.id)
  goal.done = !goal.done
  try {
    await save('PATCH', `/student/goals/${encodeURIComponent(goal.id)}`, { is_completed: goal.done })
  } catch {
    goal.done = !goal.done
    problem.value = t('មិនអាចរក្សាទុកការផ្លាស់ប្តូរបានទេ', 'Could not save that change')
  } finally {
    pending.value.delete(goal.id)
  }
}

const remove = async (goal: Goal) => {
  if (pending.value.has(goal.id)) return
  problem.value = ''
  pending.value.add(goal.id)
  const before = [...goals.value]
  goals.value = goals.value.filter(g => g.id !== goal.id)
  try {
    await save('DELETE', `/student/goals/${encodeURIComponent(goal.id)}`)
  } catch {
    goals.value = before
    problem.value = t('មិនអាចលុបគោលដៅបានទេ', 'Could not delete that goal')
  } finally {
    pending.value.delete(goal.id)
  }
}

const adding = ref(false)
const draft = ref('')
const field = ref<HTMLInputElement | null>(null)
const startAdding = async () => {
  adding.value = !adding.value
  draft.value = ''
  problem.value = ''
  if (!adding.value) return
  await nextTick()
  field.value?.focus()
}
const add = async (title: string, titleKm: string, href: string) => {
  if (!title || saving.value) return
  saving.value = true
  problem.value = ''
  try {
    await save('POST', '/student/goals', { title, title_km: titleKm, target_route: href })
    adding.value = false
    draft.value = ''
  } catch {
    problem.value = t('មិនអាចរក្សាទុកគោលដៅបានទេ', 'Could not save that goal')
  } finally {
    saving.value = false
  }
}
const addDraft = () => add(draft.value.trim(), draft.value.trim(), DEFAULT_HREF)

const SUGGESTIONS = [
  { en: 'Complete 1 lesson today', km: 'បញ្ចប់មេរៀន 1 ថ្ងៃនេះ', href: '/student/my-courses/current' },
  { en: 'Practice 1 course quiz', km: 'អនុវត្ត Quiz 1 វគ្គ', href: '/student/quizzes/practice' },
]
</script>

<template>
  <SurfaceCard :title="t('គោលដៅថ្ងៃនេះ', 'Today\'s goals')" :aria-busy="loading || undefined">
    <template v-if="!loading && !error" #actions>
      <AppButton variant="ghost" :icon="Plus" :aria-expanded="adding" @click="startAdding">{{ t('បន្ថែម', 'Add') }}</AppButton>
    </template>

    <div v-if="loading">
      <div class="ds-skeleton h-1.5 w-full"></div>
      <div v-for="n in 3" :key="n" class="mt-4 flex gap-3"><div class="ds-skeleton size-icon"></div><div class="ds-skeleton h-4 flex-1"></div></div>
    </div>

    <StateMessage v-else-if="error" tone="error" :icon="CircleAlert" :text="t('មិនអាចផ្ទុកគោលដៅបានទេ', 'Could not load your goals')">
      <AppButton :icon="RefreshCw" @click="emit('retry')">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</AppButton>
    </StateMessage>

    <template v-else>
      <div v-if="goals.length">
        <div class="h-1.5 overflow-hidden rounded-full bg-fill-strong" aria-hidden="true">
          <div class="h-full rounded-full bg-accent transition-[width] duration-drawer ease-ui" :style="{ width: `${percent}%` }"></div>
        </div>
        <p :class="['mt-1 text-caption', percent === 100 ? 'text-success' : 'text-ink-muted']" aria-live="polite">
          {{ percent === 100
            ? t('សម្រេចគោលដៅទាំងអស់ហើយ', 'All goals done')
            : t(`រួចរាល់ ${doneCount} ក្នុង ${goals.length} គោលដៅ`, `${doneCount} of ${goals.length} goals done`) }}
        </p>
      </div>

      <form v-if="adding" class="mt-3" @submit.prevent="addDraft" @keydown.esc.prevent="startAdding">
        <input
          ref="field"
          v-model="draft"
          type="text"
          maxlength="120"
          :aria-label="t('គោលដៅថ្មី', 'New goal')"
          :placeholder="t('ថ្ងៃនេះអ្នកចង់រៀនអ្វី?', 'What do you want to study today?')"
          class="h-control w-full rounded-control border border-line-control bg-surface px-3 text-body text-ink outline-none placeholder:text-ink-muted placeholder:opacity-100! focus-visible:border-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent pointer-coarse:h-10"
        />
        <div class="mt-3 flex justify-end gap-2">
          <AppButton @click="startAdding">{{ t('បោះបង់', 'Cancel') }}</AppButton>
          <AppButton type="submit" :loading="saving" :disabled="!draft.trim()">{{ t('រក្សាទុក', 'Save') }}</AppButton>
        </div>
      </form>

      <p v-if="problem" role="alert" class="mt-3 flex items-center gap-2 text-label text-danger"><CircleAlert aria-hidden="true" />{{ problem }}</p>

      <ul v-if="goals.length" class="mt-2 divide-y divide-line">
        <li v-for="goal in goals" :key="goal.id" class="group flex items-center gap-1 py-2 last:pb-0">
          <button
            type="button"
            role="checkbox"
            :aria-checked="goal.done"
            class="flex min-w-0 flex-1 items-start gap-3 rounded-control py-1 text-left"
            @click="toggle(goal)"
          >
            <span
              :class="[
                'mt-0.5 flex size-icon shrink-0 items-center justify-center rounded border transition-colors duration-hover ease-ui',
                goal.done ? 'border-accent bg-accent text-on-accent' : 'border-line-control group-hover:border-accent',
              ]"
            >
              <Check v-if="goal.done" class="size-3.5! stroke-2!" aria-hidden="true" />
            </span>
            <span :class="['line-clamp-2 break-words text-body', goal.done ? 'text-ink-muted' : 'text-ink']">{{ t(goal.titleKm, goal.title) }}</span>
          </button>
          <IconButton
            tone="danger"
            :icon="X"
            :label="t('លុបគោលដៅ', 'Delete goal')"
            class="pointer-fine:opacity-0 pointer-fine:group-focus-within:opacity-100 pointer-fine:group-hover:opacity-100"
            @click="remove(goal)"
          />
          <IconButton class="-mr-2" :icon="ArrowRight" :label="t('បើក', 'Open')" @click="router.visit(goal.href)" />
        </li>
      </ul>

      <StateMessage v-else-if="!adding" :icon="Target" :text="t('ថ្ងៃនេះមិនទាន់មានគោលដៅទេ។ ចាប់ផ្តើមពីមួយក្នុងចំណោមនេះ៖', 'No goals for today yet. Start with one of these:')">
        <div class="flex flex-col gap-2">
          <AppButton v-for="s in SUGGESTIONS" :key="s.en" :icon="Plus" :disabled="saving" @click="add(s.en, s.km, s.href)">{{ t(s.km, s.en) }}</AppButton>
        </div>
      </StateMessage>
    </template>
  </SurfaceCard>
</template>
