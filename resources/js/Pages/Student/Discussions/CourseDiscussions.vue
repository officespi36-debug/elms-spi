<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import MessengerPillInput from '@/Components/Common/MessengerPillInput.vue'
import { recordThreadView, toggleThreadLike } from '@/Services/discussionApi'

interface ThreadMessage {
  id: number
  sender: string
  role?: string | null
  text: string
  time: string
  is_teacher: boolean
  is_best: boolean
  likes: number
}

interface ThreadItem {
  id: number
  title: string
  course?: string | null
  course_id?: number | null
  module?: string | null
  author: string
  author_role?: string | null
  replies_count: number
  likes_count: number
  liked?: boolean
  views_count: number
  is_solved: boolean
  is_locked: boolean
  is_pinned: boolean
  is_hot: boolean
  tags: string[]
  last_active: string
  messages: ThreadMessage[]
}

interface CourseOption {
  id: number
  title: string
}

const props = defineProps<{
  threads?: ThreadItem[]
  summary?: { total: number; solved: number; replies: number }
  filters?: { course?: string; sort?: string; search?: string }
  courses?: CourseOption[]
  currentUser?: { id: number; name: string; role: string }
  counts?: Record<string, number>
}>()

const activeThreadModal = ref<ThreadItem | null>(null)
const replyText = ref('')
const posting = ref(false)
const searchQuery = ref(props.filters?.search ?? '')
const courseFilter = ref(props.filters?.course ?? 'all')
const sortFilter = ref(props.filters?.sort ?? 'recent')

const showNewTopic = ref(false)
const newTopicTitle = ref('')
const newTopicBody = ref('')
const newTopicCourse = ref<string>(props.courses?.[0] ? String(props.courses[0].id) : '')

const threads = computed<ThreadItem[]>(() => props.threads ?? [])
const summary = computed(() => props.summary ?? { total: 0, solved: 0, replies: 0 })

const applyFilters = () => {
  router.get(
    '/student/discussions/course-discussions',
    {
      course: courseFilter.value,
      sort: sortFilter.value,
      search: searchQuery.value || undefined,
    },
    { preserveState: true, preserveScroll: true, replace: true },
  )
}

const liking = ref<Record<number, boolean>>({})
const likeError = ref('')
// Threads already reported as viewed while this page is open.
const viewed = new Set<number>()

const patchThread = (id: number, patch: Partial<ThreadItem>) => {
  router.replaceProp('threads', (old: unknown) =>
    ((old as ThreadItem[] | undefined) ?? []).map((t) => (t.id === id ? { ...t, ...patch } : t)),
  )
}

const openThread = (topic: ThreadItem) => {
  activeThreadModal.value = topic
  replyText.value = ''

  // Opening a thread counts as one view per student (stored in the database).
  if (!viewed.has(topic.id)) {
    viewed.add(topic.id)
    recordThreadView(topic.id)
      .then((res) => {
        if (res.views !== topic.views_count) patchThread(topic.id, { views_count: res.views })
      })
      .catch(() => viewed.delete(topic.id))
  }
}

const sendReply = () => {
  if (!replyText.value.trim() || !activeThreadModal.value || posting.value) return
  posting.value = true

  router.post(
    `/student/discussions/threads/${activeThreadModal.value.id}/comments`,
    { content: replyText.value.trim() },
    {
      preserveScroll: true,
      onSuccess: () => {
        activeThreadModal.value?.messages.push({
          id: Date.now(),
          sender: `👤 ${props.currentUser?.name ?? 'You'}`,
          role: props.currentUser?.role,
          text: replyText.value.trim(),
          time: 'Just now',
          is_teacher: false,
          is_best: false,
          likes: 0,
        })
        if (activeThreadModal.value) activeThreadModal.value.replies_count++
        replyText.value = ''
      },
      onFinish: () => { posting.value = false },
    },
  )
}

// One like per student, stored in the database; clicking again removes it.
const likeThread = async (topic: ThreadItem) => {
  if (liking.value[topic.id]) return
  liking.value[topic.id] = true
  likeError.value = ''
  try {
    const res = await toggleThreadLike(topic.id)
    patchThread(topic.id, { liked: res.liked, likes_count: res.likes_count })
  } catch {
    likeError.value = 'Could not save your like. Please try again.'
    setTimeout(() => { likeError.value = '' }, 4000)
  } finally {
    liking.value[topic.id] = false
  }
}

const createTopic = () => {
  if (!newTopicTitle.value.trim() || !newTopicBody.value.trim()) return

  router.post(
    '/student/discussions/threads',
    {
      title: newTopicTitle.value.trim(),
      content: newTopicBody.value.trim(),
      course_id: newTopicCourse.value ? Number(newTopicCourse.value) : null,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        showNewTopic.value = false
        newTopicTitle.value = ''
        newTopicBody.value = ''
      },
    },
  )
}
</script>

<template>
  <StudentLayout title="Course Community Discussions">
    <div class="space-y-6">

      <!-- Top Header Summary Bar -->
      <div class="bg-gradient-to-r from-purple-950 via-slate-900 to-indigo-950 border border-purple-900/60 rounded-3xl p-5 md:p-6 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <span class="px-3 py-1 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/30 text-xs font-bold uppercase tracking-wider">
            🗣️ PUBLIC COMMUNITY FORUM
          </span>
          <h1 class="text-xl md:text-2xl font-black text-white mt-1.5 flex items-center gap-2">
            <span>🗣️ COURSE DISCUSSIONS</span>
          </h1>
          <p class="text-xs text-slate-300 mt-1">
            ទំព័រពិភាក្សាជាសាធារណៈរវាងនិស្សិត និងគ្រូបង្រៀន ចែករំលែកបទពិសោធន៍រៀនសូត្រ
          </p>
        </div>

        <div class="flex items-center gap-3">
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Topics</p>
            <p class="text-base font-black text-purple-400">{{ summary.total }}</p>
          </div>
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Replies</p>
            <p class="text-base font-black text-emerald-400">{{ summary.replies }}</p>
          </div>
          <button @click="showNewTopic = true" class="px-4 py-2.5 rounded-2xl bg-purple-600 hover:bg-purple-500 text-white font-bold text-xs shadow-md">
            ➕ Start New Topic
          </button>
        </div>
      </div>

      <!-- TOPIC FEED FILTERS -->
      <div class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-5 shadow-xl flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2">
          <select v-model="sortFilter" @change="applyFilters" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            <option value="recent">Recent Activity</option>
            <option value="active">Most Active</option>
            <option value="solved">Solved</option>
          </select>
          <select v-model="courseFilter" @change="applyFilters" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            <option value="all">All Courses</option>
            <option v-for="c in (courses ?? [])" :key="c.id" :value="String(c.id)">{{ c.title }}</option>
          </select>
        </div>
        <input
          v-model="searchQuery"
          @keyup.enter="applyFilters"
          type="text"
          placeholder="Search discussion topic..."
          class="bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500"
        />
      </div>

      <p v-if="likeError" role="alert" class="px-4 py-2.5 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-rose-300 text-xs font-bold">
        {{ likeError }}
      </p>

      <!-- Empty state -->
      <div v-if="threads.length === 0" class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-10 shadow-xl text-center space-y-3">
        <p class="text-3xl">🗣️</p>
        <p class="text-sm font-bold text-white">No discussions yet</p>
        <p class="text-xs text-slate-400">Start the first topic for your course community.</p>
        <button @click="showNewTopic = true" class="inline-block px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold text-xs shadow-md">
          ➕ Start New Topic
        </button>
      </div>

      <!-- PUBLIC TOPIC FEED -->
      <div v-else class="space-y-4">
        <div
          v-for="topic in threads"
          :key="topic.id"
          class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-6 shadow-xl space-y-4 hover:border-purple-500/50 transition-all"
        >
          <div class="flex items-center justify-between border-b border-slate-700/60 pb-3 gap-3">
            <h3 class="text-base font-black text-white flex items-center gap-2">
              <span v-if="topic.is_pinned">📌</span>
              <span v-if="topic.is_hot">🔥</span>
              <span>🧵 Topic: "{{ topic.title }}"</span>
            </h3>
            <span class="text-xs text-slate-400 font-mono whitespace-nowrap">Last active: {{ topic.last_active }}</span>
          </div>

          <p class="text-xs text-slate-300">
            Started by: <strong class="text-indigo-300">{{ topic.author }}</strong>
            <span v-if="topic.course"> | Course: <span class="text-slate-200">{{ topic.course }}</span></span>
            | <span class="text-purple-400 font-bold font-mono">{{ topic.replies_count }} replies</span>
            <span v-if="topic.is_solved" class="ml-2 px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold">✓ Solved</span>
            <span v-if="topic.is_locked" class="ml-2 px-2 py-0.5 rounded-full bg-slate-700 text-slate-300 font-bold">🔒 Locked</span>
          </p>

          <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-700/60 text-xs">
            <span class="text-[11px] text-slate-400 font-mono">👍 {{ topic.likes_count }} · 👁 {{ topic.views_count }}</span>
            <div class="flex items-center gap-2">
              <button @click="openThread(topic)" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold shadow-md">
                👁 Open Thread
              </button>
              <button
                @click="likeThread(topic)"
                :disabled="liking[topic.id]"
                :aria-pressed="!!topic.liked"
                :title="topic.liked ? 'You liked this topic. Click to undo.' : 'Like this topic'"
                :class="[topic.liked ? 'bg-indigo-600 border-indigo-500 text-white' : 'bg-slate-900 border-slate-700 text-indigo-300', liking[topic.id] ? 'opacity-60 cursor-wait' : '', 'px-3 py-2 rounded-xl border font-bold transition-colors']"
              >
                {{ topic.liked ? '✓ Liked' : '👍 Like' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- INSIDE THREAD UI MODAL -->
      <div v-if="activeThreadModal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-purple-500/40 rounded-3xl max-w-xl w-full p-6 space-y-4 shadow-2xl">
          <div class="border-b border-slate-800 pb-3 flex items-center justify-between">
            <h3 class="text-sm font-black text-white">🧵 Thread: {{ activeThreadModal.title }}</h3>
            <button @click="activeThreadModal = null" class="text-slate-400 hover:text-white font-bold text-sm">✕</button>
          </div>

          <!-- Messages Stream -->
          <div class="space-y-3 max-h-72 overflow-y-auto custom-scrollbar pr-1">
            <div v-if="activeThreadModal.messages.length === 0" class="text-xs text-slate-400 text-center py-6">
              No replies yet. Be the first to reply.
            </div>
            <div
              v-for="(msg, idx) in activeThreadModal.messages"
              :key="idx"
              :class="[msg.is_teacher ? 'bg-emerald-950/60 border-emerald-500/40' : 'bg-slate-950 border-slate-800', 'p-4 rounded-2xl border text-xs space-y-1']"
            >
              <div class="flex items-center justify-between font-bold">
                <span :class="[msg.is_teacher ? 'text-emerald-400' : 'text-indigo-300']">{{ msg.sender }}</span>
                <span class="text-[10px] text-slate-500 font-mono">{{ msg.time }}</span>
              </div>
              <p class="text-slate-200 whitespace-pre-line">{{ msg.text }}</p>
            </div>
          </div>

          <!-- Reply Input Box -->
          <div class="pt-2 border-t border-slate-800">
            <MessengerPillInput
              v-model="replyText"
              placeholder="Aa  សរសេរចម្លើយរបស់អ្នក..."
              :disabled="activeThreadModal.is_locked"
              :loading="posting"
              send-label="ឆ្លើយតប"
              @submit="sendReply"
            />
          </div>
          <p v-if="activeThreadModal.is_locked" class="text-[11px] text-amber-400">🔒 This thread is locked. New replies are disabled.</p>
        </div>
      </div>

      <!-- NEW TOPIC MODAL -->
      <div v-if="showNewTopic" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-purple-500/40 rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
          <div class="border-b border-slate-800 pb-3 flex items-center justify-between">
            <h3 class="text-sm font-black text-white">➕ Start New Topic</h3>
            <button @click="showNewTopic = false" class="text-slate-400 hover:text-white font-bold text-sm">✕</button>
          </div>

          <div class="space-y-3 text-xs">
            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Course:</label>
              <select v-model="newTopicCourse" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                <option v-if="(courses ?? []).length === 0" value="">General</option>
                <option v-for="c in (courses ?? [])" :key="c.id" :value="String(c.id)">{{ c.title }}</option>
              </select>
            </div>
            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Topic Title:</label>
              <input v-model="newTopicTitle" type="text" placeholder="e.g. Pointer vs Array confusion" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white" />
            </div>
            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Message:</label>
              <textarea v-model="newTopicBody" rows="4" placeholder="Describe your topic..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white resize-none"></textarea>
            </div>
          </div>

          <div class="flex justify-end gap-3 pt-2 border-t border-slate-800">
            <button @click="showNewTopic = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold text-xs">Cancel</button>
            <button @click="createTopic" class="px-5 py-2 rounded-xl bg-purple-600 text-white font-bold text-xs shadow-md">Create Topic</button>
          </div>
        </div>
      </div>

    </div>
  </StudentLayout>
</template>
