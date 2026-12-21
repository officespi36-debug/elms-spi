<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { FolderOpen, SearchX, AlertCircle, RefreshCw, ArrowRight, RotateCcw } from 'lucide-vue-next'

defineProps<{
  variant: 'empty' | 'no-results' | 'error'
  errorMessage?: string | null
}>()

const emit = defineEmits<{
  (e: 'clear-filters'): void
  (e: 'retry'): void
}>()
</script>

<template>
  <div
    class="rounded-[22px] bg-white dark:bg-student-panel border border-dashed p-10 sm:p-12 text-center space-y-4"
    :class="variant === 'error'
      ? 'border-rose-300 dark:border-rose-800/70'
      : 'border-slate-300 dark:border-student-line'"
  >
    <!-- Icon -->
    <div
      class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto"
      :class="variant === 'error'
        ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400'
        : 'bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400'"
    >
      <AlertCircle v-if="variant === 'error'" class="w-7 h-7" aria-hidden="true" />
      <SearchX v-else-if="variant === 'no-results'" class="w-7 h-7" aria-hidden="true" />
      <FolderOpen v-else class="w-7 h-7" aria-hidden="true" />
    </div>

    <!-- Empty (No documents at all) -->
    <template v-if="variant === 'empty'">
      <div class="space-y-1.5">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
          មិនទាន់មានឯកសារមេរៀនទេ។
        </h3>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
          ឯកសារនឹងបង្ហាញនៅទីនេះនៅពេលគ្រូបង្រៀនបញ្ចូល។
        </p>
      </div>
      <Link
        href="/student/my-courses/enrolled"
        prefetch
        cache-for="30s"
        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#7045F5] to-[#7c3aed] hover:opacity-95 text-white text-xs font-bold shadow-[0_4px_14px_rgba(112,69,245,0.3)] transition-all"
      >
        <span>វគ្គសិក្សាបច្ចុប្បន្ន</span>
        <ArrowRight class="w-4 h-4" aria-hidden="true" />
      </Link>
    </template>

    <!-- No Search / Filter Results -->
    <template v-else-if="variant === 'no-results'">
      <div class="space-y-1.5">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
          រកមិនឃើញឯកសារដែលត្រូវនឹងការស្វែងរក
        </h3>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
          សូមសាកល្បងប្តូរពាក្យស្វែងរក ឬសម្អាតតម្រងដើម្បីមើលឯកសារទាំងអស់។
        </p>
      </div>
      <button
        type="button"
        @click="emit('clear-filters')"
        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#7045F5] to-[#7c3aed] hover:opacity-95 text-white text-xs font-bold shadow-[0_4px_14px_rgba(112,69,245,0.3)] transition-all cursor-pointer"
      >
        <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
        <span>សម្អាតតម្រង</span>
      </button>
    </template>

    <!-- Error State -->
    <template v-else>
      <div class="space-y-1.5">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
          មានបញ្ហាក្នុងការផ្ទុកឯកសារមេរៀន
        </h3>
        <p class="text-xs sm:text-sm text-rose-600 dark:text-rose-400 max-w-md mx-auto">
          {{ errorMessage || 'មិនអាចទាក់ទងទៅកាន់ម៉ាស៊ីនមេបានទេ។ សូមព្យាយាមម្តងទៀត។' }}
        </p>
      </div>
      <button
        type="button"
        @click="emit('retry')"
        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-sm transition-all cursor-pointer"
      >
        <RefreshCw class="w-3.5 h-3.5" aria-hidden="true" />
        <span>ព្យាយាមម្តងទៀត</span>
      </button>
    </template>
  </div>
</template>
