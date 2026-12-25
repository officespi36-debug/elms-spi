<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft, CheckCircle2, Download, FileText, RotateCcw, UploadCloud, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface Resource {
  id: string | number
  name: string
  type: string
  size?: string | null
  download_url?: string | null
  url?: string | null
}

interface AssignmentDetail {
  id: number
  title: string
  course: string
  teacher: string
  instructions: string
  points: number
  due_at?: string | null
  due_date: string
  status_type: 'pending' | 'draft' | 'submitted' | 'returned' | 'overdue' | 'graded'
  can_submit: boolean
  allow_resubmit: boolean
  resources: Resource[]
  submission?: {
    id: number
    answer?: string | null
    link_url?: string | null
    teacher_message?: string | null
    file_name?: string | null
    file_path?: string | null
    file_size?: string | null
    submitted_on?: string | null
    score?: number | null
    feedback?: string | null
  } | null
}

const props = defineProps<{ assignment: AssignmentDetail }>()
const fileInput = ref<HTMLInputElement | null>(null)
const dragActive = ref(false)
const confirmed = ref(false)
const selectedFile = ref<File | null>(null)
const activeTab = ref<'file' | 'text' | 'link'>('file')

const form = useForm({
  answer: props.assignment.submission?.answer || '',
  link_url: props.assignment.submission?.link_url || '',
  teacher_message: props.assignment.submission?.teacher_message || '',
  action: 'submit',
  file: null as File | null,
})

const submitted = computed(() => props.assignment.status_type === 'submitted')
const graded = computed(() => props.assignment.status_type === 'graded')
const countdown = computed(() => {
  if (!props.assignment.due_at) return ''
  const diff = new Date(props.assignment.due_at).getTime() - Date.now()
  if (diff <= 0) return 'ហួសកំណត់'
  const hours = Math.ceil(diff / 36e5)
  if (hours < 24) return `នៅសល់ ${hours} ម៉ោងទៀត`
  const days = Math.ceil(hours / 24)
  return `នៅសល់ ${days} ថ្ងៃទៀត`
})

function chooseFile(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0] || null
  setFile(file)
}

function setFile(file: File | null) {
  if (!file) return
  if (file.size > 10 * 1024 * 1024) {
    alert('ទំហំឯកសារអតិបរមា 10MB')
    return
  }
  selectedFile.value = file
  form.file = file
}

function dropFile(event: DragEvent) {
  dragActive.value = false
  setFile(event.dataTransfer?.files?.[0] || null)
}

function removeFile() {
  selectedFile.value = null
  form.file = null
  if (fileInput.value) fileInput.value.value = ''
}

function submit() {
  if (!confirmed.value) {
    alert('សូមពិនិត្យចម្លើយរបស់អ្នក និងធីកជម្រើសបញ្ជាក់មុនប្រគល់')
    return
  }
  form.action = 'submit'
  form.post(`/student/assignments/${props.assignment.id}/submit`, {
    forceFormData: true,
    preserveScroll: true,
  })
}

function saveDraft() {
  form.action = 'draft'
  form.post(`/student/assignments/${props.assignment.id}/submit`, {
    forceFormData: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <StudentLayout>
    <div class="min-h-full px-3 py-5 sm:px-5 lg:px-8">
      <div class="mx-auto max-w-5xl">
        <Link href="/student/assignments" class="mb-4 inline-flex items-center gap-2 text-sm font-bold text-slate-600 hover:text-violet-600 dark:text-zinc-300">
          <ArrowLeft :size="17" /> ត្រឡប់ក្រោយ
        </Link>

        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-student-line dark:bg-student-panel">
          <header class="border-b border-slate-200 px-5 py-5 dark:border-student-line sm:px-7">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-violet-600 dark:text-violet-400">{{ assignment.course }}</p>
            <h1 class="mt-1 text-xl font-extrabold text-slate-950 dark:text-white sm:text-2xl">{{ assignment.title }}</h1>
            <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold text-slate-500 dark:text-zinc-400">
              <span class="rounded-full bg-slate-100 px-3 py-1.5 dark:bg-student-raised">មុខវិជ្ជា៖ {{ assignment.course }}</span>
              <span class="rounded-full bg-slate-100 px-3 py-1.5 dark:bg-student-raised">👨‍🏫 {{ assignment.teacher }}</span>
              <span class="rounded-full bg-slate-100 px-3 py-1.5 dark:bg-student-raised">{{ assignment.points }} ពិន្ទុ</span>
              <span :class="assignment.status_type === 'overdue' ? 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'" class="rounded-full px-3 py-1.5">ផុតកំណត់៖ {{ assignment.due_date }}</span>
              <span class="rounded-full bg-sky-100 px-3 py-1.5 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ countdown }}</span>
            </div>
          </header>

          <div class="grid md:grid-cols-[minmax(0,1fr)_280px]">
            <div class="p-5 sm:p-7">
              <section>
                <h2 class="flex items-center gap-2 font-extrabold text-slate-900 dark:text-white"><FileText :size="18" class="text-violet-600" /> សេចក្តីណែនាំរបស់គ្រូ</h2>
                <p class="mt-3 whitespace-pre-line rounded-2xl bg-slate-50 p-4 text-sm leading-7 text-slate-700 dark:bg-student-canvas/40 dark:text-zinc-300">{{ assignment.instructions }}</p>
              </section>

              <section v-if="assignment.resources.length" class="mt-6">
                <h2 class="font-extrabold text-slate-900 dark:text-white">ឯកសារពីគ្រូ</h2>
                <div class="mt-3 space-y-2">
                  <a v-for="resource in assignment.resources" :key="resource.id" :href="resource.download_url || resource.url || '#'" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm hover:border-violet-300 dark:border-student-line dark:hover:border-violet-500">
                    <span class="flex items-center gap-2 font-bold text-slate-700 dark:text-zinc-200"><FileText :size="16" /> {{ resource.name }}</span>
                    <span class="flex items-center gap-1 text-xs text-violet-600"><Download :size="14" /> ទាញយក</span>
                  </a>
                </div>
              </section>

              <template v-if="assignment.can_submit && (assignment.status_type !== 'submitted' || assignment.allow_resubmit)">
                <section class="mt-7">
                  <h2 class="font-extrabold text-slate-900 dark:text-white">ការប្រគល់កិច្ចការរបស់អ្នក</h2>
                  <div class="mt-3 grid grid-cols-3 rounded-xl border border-slate-200 p-1 dark:border-student-line">
                    <button type="button" @click="activeTab = 'file'" :class="activeTab === 'file' ? 'bg-violet-600 text-white' : 'text-slate-600 dark:text-zinc-300'" class="rounded-lg py-2 text-xs font-bold">Upload ឯកសារ</button>
                    <button type="button" @click="activeTab = 'text'" :class="activeTab === 'text' ? 'bg-violet-600 text-white' : 'text-slate-600 dark:text-zinc-300'" class="rounded-lg py-2 text-xs font-bold">សរសេរអត្ថបទ</button>
                    <button type="button" @click="activeTab = 'link'" :class="activeTab === 'link' ? 'bg-violet-600 text-white' : 'text-slate-600 dark:text-zinc-300'" class="rounded-lg py-2 text-xs font-bold">ភ្ជាប់ Link</button>
                  </div>

                  <div v-if="activeTab === 'file'" class="mt-3">
                    <button type="button" @click="fileInput?.click()" @dragover.prevent="dragActive = true" @dragleave.prevent="dragActive = false" @drop.prevent="dropFile" :class="dragActive ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/10' : 'border-slate-300 dark:border-student-line'" class="flex h-32 w-full flex-col items-center justify-center rounded-2xl border-2 border-dashed bg-slate-50 text-slate-500 dark:bg-student-canvas/30 dark:text-zinc-400">
                      <UploadCloud :size="28" />
                      <span class="mt-2 text-sm font-bold">ទាញឯកសារមកដាក់ ឬ <span class="text-violet-600 dark:text-violet-400">ជ្រើសឯកសារ</span></span>
                      <span class="mt-1 text-xs">PDF, DOCX, XLSX, ZIP, PNG, JPG (អតិបរមា 10MB)</span>
                    </button>
                    <input ref="fileInput" type="file" class="hidden" accept=".pdf,.zip,.doc,.docx,.xlsx,.xls,.cpp,.c,.h,.txt,.png,.jpg,.jpeg" @change="chooseFile" />
                    <div v-if="selectedFile" class="mt-2 flex items-center justify-between rounded-xl bg-slate-100 px-3 py-2 text-sm dark:bg-student-raised">
                      <span class="font-bold">✓ {{ selectedFile.name }} ({{ Math.max(1, Math.round(selectedFile.size / 1024)) }} KB)</span>
                      <button type="button" @click="removeFile" class="text-slate-500 hover:text-red-600"><X :size="16" /></button>
                    </div>
                  </div>

                  <div v-else-if="activeTab === 'text'" class="mt-3">
                    <textarea v-model="form.answer" rows="10" placeholder="សរសេរកូដ ឬអត្ថបទចម្លើយ..." class="w-full resize-y rounded-2xl border border-slate-200 bg-slate-50 p-4 font-mono text-sm leading-6 outline-none focus:border-violet-500 dark:border-student-line dark:bg-student-canvas/40 dark:text-white"></textarea>
                  </div>

                  <div v-else class="mt-3">
                    <input v-model="form.link_url" type="url" placeholder="https://github.com/... ឬ Google Drive / Canva" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm outline-none focus:border-violet-500 dark:border-student-line dark:bg-student-canvas/40 dark:text-white" />
                  </div>

                  <label class="mt-4 block text-xs font-bold text-slate-700 dark:text-zinc-300">
                    សារផ្ញើទៅគ្រូ (Optional)
                    <input v-model="form.teacher_message" type="text" maxlength="2000" class="mt-2 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-normal outline-none focus:border-violet-500 dark:border-student-line dark:bg-student-canvas/40 dark:text-white" />
                  </label>
                </section>

                <label v-if="assignment.can_submit" class="mt-6 flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-zinc-300">
                  <input v-model="confirmed" type="checkbox" class="h-4 w-4 rounded accent-violet-600" />
                  ខ្ញុំបានពិនិត្យចម្លើយរបស់ខ្ញុំរួចហើយ
                </label>
                <div class="mt-5 flex justify-end gap-2">
                  <Link href="/student/assignments" class="h-11 rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-bold text-slate-700 dark:border-student-line dark:text-zinc-200">បោះបង់</Link>
                  <button type="button" @click="saveDraft" :disabled="form.processing" class="h-11 rounded-xl border border-slate-300 px-5 text-sm font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-student-line dark:text-zinc-200">
                    💾 រក្សាទុកជាព្រាង
                  </button>
                  <button v-if="assignment.can_submit" type="button" @click="submit" :disabled="form.processing" class="h-11 rounded-xl bg-violet-600 px-5 text-sm font-bold text-white hover:bg-violet-500 disabled:opacity-60">
                    {{ form.processing ? 'កំពុងដាក់...' : '✓ ប្រគល់កិច្ចការ' }}
                  </button>
                </div>
              </template>
            </div>

            <aside class="border-t border-slate-200 p-5 dark:border-student-line md:border-l md:border-t-0">
              <div v-if="submitted" class="rounded-2xl border border-sky-200 bg-sky-50 p-4 dark:border-sky-500/20 dark:bg-sky-500/10">
                <h2 class="flex items-center gap-2 font-extrabold text-sky-800 dark:text-sky-300"><CheckCircle2 :size="18" /> បានប្រគល់រួច</h2>
                <p class="mt-2 text-sm text-sky-700 dark:text-sky-300">រង់ចាំគ្រូពិនិត្យ...</p>
                <p class="mt-2 text-xs text-sky-600">{{ assignment.submission?.submitted_on }}</p>
                <a v-if="assignment.submission?.file_path" :href="assignment.submission.file_path" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-sky-700"><Download :size="15" /> ទាញយកចម្លើយ</a>
                <Link v-if="assignment.allow_resubmit" :href="`/student/assignments/${assignment.id}`" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-sky-700"><RotateCcw :size="15" /> ដាក់ឡើងវិញ</Link>
              </div>

              <div v-if="graded" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                <h2 class="font-extrabold text-emerald-800 dark:text-emerald-300">🏆 ពិន្ទុ៖ {{ assignment.submission?.score ?? '-' }} / {{ assignment.points }}</h2>
                <p class="mt-3 text-sm text-emerald-800 dark:text-emerald-300">💬 {{ assignment.submission?.feedback || 'មិនទាន់មានមតិគ្រូ' }}</p>
              </div>

              <div v-if="assignment.submission && !submitted && !graded" class="rounded-2xl border border-slate-200 p-4 text-sm dark:border-student-line">
                <p class="font-bold text-slate-800 dark:text-zinc-200">ឯកសារដែលបានដាក់</p>
                <p class="mt-2 text-slate-500">{{ assignment.submission.file_name || 'មិនមានឯកសារ' }}</p>
              </div>
            </aside>
          </div>
        </article>
      </div>
    </div>
  </StudentLayout>
</template>
