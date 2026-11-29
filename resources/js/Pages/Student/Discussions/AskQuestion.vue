<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface CourseOption {
  id: number
  title: string
  title_kh?: string | null
  code?: string | null
}

const props = defineProps<{
  courses?: CourseOption[]
  counts?: Record<string, number>
}>()

const courseOptions = computed<CourseOption[]>(() => props.courses ?? [])

const questionTitle = ref('')
const questionDetail = ref('')
const selectedCourseId = ref<string>(courseOptions.value[0] ? String(courseOptions.value[0].id) : '')
const selectedChapter = ref('')
const targetItem = ref('video')
const language = ref('both')
const priority = ref('normal')

const notifyEmail = ref(true)
const notifyInApp = ref(true)
const notifyPush = ref(true)

const showSmartHelper = ref(false)
const submittedSuccess = ref(false)
const submitting = ref(false)
const errors = ref<Record<string, string>>({})

const totalAsked = computed(() => props.counts?.my_questions ?? 0)

const submitQuestion = () => {
  if (submitting.value) return
  errors.value = {}

  if (!questionTitle.value.trim()) {
    errors.value = { title: 'Question title is required.' }
    return
  }
  if (!questionDetail.value.trim()) {
    errors.value = { detail: 'Please describe your question.' }
    return
  }

  submitting.value = true
  router.post(
    '/student/discussions/questions',
    {
      title: questionTitle.value.trim(),
      detail: questionDetail.value.trim(),
      course_id: selectedCourseId.value ? Number(selectedCourseId.value) : null,
      chapter: selectedChapter.value.trim() || null,
      target_type: targetItem.value,
      language: language.value,
      priority: priority.value === 'urgent' ? 'high' : 'medium',
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        submittedSuccess.value = true
        questionTitle.value = ''
        questionDetail.value = ''
        showSmartHelper.value = false
        setTimeout(() => { submittedSuccess.value = false }, 4000)
      },
      onError: (errs) => { errors.value = errs as Record<string, string> },
      onFinish: () => { submitting.value = false },
    },
  )
}

const handleSend = () => {
  submitQuestion()
}
</script>

<template>
  <StudentLayout title="Ask a Question">
    <div class="space-y-6">

      <!-- Top Header Summary Bar -->
      <div class="bg-gradient-to-r from-blue-950 via-slate-900 to-indigo-950 border border-blue-900/60 rounded-3xl p-5 md:p-6 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <span class="px-3 py-1 rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30 text-xs font-bold uppercase tracking-wider">
            ❓ TARGETED LESSON Q&amp;A
          </span>
          <h1 class="text-xl md:text-2xl font-black text-white mt-1.5 flex items-center gap-2">
            <span>❓ ASK A QUESTION</span>
          </h1>
          <p class="text-xs text-slate-300 mt-1">
            សួរតាម Course/Chapter ដែលកំពុងរៀន ដើម្បីឱ្យគ្រូបង្រៀនឆ្លើយត្រូវចំណុច និងឆាប់រហ័ស
          </p>
        </div>

        <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
          <p class="text-[10px] text-slate-400 font-bold uppercase">Questions Asked</p>
          <p class="text-base font-black text-blue-400">{{ totalAsked }}</p>
        </div>
      </div>

      <!-- Success Toast -->
      <div v-if="submittedSuccess" class="p-4 bg-emerald-500/10 border border-emerald-500/40 rounded-2xl text-xs text-emerald-300 font-bold">
        ✅ Question submitted successfully. Your teacher has been notified.
      </div>

      <!-- FORM CARD -->
      <div class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-6 md:p-8 shadow-2xl space-y-6">

        <!-- Selection Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Course:</label>
            <select v-model="selectedCourseId" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
              <option v-if="courseOptions.length === 0" value="">No enrolled courses</option>
              <option v-for="c in courseOptions" :key="c.id" :value="String(c.id)">{{ c.title }}</option>
            </select>
          </div>
          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Chapter / Module:</label>
            <input
              v-model="selectedChapter"
              type="text"
              placeholder="e.g. Module 2 → Ch 2.3 Loops"
              class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white"
            />
          </div>
          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Target Item:</label>
            <select v-model="targetItem" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
              <option value="video">🎥 Video</option>
              <option value="pdf">📄 PDF</option>
              <option value="slide">📊 Slide</option>
              <option value="quiz">📝 Quiz</option>
            </select>
          </div>
        </div>

        <!-- Question Title & Detail -->
        <div class="space-y-4 text-xs">
          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Question Title:</label>
            <input
              v-model="questionTitle"
              type="text"
              placeholder="e.g. Why is my loop infinite?"
              class="w-full bg-slate-900 border rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-blue-500 font-bold"
              :class="errors.title ? 'border-rose-500' : 'border-slate-700'"
            />
            <p v-if="errors.title" class="text-rose-400 font-bold">{{ errors.title }}</p>
          </div>

          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Question Detail:</label>
            <textarea
              v-model="questionDetail"
              rows="4"
              placeholder="Type your question here…"
              class="w-full bg-slate-900 border rounded-xl p-4 text-xs text-white focus:outline-none focus:border-blue-500 custom-scrollbar"
              :class="errors.detail ? 'border-rose-500' : 'border-slate-700'"
            ></textarea>
            <p v-if="errors.detail" class="text-rose-400 font-bold">{{ errors.detail }}</p>
          </div>
        </div>

        <!-- Meta Controls Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-2 border-t border-slate-700/60">
          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Language:</label>
            <select v-model="language" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
              <option value="both">Both (Khmer &amp; English)</option>
              <option value="km">Khmer</option>
              <option value="en">English</option>
            </select>
          </div>

          <div class="space-y-1">
            <label class="font-bold text-white uppercase">Priority:</label>
            <select v-model="priority" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
              <option value="normal">Normal</option>
              <option value="urgent">Urgent 🔥</option>
            </select>
          </div>
        </div>

        <!-- Notifications Row -->
        <div class="space-y-2 text-xs">
          <label class="font-bold text-white uppercase">Notify Me:</label>
          <div class="flex items-center gap-4 text-slate-300 font-bold">
            <label class="flex items-center gap-1.5 cursor-pointer">
              <input type="checkbox" v-model="notifyEmail" class="rounded bg-slate-900 border-slate-700 text-blue-500" />
              <span>Email</span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
              <input type="checkbox" v-model="notifyInApp" class="rounded bg-slate-900 border-slate-700 text-blue-500" />
              <span>In-App</span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
              <input type="checkbox" v-model="notifyPush" class="rounded bg-slate-900 border-slate-700 text-blue-500" />
              <span>Push</span>
            </label>
          </div>
        </div>

        <!-- Form Actions -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-700/60">
          <button
            type="button"
            @click="router.visit('/student/discussions/my-questions')"
            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700"
          >
            View My Questions
          </button>
          <button
            @click="handleSend"
            :disabled="submitting"
            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-black text-xs shadow-md"
          >
            {{ submitting ? 'Sending…' : '📤 Send Question →' }}
          </button>
        </div>

      </div>

      <!-- SMART HELPER MODAL -->
      <div v-if="showSmartHelper" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-blue-500/40 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
          <div class="border-b border-slate-800 pb-3 flex items-center justify-between">
            <h3 class="text-sm font-black text-white">🤖 Smart Helper Suggestion</h3>
            <button @click="showSmartHelper = false" class="text-slate-400 hover:text-white font-bold text-sm">✕</button>
          </div>

          <p class="text-xs text-slate-300">
            យើងបានស្វែងរកសំណួរ FAQ ដែលស្រដៀងគ្នា មុននឹងផ្ញើទៅកាន់គ្រូ៖
          </p>

          <div class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs space-y-2">
            <span class="text-amber-400 font-bold">🟡 Similar FAQ Answer:</span>
            <p class="text-slate-200">No similar FAQ found. Your question will go directly to your teacher.</p>
          </div>

          <div class="flex items-center justify-end gap-3 pt-2">
            <button @click="showSmartHelper = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold text-xs">
              This Solved It! (Cancel)
            </button>
            <button @click="submitQuestion" class="px-5 py-2 rounded-xl bg-indigo-600 text-white font-bold text-xs shadow-md">
              Send Question Anyway →
            </button>
          </div>
        </div>
      </div>

    </div>
  </StudentLayout>
</template>
