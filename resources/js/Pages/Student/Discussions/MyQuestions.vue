<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface QuestionItem {
  id: number
  code?: string | null
  title: string
  detail: string
  course?: string | null
  chapter?: string | null
  status?: string | null
  is_answered: boolean
  priority?: string | null
  answer?: string | null
  answered_by?: string | null
  helpful_votes: number
  views: number
  asked_label?: string | null
  answered_label?: string | null
}

interface CourseOption {
  id: number
  title: string
}

const props = defineProps<{
  questions?: QuestionItem[]
  summary?: { total: number; answered: number; pending: number }
  filters?: { status?: string; search?: string }
  courses?: CourseOption[]
  counts?: Record<string, number>
}>()

const selectedThread = ref<QuestionItem | null>(null)
const searchQuery = ref(props.filters?.search ?? '')
const statusFilter = ref(props.filters?.status ?? 'all')
const helpfulMap = ref<Record<number, boolean>>({})

const questions = computed<QuestionItem[]>(() => props.questions ?? [])
const summary = computed(() => props.summary ?? { total: questions.value.length, answered: 0, pending: 0 })

const applyFilters = () => {
  router.get(
    '/student/discussions/my-questions',
    { status: statusFilter.value, search: searchQuery.value || undefined },
    { preserveState: true, preserveScroll: true, replace: true },
  )
}

const resetFilters = () => {
  searchQuery.value = ''
  statusFilter.value = 'all'
  applyFilters()
}

const openThread = (item: QuestionItem) => {
  selectedThread.value = item
}

const markHelpful = (item: QuestionItem) => {
  router.post(
    `/student/discussions/questions/${item.id}/helpful`,
    {},
    {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        helpfulMap.value[item.id] = !helpfulMap.value[item.id]
      },
    },
  )
}

const statusBadge = (item: QuestionItem) => {
  if (item.is_answered) return '🟢 Answered'
  if ((item.status ?? '') === 'open') return '🟡 In Progress'
  return '⏳ Pending Teacher'
}
</script>

<template>
  <StudentLayout title="My Questions History">
    <div class="space-y-6">

      <!-- Top Header Summary Bar -->
      <div class="bg-gradient-to-r from-amber-950 via-slate-900 to-indigo-950 border border-amber-900/60 rounded-3xl p-5 md:p-6 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <span class="px-3 py-1 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30 text-xs font-bold uppercase tracking-wider">
            📌 PERSONAL Q&amp;A HISTORY
          </span>
          <h1 class="text-xl md:text-2xl font-black text-white mt-1.5 flex items-center gap-2">
            <span>📌 MY QUESTIONS</span>
          </h1>
          <p class="text-xs text-slate-300 mt-1">
            តាមដានសំណួរដែលបានសួរ ពិនិត្យមើលចម្លើយពីគ្រូបង្រៀន និងបន្ថែមព័ត៌មានបន្ថែម
          </p>
        </div>

        <div class="flex items-center gap-3">
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Total Questions</p>
            <p class="text-base font-black text-amber-400">{{ summary.total }} Asked</p>
          </div>
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Answered</p>
            <p class="text-base font-black text-emerald-400">{{ summary.answered }}</p>
          </div>
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Pending</p>
            <p class="text-base font-black text-amber-300">{{ summary.pending }}</p>
          </div>
        </div>
      </div>

      <!-- SEARCH & FILTERS -->
      <div class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-5 shadow-xl flex flex-wrap items-center justify-between gap-3 text-xs">
        <input
          v-model="searchQuery"
          @keyup.enter="applyFilters"
          type="text"
          placeholder="Search keyword..."
          class="bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500"
        />
        <div class="flex items-center gap-2">
          <select v-model="statusFilter" @change="applyFilters" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-300">
            <option value="all">Status: All</option>
            <option value="pending">Pending</option>
            <option value="answered">Answered</option>
            <option value="solved">Solved</option>
          </select>
          <button @click="resetFilters" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-300 font-bold">
            Reset
          </button>
        </div>
      </div>

      <!-- Empty state -->
      <div v-if="questions.length === 0" class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-10 shadow-xl text-center space-y-3">
        <p class="text-3xl">💬</p>
        <p class="text-sm font-bold text-white">No questions yet</p>
        <p class="text-xs text-slate-400">Ask your first question and your teacher will reply here.</p>
        <a href="/student/discussions/ask" class="inline-block px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-md">
          ❓ Ask a Question
        </a>
      </div>

      <!-- QUESTIONS LIST -->
      <div v-else class="space-y-4">
        <div
          v-for="q in questions"
          :key="q.id"
          class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-6 shadow-xl space-y-4"
        >
          <div class="flex items-center justify-between border-b border-slate-700/60 pb-3">
            <span :class="[q.is_answered ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border-amber-500/30', 'px-3 py-1 rounded-full font-bold text-xs border']">
              {{ statusBadge(q) }}
            </span>
            <span class="text-xs text-slate-400 font-mono">Asked: {{ q.asked_label }}</span>
          </div>

          <div class="space-y-1 text-xs">
            <p class="text-slate-400">
              Course: <strong class="text-white">{{ q.course || 'General' }}</strong>
              <span v-if="q.chapter"> | {{ q.chapter }}</span>
              <span v-if="q.code" class="ml-2 text-slate-500 font-mono">#{{ q.code }}</span>
            </p>
            <h3 class="text-base font-black text-white">Title: "{{ q.title }}"</h3>
            <p class="text-slate-300 leading-relaxed">{{ q.detail }}</p>
            <p v-if="q.is_answered && q.answered_label" class="text-emerald-400 font-bold pt-1">
              Answered: {{ q.answered_label }} <span v-if="q.answered_by">by {{ q.answered_by }}</span>
            </p>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-700/60">
            <span class="text-[11px] text-slate-400 font-mono">👍 {{ q.helpful_votes }} helpful · 👁 {{ q.views }} views</span>
            <div class="flex items-center gap-2">
              <button @click="openThread(q)" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-md">
                {{ q.is_answered ? '👁 View Answer' : '👁 View Thread' }}
              </button>
              <button
                v-if="q.is_answered"
                @click="markHelpful(q)"
                :class="[helpfulMap[q.id] ? 'text-amber-400 border-amber-500/50' : 'text-emerald-400 border-slate-700', 'px-3.5 py-2 rounded-xl bg-slate-900 border font-bold text-xs']"
              >
                👍 Helpful
              </button>
              <a v-else href="/student/discussions/ask" class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-300 font-bold text-xs">
                📎 Add More Info
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- VIEW THREAD MODAL -->
      <div v-if="selectedThread" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-amber-500/40 rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
          <div class="border-b border-slate-800 pb-3 flex items-center justify-between">
            <h3 class="text-base font-black text-white">💬 Question Thread</h3>
            <button @click="selectedThread = null" class="text-slate-400 hover:text-white font-bold text-sm">✕</button>
          </div>

          <!-- Question Box -->
          <div class="p-4 bg-slate-950 rounded-2xl border border-slate-800 space-y-1 text-xs">
            <span class="text-amber-400 font-bold">👤 {{ selectedThread.title ? 'You' : 'Student' }} • {{ selectedThread.asked_label }}</span>
            <p class="text-white font-bold">{{ selectedThread.title }}</p>
            <p class="text-slate-300 whitespace-pre-line">{{ selectedThread.detail }}</p>
          </div>

          <!-- Teacher Answer Box -->
          <div v-if="selectedThread.answer" class="p-4 bg-emerald-950/50 border border-emerald-500/40 rounded-2xl space-y-1 text-xs">
            <span class="text-emerald-400 font-bold">👨‍🏫 {{ selectedThread.answered_by || 'Teacher' }} • Verified Answer</span>
            <p class="text-slate-200 mt-1 whitespace-pre-line">{{ selectedThread.answer }}</p>
          </div>
          <div v-else class="p-4 bg-amber-500/10 border border-amber-500/30 rounded-2xl text-xs text-amber-300">
            ⏳ Your teacher has not answered yet. You will be notified when a reply is posted.
          </div>

          <div class="flex justify-end pt-2">
            <button @click="selectedThread = null" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold text-xs">
              Close
            </button>
          </div>
        </div>
      </div>

    </div>
  </StudentLayout>
</template>
