<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { recordQuestionView, toggleHelpful } from '@/Services/discussionApi'

interface FaqItem {
  id: number
  code?: string | null
  question: string
  answer?: string | null
  course?: string | null
  chapter?: string | null
  answered_by?: string | null
  helpful_votes: number
  is_helpful?: boolean
  views: number
  asked_by?: string | null
  updated_at?: string | null
}

interface CourseOption {
  id: number
  title: string
}

const props = defineProps<{
  faqs?: FaqItem[]
  filters?: { search?: string; course?: string }
  courses?: CourseOption[]
  counts?: Record<string, number>
}>()

const searchQuery = ref(props.filters?.search ?? '')
const courseFilter = ref(props.filters?.course ?? 'all')
const openIds = ref<Record<number, boolean>>({})
const voting = ref<Record<number, boolean>>({})
const voteError = ref('')
// Questions already reported as viewed while this page is open.
const viewed = new Set<number>()

const faqList = computed<FaqItem[]>(() => props.faqs ?? [])

const filteredFaqs = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return faqList.value
  return faqList.value.filter(
    (f) =>
      (f.question ?? '').toLowerCase().includes(q) ||
      (f.answer ?? '').toLowerCase().includes(q) ||
      (f.chapter ?? '').toLowerCase().includes(q),
  )
})

const applyFilters = () => {
  router.get(
    '/student/discussions/faq',
    {
      search: searchQuery.value || undefined,
      course: courseFilter.value,
    },
    { preserveState: true, preserveScroll: true, replace: true },
  )
}

const patchFaq = (id: number, patch: Partial<FaqItem>) => {
  router.replaceProp('faqs', (old: unknown) =>
    ((old as FaqItem[] | undefined) ?? []).map((f) => (f.id === id ? { ...f, ...patch } : f)),
  )
}

const toggleFaq = (faq: FaqItem) => {
  openIds.value[faq.id] = !openIds.value[faq.id]

  // Opening an answer counts as one view per student (stored in the database).
  if (openIds.value[faq.id] && !viewed.has(faq.id)) {
    viewed.add(faq.id)
    recordQuestionView(faq.id)
      .then((res) => {
        if (res.views !== faq.views) patchFaq(faq.id, { views: res.views })
      })
      .catch(() => viewed.delete(faq.id))
  }
}

const isOpen = (faq: FaqItem) => !!openIds.value[faq.id]

const markHelpful = async (faq: FaqItem) => {
  if (voting.value[faq.id]) return
  voting.value[faq.id] = true
  voteError.value = ''
  try {
    const res = await toggleHelpful(faq.id)
    patchFaq(faq.id, { is_helpful: res.helpful, helpful_votes: res.helpful_votes })
  } catch {
    voteError.value = 'Could not save your vote. Please try again.'
    setTimeout(() => { voteError.value = '' }, 4000)
  } finally {
    voting.value[faq.id] = false
  }
}
</script>

<template>
  <StudentLayout title="Course FAQ">
    <div class="space-y-6">

      <!-- Top Header Summary Bar -->
      <div class="bg-gradient-to-r from-emerald-950 via-slate-900 to-indigo-950 border border-emerald-900/60 rounded-3xl p-5 md:p-6 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-bold uppercase tracking-wider">
            📚 FREQUENTLY ASKED QUESTIONS
          </span>
          <h1 class="text-xl md:text-2xl font-black text-white mt-1.5 flex items-center gap-2">
            <span>📚 COURSE FAQ</span>
          </h1>
          <p class="text-xs text-slate-300 mt-1">
            សំណួរចម្លើយដែលគ្រូបង្រៀនបានផ្ទៀងផ្ទាត់ និងឆ្លើយរួច ស្វែងរកចម្លើយលឿនបំផុត
          </p>
        </div>

        <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
          <p class="text-[10px] text-slate-400 font-bold uppercase">Verified Answers</p>
          <p class="text-base font-black text-emerald-400">{{ faqList.length }}</p>
        </div>
      </div>

      <!-- SEARCH & COURSE FILTER -->
      <div class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-6 shadow-xl space-y-4">
        <input
          v-model="searchQuery"
          @keyup.enter="applyFilters"
          type="text"
          placeholder="Search question keyword..."
          class="w-full bg-slate-900 border border-slate-700 rounded-2xl px-4 py-3 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 font-bold"
        />

        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="font-bold text-slate-400">Course:</span>
          <button
            @click="courseFilter = 'all'; applyFilters()"
            :class="[
              courseFilter === 'all' ? 'bg-emerald-600 text-white font-bold' : 'bg-slate-900 text-slate-300 border border-slate-700',
              'px-3 py-1 rounded-full text-xs transition-all'
            ]"
          >
            [All]
          </button>
          <button
            v-for="c in (courses ?? [])"
            :key="c.id"
            @click="courseFilter = String(c.id); applyFilters()"
            :class="[
              courseFilter === String(c.id) ? 'bg-emerald-600 text-white font-bold' : 'bg-slate-900 text-slate-300 border border-slate-700',
              'px-3 py-1 rounded-full text-xs transition-all'
            ]"
          >
            [{{ c.title }}]
          </button>
        </div>
      </div>

      <p v-if="voteError" role="alert" class="px-4 py-2.5 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-rose-300 text-xs font-bold">
        {{ voteError }}
      </p>

      <!-- Empty state -->
      <div v-if="filteredFaqs.length === 0" class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-10 shadow-xl text-center space-y-3">
        <p class="text-3xl">📚</p>
        <p class="text-sm font-bold text-white">No verified answers yet</p>
        <p class="text-xs text-slate-400">Teacher-verified answers appear here automatically once questions are resolved.</p>
      </div>

      <!-- ACCORDION FAQ LIST -->
      <div v-else class="space-y-4">
        <div
          v-for="(faq, index) in filteredFaqs"
          :key="faq.id"
          class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-6 shadow-xl space-y-3 transition-all"
        >
          <!-- Accordion Header -->
          <div @click="toggleFaq(faq)" class="flex items-center justify-between cursor-pointer gap-3">
            <h3 class="text-base font-black text-white flex items-center gap-2">
              <span class="text-emerald-400 font-mono">{{ index + 1 }})</span>
              <span>{{ faq.question }}</span>
            </h3>
            <span class="text-slate-400 font-bold text-lg">{{ isOpen(faq) ? '▲' : '▼' }}</span>
          </div>

          <!-- Accordion Content -->
          <div v-if="isOpen(faq)" class="pt-2 border-t border-slate-700/60 space-y-3 text-xs">
            <p class="text-slate-200 leading-relaxed bg-slate-950 p-4 rounded-2xl border border-slate-800 font-mono whitespace-pre-line">
              <strong class="text-emerald-400 block pb-1">A:</strong> {{ faq.answer || 'No verified answer recorded yet.' }}
            </p>

            <p class="text-[11px] text-slate-400">
              <span v-if="faq.course">Course: <strong class="text-slate-200">{{ faq.course }}</strong></span>
              <span v-if="faq.chapter"> | {{ faq.chapter }}</span>
              <span v-if="faq.answered_by"> | Answered by <strong class="text-emerald-300">{{ faq.answered_by }}</strong></span>
            </p>

            <div class="flex items-center justify-between pt-1">
              <div class="flex items-center gap-2">
                <button
                  @click="markHelpful(faq)"
                  :disabled="voting[faq.id]"
                  :aria-pressed="!!faq.is_helpful"
                  :title="faq.is_helpful ? 'You marked this answer helpful. Click to undo.' : 'Mark this answer helpful'"
                  :class="[faq.is_helpful ? 'bg-emerald-600 text-white' : 'bg-emerald-600/20 text-emerald-300', voting[faq.id] ? 'opacity-60 cursor-wait' : '', 'px-3 py-1.5 rounded-xl font-bold border border-emerald-500/30 transition-colors']"
                >
                  {{ faq.is_helpful ? '✓' : '👍' }} Helpful ({{ faq.helpful_votes }})
                </button>
                <a
                  v-if="faq.code"
                  :href="`/student/discussions/ask?ref=${faq.code}`"
                  class="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-300 font-bold"
                >
                  🔎 Ask a related topic
                </a>
              </div>
              <span class="text-[10px] text-slate-400 font-mono">👁 {{ faq.views }} views</span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </StudentLayout>
</template>
