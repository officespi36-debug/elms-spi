<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface TicketItem {
  id: number
  code?: string | null
  subject: string
  category?: string | null
  priority?: string | null
  status?: string | null
  assigned_to?: string | null
  sla_time_left?: string | null
  is_overdue?: boolean
  message?: string | null
  evidence_url?: string | null
  timeline?: Array<{ time?: string; event?: string }>
  created_at?: string | null
  created_label?: string | null
}

const props = defineProps<{
  tickets?: TicketItem[]
  summary?: { total: number; open: number; resolved: number }
  filters?: { status?: string }
  counts?: Record<string, number>
}>()

const showCreateModal = ref(false)
const selectedTicket = ref<TicketItem | null>(null)
const createdSuccess = ref(false)
const submitting = ref(false)
const replyText = ref('')
const replyPosting = ref(false)
const errors = ref<Record<string, string>>({})

const ticketCategory = ref('Payment')
const ticketSubject = ref('')
const ticketDetails = ref('')
const ticketPriority = ref('medium')

const statusFilter = ref(props.filters?.status ?? 'all')

const ticketList = computed<TicketItem[]>(() => props.tickets ?? [])
const summary = computed(() => props.summary ?? { total: ticketList.value.length, open: 0, resolved: 0 })

const categories = ['Payment', 'Account', 'Bug', 'Course Access', 'General']

const applyFilters = () => {
  router.get(
    '/student/discussions/tickets',
    { status: statusFilter.value },
    { preserveState: true, preserveScroll: true, replace: true },
  )
}

const statusMeta = (status?: string | null) => {
  switch (status) {
    case 'resolved':
    case 'closed':
      return { icon: '✅', tone: 'text-emerald-400' }
    case 'waiting':
      return { icon: '🟡', tone: 'text-amber-300' }
    case 'open':
      return { icon: '🔵', tone: 'text-indigo-300' }
    default:
      return { icon: '⏳', tone: 'text-amber-400' }
  }
}

const isResolved = (ticket: TicketItem) => ticket.status === 'resolved' || ticket.status === 'closed'

const resetForm = () => {
  ticketSubject.value = ''
  ticketDetails.value = ''
  ticketPriority.value = 'medium'
  ticketCategory.value = 'Payment'
  errors.value = {}
}

const submitTicket = () => {
  if (submitting.value) return
  errors.value = {}

  if (!ticketSubject.value.trim()) {
    errors.value = { subject: 'Subject is required.' }
    return
  }
  if (!ticketDetails.value.trim()) {
    errors.value = { message: 'Please describe the issue.' }
    return
  }

  submitting.value = true
  router.post(
    '/student/discussions/tickets',
    {
      subject: ticketSubject.value.trim(),
      message: ticketDetails.value.trim(),
      category: ticketCategory.value,
      priority: ticketPriority.value,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        showCreateModal.value = false
        resetForm()
        createdSuccess.value = true
        setTimeout(() => { createdSuccess.value = false }, 4000)
      },
      onError: (errs) => { errors.value = errs as Record<string, string> },
      onFinish: () => { submitting.value = false },
    },
  )
}

const sendReply = () => {
  if (!selectedTicket.value || !replyText.value.trim() || replyPosting.value) return
  replyPosting.value = true

  router.post(
    `/student/discussions/tickets/${selectedTicket.value.id}/reply`,
    { message: replyText.value.trim() },
    {
      preserveScroll: true,
      onSuccess: () => {
        selectedTicket.value?.timeline?.push({ time: 'Just now', event: `💬 You: ${replyText.value.trim()}` })
        replyText.value = ''
      },
      onFinish: () => { replyPosting.value = false },
    },
  )
}
</script>

<template>
  <StudentLayout title="Support Tickets">
    <div class="space-y-6">

      <!-- Top Header Summary Bar -->
      <div class="bg-gradient-to-r from-rose-950 via-slate-900 to-indigo-950 border border-rose-900/60 rounded-3xl p-5 md:p-6 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <span class="px-3 py-1 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30 text-xs font-bold uppercase tracking-wider">
            🎫 TECHNICAL &amp; PAYMENT SUPPORT
          </span>
          <h1 class="text-xl md:text-2xl font-black text-white mt-1.5 flex items-center gap-2">
            <span>🎫 SUPPORT TICKETS</span>
          </h1>
          <p class="text-xs text-slate-300 mt-1">
            ដោះស្រាយបញ្ហាបច្ចេកទេស បង់ប្រាក់ Login ឬគណនីជាមួយ Admin និង Support Team
          </p>
        </div>

        <div class="flex items-center gap-3">
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Open</p>
            <p class="text-base font-black text-amber-300">{{ summary.open }}</p>
          </div>
          <div class="px-4 py-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 text-right">
            <p class="text-[10px] text-slate-400 font-bold uppercase">Resolved</p>
            <p class="text-base font-black text-emerald-400">{{ summary.resolved }}</p>
          </div>
          <button @click="showCreateModal = true" class="px-5 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs shadow-lg">
            ➕ Create New Ticket
          </button>
        </div>
      </div>

      <!-- Toast Alert -->
      <div v-if="createdSuccess" class="p-4 bg-emerald-500/10 border border-emerald-500/40 rounded-2xl text-xs text-emerald-300 font-bold">
        ✅ Support ticket submitted successfully. Ticket ID generated.
      </div>

      <!-- FILTER BAR -->
      <div class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-5 shadow-xl flex flex-wrap items-center justify-between gap-3 text-xs">
        <select v-model="statusFilter" @change="applyFilters" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
          <option value="all">Filter: All</option>
          <option value="new">New</option>
          <option value="open">Open</option>
          <option value="waiting">Waiting</option>
          <option value="resolved">Resolved</option>
          <option value="closed">Closed</option>
        </select>
        <span class="text-slate-400 font-mono font-bold">{{ ticketList.length }} Tickets Total</span>
      </div>

      <!-- Empty state -->
      <div v-if="ticketList.length === 0" class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-10 shadow-xl text-center space-y-3">
        <p class="text-3xl">🎫</p>
        <p class="text-sm font-bold text-white">No support tickets yet</p>
        <p class="text-xs text-slate-400">Create a ticket and the support team will reply here.</p>
        <button @click="showCreateModal = true" class="inline-block px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs shadow-md">
          ➕ Create New Ticket
        </button>
      </div>

      <!-- TICKET QUEUE LIST -->
      <div v-else class="space-y-4">
        <div
          v-for="t in ticketList"
          :key="t.id"
          class="bg-slate-800/90 border border-slate-700/80 rounded-3xl p-6 shadow-xl space-y-3"
        >
          <div class="flex items-center justify-between border-b border-slate-700/60 pb-3 gap-3">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="px-3 py-1 rounded-full bg-slate-900 font-mono font-bold text-xs text-indigo-300 border border-slate-700">
                {{ t.code || `TK-${t.id}` }}
              </span>
              <span class="font-bold text-white text-xs">{{ t.category }}</span>
              <span v-if="t.is_overdue" class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[10px] font-bold">Overdue</span>
            </div>
            <span :class="[statusMeta(t.status).tone, 'font-bold text-xs whitespace-nowrap']">
              {{ statusMeta(t.status).icon }} {{ t.status }}
            </span>
          </div>

          <div class="space-y-1 text-xs">
            <h3 class="text-sm font-black text-white">Subject: {{ t.subject }}</h3>
            <p class="text-slate-400">
              Opened: {{ t.created_label }} | Priority: <span class="text-rose-400 font-bold">{{ t.priority }}</span>
              <span v-if="t.assigned_to"> | Assigned: {{ t.assigned_to }}</span>
              <span v-if="t.sla_time_left"> | SLA: {{ t.sla_time_left }}</span>
            </p>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-700/60 text-xs">
            <span class="text-[11px] text-slate-400 font-mono">💬 {{ (t.timeline ?? []).length }} timeline events</span>
            <div class="flex items-center gap-2">
              <button @click="selectedTicket = t" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold shadow-md">
                👁 View
              </button>
              <button
                v-if="!isResolved(t)"
                @click="selectedTicket = t"
                class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-300 font-bold"
              >
                💬 Reply
              </button>
              <span v-else class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-emerald-400 font-bold">✅ Resolved</span>
            </div>
          </div>
        </div>
      </div>

      <!-- VIEW TICKET MODAL -->
      <div v-if="selectedTicket" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-indigo-500/40 rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
          <div class="border-b border-slate-800 pb-3 flex items-center justify-between gap-3">
            <h3 class="text-base font-black text-white">🎫 {{ selectedTicket.code || `TK-${selectedTicket.id}` }}</h3>
            <button @click="selectedTicket = null" class="text-slate-400 hover:text-white font-bold text-sm">✕</button>
          </div>

          <div class="p-4 bg-slate-950 rounded-2xl border border-slate-800 space-y-1 text-xs">
            <p class="text-white font-bold">{{ selectedTicket.subject }}</p>
            <p class="text-slate-400">
              {{ selectedTicket.category }} · Priority {{ selectedTicket.priority }} · {{ selectedTicket.status }}
            </p>
            <p class="text-slate-300 whitespace-pre-line pt-1">{{ selectedTicket.message }}</p>
          </div>

          <div class="space-y-2 max-h-56 overflow-y-auto custom-scrollbar pr-1">
            <p v-if="(selectedTicket.timeline ?? []).length === 0" class="text-xs text-slate-400 text-center py-4">No activity yet.</p>
            <div
              v-for="(event, idx) in selectedTicket.timeline ?? []"
              :key="idx"
              class="p-3 bg-slate-950 rounded-xl border border-slate-800 text-xs space-y-0.5"
            >
              <span class="text-[10px] text-slate-500 font-mono">{{ event.time }}</span>
              <p class="text-slate-200">{{ event.event }}</p>
            </div>
          </div>

          <div v-if="!isResolved(selectedTicket)" class="flex items-center gap-2">
            <input
              v-model="replyText"
              @keyup.enter="sendReply"
              type="text"
              placeholder="Add a reply..."
              class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white"
            />
            <button
              @click="sendReply"
              :disabled="replyPosting"
              class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold text-xs shadow-md"
            >
              {{ replyPosting ? 'Sending…' : 'Reply' }}
            </button>
          </div>

          <div class="flex justify-end pt-2 border-t border-slate-800">
            <button @click="selectedTicket = null" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold text-xs">
              Close
            </button>
          </div>
        </div>
      </div>

      <!-- CREATE TICKET MODAL -->
      <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-rose-500/40 rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
          <div class="border-b border-slate-800 pb-3 flex items-center justify-between">
            <h3 class="text-base font-black text-white">➕ CREATE SUPPORT TICKET</h3>
            <button @click="showCreateModal = false" class="text-slate-400 hover:text-white font-bold text-sm">✕</button>
          </div>

          <div class="space-y-3 text-xs">
            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Category:</label>
              <select v-model="ticketCategory" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Priority:</label>
              <select v-model="ticketPriority" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent 🔥</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Subject:</label>
              <input
                v-model="ticketSubject"
                type="text"
                placeholder="e.g. Payment pending over 2 hours"
                class="w-full bg-slate-950 border rounded-xl px-3 py-2 text-xs text-white font-bold"
                :class="errors.subject ? 'border-rose-500' : 'border-slate-700'"
              />
              <p v-if="errors.subject" class="text-rose-400 font-bold">{{ errors.subject }}</p>
            </div>

            <div class="space-y-1">
              <label class="font-bold text-white uppercase">Details:</label>
              <textarea
                v-model="ticketDetails"
                rows="3"
                placeholder="Describe the issue, transaction ID, or error message…"
                class="w-full bg-slate-950 border rounded-xl p-3 text-xs text-white custom-scrollbar"
                :class="errors.message ? 'border-rose-500' : 'border-slate-700'"
              ></textarea>
              <p v-if="errors.message" class="text-rose-400 font-bold">{{ errors.message }}</p>
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-800">
            <button @click="showCreateModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold text-xs">
              Cancel
            </button>
            <button
              @click="submitTicket"
              :disabled="submitting"
              class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-60 text-white font-bold text-xs shadow-md"
            >
              {{ submitting ? 'Submitting…' : '📤 Submit Ticket →' }}
            </button>
          </div>
        </div>
      </div>

    </div>
  </StudentLayout>
</template>
