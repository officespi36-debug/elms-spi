<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { formatMoment, toInputParts } from '@/composables/cambodiaTime'

type Audience = 'all_students' | 'students_by_major' | 'specific_course'
type Status = 'Published' | 'Scheduled' | 'Draft'
interface AnnouncementItem {
  id: number
  title_kh: string
  title_en: string
  message_kh: string
  message_en: string
  audience_type: string | null
  major_id: number | null
  course_id: number | null
  major: string
  course: string
  published_at: string | null
  status: Status
  priority: string
  is_pinned: boolean
  sent_count: number
}

const props = defineProps<{
  announcements: AnnouncementItem[]
  majors: Array<{ id: number; name: string; code: string | null; students_count: number }>
  courses: Array<{ id: number; title: string; code: string | null; students_count: number }>
  studentsTotal: number
}>()

const audienceLabels: Record<string, string> = {
  all_students: 'All Students',
  students_by_major: 'Students by Major',
  specific_course: 'Specific Course',
}
const audienceLabel = (item: AnnouncementItem) => audienceLabels[item.audience_type ?? ''] ?? 'All Students'
const dateOf = (item: AnnouncementItem) => (item.status === 'Draft' || !item.published_at ? '-' : formatMoment(item.published_at, false))

// Filters
const searchQuery = ref('')
const selectedStatus = ref('all')
const selectedAudience = ref('all')
const selectedMajor = ref<number | 'all'>('all')
const filteredList = computed(() => {
  const q = searchQuery.value.toLowerCase().trim()
  return props.announcements.filter(item =>
    (!q || [item.title_kh, item.title_en, item.major, item.course].some(text => (text || '').toLowerCase().includes(q)))
    && (selectedStatus.value === 'all' || item.status === selectedStatus.value)
    && (selectedAudience.value === 'all' || item.audience_type === selectedAudience.value)
    && (selectedMajor.value === 'all' || item.major_id === selectedMajor.value))
})

// Create / edit
const showCreateModal = ref(false)
const showViewModal = ref(false)
const selectedItem = ref<AnnouncementItem | null>(null)
const editingId = ref<number | null>(null)
const isEditing = computed(() => editingId.value !== null)
const form = useForm({
  title_kh: '',
  title_en: '',
  message_kh: '',
  message_en: '',
  audience_type: 'all_students' as Audience,
  major_id: null as number | null,
  course_id: null as number | null,
  publish_at: '',
  status: 'Published' as Status,
  priority: 'medium',
  is_pinned: false,
})

// Real students, counted by the server.
const recipients = computed(() => {
  if (form.audience_type === 'students_by_major') return props.majors.find(m => m.id === form.major_id)?.students_count ?? 0
  if (form.audience_type === 'specific_course') return props.courses.find(c => c.id === form.course_id)?.students_count ?? 0
  return props.studentsTotal
})

function openModal(item?: AnnouncementItem) {
  editingId.value = item?.id ?? null
  form.clearErrors()
  const at = item?.status === 'Scheduled' && item.published_at ? toInputParts(item.published_at) : null
  Object.assign(form, {
    title_kh: item?.title_kh ?? '',
    title_en: item?.title_en ?? '',
    message_kh: item?.message_kh ?? '',
    message_en: item?.message_en ?? '',
    audience_type: item && item.audience_type && item.audience_type in audienceLabels ? item.audience_type : 'all_students',
    major_id: item?.major_id ?? props.majors[0]?.id ?? null,
    course_id: item?.course_id ?? props.courses[0]?.id ?? null,
    publish_at: at ? `${at.date}T${at.time}` : '',
    status: item?.status ?? 'Published',
    priority: item && ['low', 'medium', 'high', 'urgent'].includes(item.priority) ? item.priority : 'medium',
    is_pinned: !!item?.is_pinned,
  })
  showCreateModal.value = true
}

function openViewModal(item: AnnouncementItem) {
  selectedItem.value = item
  showViewModal.value = true
}

function saveAnnouncement() {
  const options = {
    preserveScroll: true,
    onSuccess: () => { showCreateModal.value = false },
  }
  if (editingId.value !== null) form.put(`/admin/notifications/announcement/${editingId.value}`, options)
  else form.post('/admin/notifications/announcement', options)
}

function deleteAnnouncement(item: AnnouncementItem) {
  if (!window.confirm(`លុប «${item.title_kh}»? និស្សិតនឹងមិនឃើញវាទៀតទេ។`)) return
  router.delete(`/admin/notifications/announcement/${item.id}`, { preserveScroll: true })
}
</script>

<template>
  <AdminLayout title="Communication — Announcements">
    <div class="space-y-6 pb-12">
      <!-- ── MODULE HEADER CARD ── -->
      <div class="relative overflow-hidden bg-slate-800/90 border border-slate-700/70 rounded-2xl p-6 shadow-xl backdrop-blur-xl space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-700/50 pb-4">
          <div>
            <div class="flex items-center gap-3">
              <div class="p-3 rounded-2xl bg-amber-500/20 border border-amber-400/30 text-amber-400 shadow-lg shadow-amber-500/10">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                </svg>
              </div>
              <div>
                <h1 class="text-2xl font-black bg-clip-text text-transparent bg-gradient-to-r from-amber-400 via-orange-300 to-amber-200">
                  📢 Communication → Announcements
                </h1>
                <p class="text-xs text-slate-400 mt-1">
                  ផ្សព្វផ្សាយព័ត៌មានផ្លូវការទៅកាន់និស្សិតទាំងអស់ តាមជំនាញ ឬតាមវគ្គសិក្សា
                </p>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-2.5">
            <button
              @click="openModal()"
              class="px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-400 hover:to-orange-500 text-slate-950 font-bold text-xs rounded-xl shadow-lg shadow-amber-500/20 transition flex items-center gap-2"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
              <span>+ Create Announcement</span>
            </button>
          </div>
        </div>

        <!-- ── SUB-NAVIGATION TABS ── -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-1 text-xs">
          <Link
            href="/admin/notifications/announcements"
            class="px-4 py-2 rounded-xl bg-amber-600 text-white font-bold shadow-md shadow-amber-600/30 flex items-center gap-2 shrink-0"
          >
            <span>📢 Announcements</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-white/20 text-white">{{ announcements.length }}</span>
          </Link>
          <Link
            href="/admin/notifications"
            class="px-4 py-2 rounded-xl bg-slate-900/80 text-slate-400 hover:text-slate-200 hover:bg-slate-800/80 border border-slate-700/50 flex items-center gap-2 shrink-0 transition-all"
          >
            <span>🔔 Notifications Hub</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-slate-800 text-slate-400">8 Types</span>
          </Link>
        </div>
      </div>

      <!-- ── STATS CARDS ── -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="bg-slate-800/80 border border-slate-700/60 p-4 rounded-xl space-y-1">
          <span class="text-slate-400 block font-medium">📢 Total Announcements</span>
          <p class="text-2xl font-black text-white">{{ announcements.length }}</p>
          <span class="text-[10px] text-emerald-400">Saved in the database</span>
        </div>
        <div class="bg-slate-800/80 border border-slate-700/60 p-4 rounded-xl space-y-1">
          <span class="text-slate-400 block font-medium">✅ Published Live</span>
          <p class="text-2xl font-black text-emerald-400">{{ announcements.filter(a => a.status === 'Published').length }}</p>
          <span class="text-[10px] text-slate-400">Active broadcasts</span>
        </div>
        <div class="bg-slate-800/80 border border-slate-700/60 p-4 rounded-xl space-y-1">
          <span class="text-slate-400 block font-medium">⏰ Scheduled Queue</span>
          <p class="text-2xl font-black text-amber-400">{{ announcements.filter(a => a.status === 'Scheduled').length }}</p>
          <span class="text-[10px] text-amber-300/80">Pending future date</span>
        </div>
        <div class="bg-slate-800/80 border border-slate-700/60 p-4 rounded-xl space-y-1">
          <span class="text-slate-400 block font-medium">📝 Drafts</span>
          <p class="text-2xl font-black text-slate-400">{{ announcements.filter(a => a.status === 'Draft').length }}</p>
          <span class="text-[10px] text-slate-500">Unpublished</span>
        </div>
      </div>

      <!-- ── FILTERS BAR ── -->
      <div class="bg-slate-800/80 border border-slate-700/60 p-4 rounded-2xl flex flex-col md:flex-row gap-3 items-center justify-between text-xs">
        <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
          <!-- Status Filter -->
          <select v-model="selectedStatus" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-slate-200">
            <option value="all">Status: All Statuses</option>
            <option value="Published">Published Live</option>
            <option value="Scheduled">Scheduled</option>
            <option value="Draft">Draft</option>
          </select>

          <!-- Major Filter -->
          <select v-model="selectedMajor" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-slate-200">
            <option value="all">Major: All Majors</option>
            <option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name }}{{ m.code ? ` (${m.code})` : '' }}</option>
          </select>

          <!-- Audience Filter -->
          <select v-model="selectedAudience" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-slate-200">
            <option value="all">Audience: All Audiences</option>
            <option value="all_students">All Students</option>
            <option value="students_by_major">Students by Major</option>
            <option value="specific_course">Specific Course</option>
          </select>
        </div>

        <div class="w-full md:w-72">
          <div class="relative">
            <input
              v-model="searchQuery"
              type="text"
              placeholder="🔍 Search title, major, course..."
              class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-3 pr-8 py-2 text-slate-200 focus:outline-none focus:border-amber-500"
            />
            <button v-if="searchQuery" @click="searchQuery = ''" class="absolute right-2.5 top-2 text-slate-500 hover:text-slate-300">✕</button>
          </div>
        </div>
      </div>

      <!-- ── ANNOUNCEMENTS TABLE (Official Schema: Title | Audience | Major | Course | Published Date | Status | Actions) ── -->
      <div class="bg-slate-800/80 border border-slate-700/60 rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-900/90 border-b border-slate-700 text-slate-400 uppercase font-semibold tracking-wider">
                <th class="p-3.5 pl-4">Title (ចំណងជើង)</th>
                <th class="p-3.5">Audience (អ្នកទទួល)</th>
                <th class="p-3.5">Major (ជំនាញ)</th>
                <th class="p-3.5">Course (Course)</th>
                <th class="p-3.5">Published Date (ថ្ងៃផ្សព្វផ្សាយ)</th>
                <th class="p-3.5">Status</th>
                <th class="p-3.5 pr-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-700/60 text-slate-300">
              <tr v-for="item in filteredList" :key="item.id" class="hover:bg-slate-700/30 transition">
                <!-- Title -->
                <td class="p-3.5 pl-4 max-w-xs">
                  <div class="flex items-center gap-2 font-bold text-white">
                    <span v-if="item.is_pinned" class="text-amber-400 shrink-0" title="Pinned to Top">📌</span>
                    <span class="truncate">{{ item.title_kh }}</span>
                  </div>
                  <div class="text-[11px] text-slate-400 truncate mt-0.5 font-sans">{{ item.title_en }}</div>
                </td>

                <!-- Audience -->
                <td class="p-3.5">
                  <span class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-900 text-slate-200 border border-slate-700/80 inline-flex items-center gap-1.5">
                    <span v-if="item.audience_type === 'all_students'">👨‍🎓</span>
                    <span v-else-if="item.audience_type === 'students_by_major'">🎓</span>
                    <span v-else>👥</span>
                    <span>{{ audienceLabel(item) }}</span>
                  </span>
                </td>

                <!-- Major -->
                <td class="p-3.5 font-medium">
                  {{ item.major || 'All Majors' }}
                </td>

                <!-- Course -->
                <td class="p-3.5 text-slate-300 font-mono text-[11px] max-w-[150px] truncate" :title="item.course">
                  {{ item.course || 'All Courses' }}
                </td>

                <!-- Published Date -->
                <td class="p-3.5 text-slate-400 font-mono text-[11px]">
                  {{ dateOf(item) }}
                </td>

                <!-- Status -->
                <td class="p-3.5">
                  <span
                    :class="[
                      item.status === 'Published' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' :
                      item.status === 'Scheduled' ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' :
                      'bg-slate-700/40 text-slate-400 border-slate-600'
                    ]"
                    class="px-2.5 py-1 text-[11px] font-bold rounded-lg border inline-flex items-center gap-1.5"
                  >
                    <span v-if="item.status === 'Published'" class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span v-else-if="item.status === 'Scheduled'" class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>{{ item.status }}</span>
                  </span>
                </td>

                <!-- Actions -->
                <td class="p-3.5 pr-4 text-right space-x-1.5 whitespace-nowrap">
                  <button
                    @click="openViewModal(item)"
                    class="px-2.5 py-1 bg-slate-700 hover:bg-slate-600 text-slate-200 rounded-lg transition"
                    title="View Announcement"
                  >
                    👁 View
                  </button>
                  <button
                    @click="openModal(item)"
                    class="px-2.5 py-1 bg-indigo-600/30 hover:bg-indigo-600/50 text-indigo-300 border border-indigo-500/40 rounded-lg transition"
                    title="Edit Announcement"
                  >
                    ✏️ Edit
                  </button>
                  <button
                    @click="deleteAnnouncement(item)"
                    class="px-2 py-1 hover:bg-red-500/20 text-red-400 rounded-lg transition"
                    title="Delete"
                  >
                    🗑️
                  </button>
                </td>
              </tr>

              <tr v-if="filteredList.length === 0">
                <td colspan="7" class="p-8 text-center text-slate-500">
                  {{ announcements.length ? 'មិនមានសេចក្តីប្រកាសដែលត្រូវនឹងការស្វែងរកទេ។ (No announcements match your search.)' : 'មិនទាន់មានសេចក្តីប្រកាសទេ។ ចុច «Create Announcement» ដើម្បីបង្កើត។ (No announcements yet.)' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── 2. CREATE / EDIT ANNOUNCEMENT MODAL ── -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 overflow-y-auto">
      <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-3xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden my-auto text-xs text-slate-200">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-slate-800 flex justify-between items-center bg-slate-950">
          <div class="flex items-center gap-2.5">
            <span class="p-2 rounded-xl bg-amber-500/20 text-amber-400 font-bold">📢</span>
            <div>
              <h3 class="text-sm font-bold text-white">
                {{ isEditing ? 'Edit Announcement' : 'Create Official Announcement' }}
              </h3>
              <p class="text-[11px] text-slate-400">ផ្សព្វផ្សាយទៅកាន់និស្សិត តាមជំនាញ និងវគ្គសិក្សា</p>
            </div>
          </div>
          <button @click="showCreateModal = false" class="text-slate-400 hover:text-white text-base">✕</button>
        </div>

        <!-- Form Body -->
        <div class="p-6 space-y-4 overflow-y-auto custom-scrollbar">
          <ul v-if="form.hasErrors" role="alert" class="rounded-xl border border-red-500/40 bg-red-500/10 p-3 text-red-300 space-y-1">
            <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
          </ul>
          <!-- Title (Khmer & English) -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label class="font-bold text-slate-300 block mb-1">Title (ភាសាខ្មែរ) *</label>
              <input
                v-model="form.title_kh"
                type="text"
                placeholder="ឧ. ការចុះឈ្មោះមុខវិជ្ជាឆមាសទី១..."
                class="w-full bg-slate-950 border border-slate-700 rounded-xl p-2.5 text-white focus:outline-none focus:border-amber-500"
              />
            </div>
            <div>
              <label class="font-bold text-slate-300 block mb-1">Title (English)</label>
              <input
                v-model="form.title_en"
                type="text"
                placeholder="e.g. Semester 1 Course Registration..."
                class="w-full bg-slate-950 border border-slate-700 rounded-xl p-2.5 text-white focus:outline-none focus:border-amber-500"
              />
            </div>
          </div>

          <!-- Message Body -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label for="ann-message_kh" class="font-bold text-slate-300 block mb-1">Message (ភាសាខ្មែរ) *</label>
              <textarea
                id="ann-message_kh"
                v-model="form.message_kh"
                rows="4"
                placeholder="សូមជម្រាបជូននិស្សិតទាំងអស់..."
                class="w-full bg-slate-950 border border-slate-700 rounded-xl p-3 text-slate-200 focus:outline-none focus:border-amber-500"
              ></textarea>
            </div>
            <div>
              <label for="ann-message_en" class="font-bold text-slate-300 block mb-1">Message (English)</label>
              <textarea
                id="ann-message_en"
                v-model="form.message_en"
                rows="4"
                placeholder="Dear students..."
                class="w-full bg-slate-950 border border-slate-700 rounded-xl p-3 text-slate-200 focus:outline-none focus:border-amber-500"
              ></textarea>
            </div>
          </div>

          <!-- Audience Selection -->
          <div class="bg-slate-950/80 border border-slate-800 p-4 rounded-xl space-y-3">
            <label class="font-bold text-amber-400 uppercase tracking-wider block">🎯 Target Audience (អ្នកទទួល)</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
              <label class="flex items-center gap-2 p-2 bg-slate-900 border border-slate-800 rounded-lg cursor-pointer hover:border-slate-700">
                <input type="radio" v-model="form.audience_type" value="all_students" /> All Students
              </label>
              <label class="flex items-center gap-2 p-2 bg-slate-900 border border-slate-800 rounded-lg cursor-pointer hover:border-slate-700">
                <input type="radio" v-model="form.audience_type" value="students_by_major" /> Students by Major
              </label>
              <label class="flex items-center gap-2 p-2 bg-slate-900 border border-slate-800 rounded-lg cursor-pointer hover:border-slate-700">
                <input type="radio" v-model="form.audience_type" value="specific_course" /> Specific Course
              </label>
            </div>

            <div v-if="form.audience_type === 'students_by_major'" class="pt-2">
              <label for="ann-major" class="text-slate-400 block mb-1">Major (ជំនាញ)</label>
              <select id="ann-major" v-model="form.major_id" class="w-full bg-slate-900 border border-slate-700 rounded-lg p-2 text-white">
                <option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name }}{{ m.code ? ` (${m.code})` : '' }} – {{ m.students_count }} students</option>
              </select>
            </div>
            <div v-else-if="form.audience_type === 'specific_course'" class="pt-2">
              <label for="ann-course" class="text-slate-400 block mb-1">Course (វគ្គសិក្សា)</label>
              <select id="ann-course" v-model="form.course_id" class="w-full bg-slate-900 border border-slate-700 rounded-lg p-2 text-white">
                <option v-for="c in courses" :key="c.id" :value="c.id">{{ c.title }}{{ c.code ? ` (${c.code})` : '' }} – {{ c.students_count }} students</option>
              </select>
            </div>

            <div class="text-right text-[11px] font-bold text-emerald-400">
              និស្សិតដែលនឹងឃើញ៖ {{ recipients }}
            </div>
          </div>

          <!-- Status, time and priority -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label for="ann-status" class="font-bold text-slate-300 block mb-1">Status *</label>
              <select id="ann-status" v-model="form.status" class="w-full bg-slate-950 border border-slate-700 rounded-lg p-2 text-white">
                <option value="Published">Published (ផ្សព្វផ្សាយភ្លាម)</option>
                <option value="Scheduled">Scheduled (កំណត់កាលបរិច្ឆេទ)</option>
                <option value="Draft">Draft (សេចក្តីព្រាង)</option>
              </select>
            </div>
            <div>
              <label for="ann-at" class="font-bold text-slate-300 block mb-1">Publish time (ម៉ោងកម្ពុជា)</label>
              <input id="ann-at" v-model="form.publish_at" type="datetime-local" :disabled="form.status !== 'Scheduled'" class="w-full bg-slate-950 border border-slate-700 rounded-lg p-2 text-white [color-scheme:dark] disabled:opacity-50" />
            </div>
            <div>
              <label for="ann-priority" class="font-bold text-slate-300 block mb-1">Priority</label>
              <select id="ann-priority" v-model="form.priority" class="w-full bg-slate-950 border border-slate-700 rounded-lg p-2 text-white">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
              </select>
            </div>
          </div>

          <!-- Pin option -->
          <div class="flex items-center gap-2 pt-2">
            <input type="checkbox" id="pinCheck" v-model="form.is_pinned" class="rounded border-slate-700" />
            <label for="pinCheck" class="text-slate-300 cursor-pointer">📌 Pin to the top of the student dashboard</label>
          </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-3 border-t border-slate-800 bg-slate-950 flex justify-between items-center">
          <button @click="showCreateModal = false" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl">
            Cancel
          </button>
          <button
            @click="saveAnnouncement"
            :disabled="form.processing"
            class="px-5 py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-400 hover:to-orange-500 text-slate-950 font-bold rounded-xl shadow-lg shadow-amber-500/20 disabled:opacity-60"
          >
            {{ form.processing ? 'Saving...' : isEditing ? 'Update Announcement' : (form.status === 'Published' ? '🚀 Publish Announcement' : '💾 Save ' + form.status) }}
          </button>
        </div>
      </div>
    </div>

    <!-- ── 3. VIEW DETAILS MODAL ── -->
    <div v-if="showViewModal && selectedItem" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4">
      <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-2xl p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex justify-between items-start border-b border-slate-800 pb-3">
          <div>
            <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/40">
              {{ selectedItem.status }} Announcement
            </span>
            <h3 class="text-base font-bold text-white mt-1.5">{{ selectedItem.title_kh }}</h3>
            <p class="text-slate-400 text-xs">{{ selectedItem.title_en }}</p>
          </div>
          <button @click="showViewModal = false" class="text-slate-400 hover:text-white text-base">✕</button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-950 p-3 rounded-xl border border-slate-800">
          <div>
            <span class="text-slate-500 block text-[10px]">Audience</span>
            <span class="font-bold text-white">{{ audienceLabel(selectedItem) }}</span>
          </div>
          <div>
            <span class="text-slate-500 block text-[10px]">Major</span>
            <span class="font-bold text-white">{{ selectedItem.major || 'All Majors' }}</span>
          </div>
          <div>
            <span class="text-slate-500 block text-[10px]">Course</span>
            <span class="font-bold text-white">{{ selectedItem.course || 'All Courses' }}</span>
          </div>
          <div>
            <span class="text-slate-500 block text-[10px]">Published Date</span>
            <span class="font-bold text-white">{{ dateOf(selectedItem) }}</span>
          </div>
        </div>

        <div class="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-2">
          <span class="font-bold text-slate-400 uppercase text-[10px]">ខ្លឹមសារសេចក្តីប្រកាស (Message):</span>
          <p class="text-slate-200 leading-relaxed whitespace-pre-line">{{ selectedItem.message_kh }}</p>
          <p v-if="selectedItem.message_en" class="text-slate-400 text-[11px] pt-2 border-t border-slate-800/80">{{ selectedItem.message_en }}</p>
        </div>

        <div class="flex justify-end pt-2">
          <button @click="showViewModal = false" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl">
            Close
          </button>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
