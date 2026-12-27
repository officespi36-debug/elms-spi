<script setup lang="ts">
import { computed, ref } from 'vue'
import { BookOpen, ChevronRight, Plus, Search } from 'lucide-vue-next'
import { field } from '@/Components/Attendance/attendance'
import ItemCover from '@/Components/Library/ItemCover.vue'
import ItemForm from '@/Components/Library/ItemForm.vue'
import OpenBooksDialog from '@/Components/Library/OpenBooksDialog.vue'
import { categoryGlyph, categoryName, formatName, nameOf, plain, SHELVES, t, titleOf, type Category, type Named, type Subject } from '@/Components/Library/library'
import type { OpenBook, Shelved } from '@/Components/Library/types'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps<{ items: Shelved[]; programs: Named[]; subjects: Subject[]; openBooks: OpenBook[]; types: string[]; maxMb: number }>()

const STEP = 50
const form = ref<InstanceType<typeof ItemForm> | null>(null)
const free = ref<InstanceType<typeof OpenBooksDialog> | null>(null)
const find = ref('')
const category = ref<Category | ''>('')
const program = ref(0)
const state = ref<'all' | 'shown' | 'draft'>('all')
const limit = ref(STEP)
const programs = computed(() => new Map(props.programs.map(row => [row.id, row])))
const subjects = computed(() => new Map(props.subjects.map(row => [row.id, row])))
const shown = computed(() => {
  const terms = plain(find.value).split(/\s+/).filter(Boolean)
  return props.items.filter(row => {
    const text = plain([row.title, row.title_kh, row.author, row.file_name, subjects.value.get(row.subject_id ?? 0)?.name, subjects.value.get(row.subject_id ?? 0)?.name_kh].filter(Boolean).join(' '))
    return (!category.value || row.category === category.value) && (!program.value || row.major_id === program.value)
      && (state.value === 'all' || row.published === (state.value === 'shown')) && terms.every(term => text.includes(term))
  })
})
const readers = (row: Shelved) => (row.access === 'all' ? t('និស្សិតទាំងអស់', 'All students') : row.major_id ? nameOf(programs.value.get(row.major_id)) : t('គ្មាននរណាអាន', 'Nobody'))
</script>

<template>
  <AdminLayout plain :title="t('បណ្ណាល័យឌីជីថល', 'Digital Library')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 space-y-5 pb-8 text-(color:--d-ink) notranslate" translate="no">
      <header class="flex flex-wrap items-center justify-between gap-4 pb-2">
        <div class="flex min-w-0 items-center gap-4">
          <img :src="'/images/glyphs/library.svg'" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" />
          <div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('បណ្ណាល័យឌីជីថល', 'Digital Library') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សៀវភៅ និងឯកសារសម្រាប់និស្សិត', 'Books and documents for students') }}</p></div>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" data-free @click="free?.open()"><BookOpen class="size-4" aria-hidden="true" />{{ t('សៀវភៅឥតគិតថ្លៃ', 'Free textbooks') }}</button>
          <button type="button" class="dash-solid h-11 cursor-pointer px-5 text-sm" data-add @click="form?.open(null)"><Plus class="size-4" aria-hidden="true" />{{ t('បន្ថែមសៀវភៅ ឬឯកសារ', 'Add a book or document') }}</button>
        </div>
      </header>

      <section v-if="!items.length" class="panel px-6 py-14 text-center" data-empty>
        <ul class="flex justify-center gap-5" aria-hidden="true"><li v-for="item in SHELVES" :key="item"><img :src="categoryGlyph(item)" alt="" width="48" height="48" class="size-10 sm:size-12" /></li></ul>
        <h2 class="mt-6 text-balance text-xl leading-relaxed">{{ t('បណ្ណាល័យមិនទាន់មានសៀវភៅទេ', 'The library has no books yet') }}</h2>
        <p class="mx-auto mt-1 max-w-xl text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អ្វីដែលអ្នកដាក់ នឹងបង្ហាញដល់និស្សិតភ្លាម។ ឯកសារដែលសាស្ត្រាចារ្យដាក់ក្នុងវគ្គ បង្ហាញដោយស្វ័យប្រវត្តិ។', 'What you add reaches students at once. Files that teachers add to a course appear there by themselves.') }}</p>
        <button type="button" class="dash-solid mt-6 h-12 cursor-pointer px-6 text-[15px]" @click="free?.open()"><BookOpen class="size-[18px]" aria-hidden="true" />{{ t(`ជ្រើសពីសៀវភៅឥតគិតថ្លៃ ${openBooks.length} ក្បាល`, `Choose from ${openBooks.length} free textbooks`) }}</button>
      </section>

      <section v-else class="panel p-3 sm:p-4">
        <div class="grid gap-3 px-1 pb-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_190px_240px_170px]">
          <label class="relative block"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="pointer-events-none absolute left-3.5 top-3 size-5 text-(color:--d-muted)" aria-hidden="true" /><input id="al-find" v-model="find" type="search" :placeholder="t('ចំណងជើង ឬអ្នកនិពន្ធ', 'Title or author')" :class="[field, 'h-11! rounded-xl! pl-11!']" /></label>
          <select v-model="category" :class="[field, 'h-11! rounded-xl!']" :aria-label="t('ប្រភេទ', 'Category')"><option value="">{{ t('គ្រប់ប្រភេទ', 'All categories') }}</option><option v-for="item in SHELVES" :key="item" :value="item">{{ categoryName(item) }}</option></select>
          <select v-model="program" :class="[field, 'h-11! rounded-xl!']" :aria-label="t('ជំនាញ', 'Program')"><option :value="0">{{ t('គ្រប់ជំនាញ', 'All programs') }}</option><option v-for="row in programs.values()" :key="row.id" :value="row.id">{{ nameOf(row) }}</option></select>
          <select v-model="state" :class="[field, 'h-11! rounded-xl!']" :aria-label="t('ស្ថានភាព', 'Status')"><option value="all">{{ t('ទាំងអស់', 'All') }}</option><option value="shown">{{ t('កំពុងបង្ហាញ', 'Shown') }}</option><option value="draft">{{ t('ព្រាង', 'Drafts') }}</option></select>
        </div>
        <p v-if="!shown.length" class="px-3 py-10 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('រកមិនឃើញអ្វីត្រូវនឹងតម្រងនេះទេ។', 'Nothing fits this search.') }}</p>
        <ul v-else class="divide-y divide-(--d-line)" data-items>
          <li v-for="row in shown.slice(0, limit)" :key="row.id">
            <button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60" :data-item="row.id" @click="form?.open(row)">
              <ItemCover :cover="row.cover" :category="row.category" :format="row.format" small class="w-11 shrink-0" />
              <span class="grid min-w-0 flex-1 gap-x-6 gap-y-0.5 lg:grid-cols-[minmax(0,1.7fr)_minmax(0,1.2fr)_120px_110px] lg:items-center">
                <span class="min-w-0"><span class="line-clamp-2 text-[15px] font-medium leading-relaxed">{{ titleOf(row) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.author, categoryName(row.category), formatName(row.format), row.size].filter(Boolean).join(' · ') }}</span></span>
                <span class="min-w-0"><span class="block truncate text-[14px] leading-relaxed">{{ readers(row) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ nameOf(subjects.get(row.subject_id ?? 0)) }}</span></span>
                <span class="text-[13px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ row.url ? '' : row.downloadable ? t(`ទាញយក ${row.downloads} ដង`, `${row.downloads} ${row.downloads === 1 ? 'download' : 'downloads'}`) : t('អានតែប៉ុណ្ណោះ', 'Read only') }}</span>
                <span class="text-[14px] leading-relaxed" :class="row.published ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ row.published ? t('កំពុងបង្ហាញ', 'Shown') : t('ព្រាង', 'Draft') }}</span>
              </span>
              <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
            </button>
          </li>
        </ul>
        <button v-if="shown.length > limit" type="button" class="dash-outline mx-3 my-3 h-11 cursor-pointer px-5 text-sm" @click="limit += STEP">{{ t(`បង្ហាញបន្ថែម (នៅសល់ ${shown.length - limit})`, `Show more (${shown.length - limit} left)`) }}</button>
      </section>
      <OpenBooksDialog ref="free" :books="openBooks" :subjects="props.subjects" />
      <ItemForm ref="form" :programs="props.programs" :subjects="props.subjects" :types="types" :max-mb="maxMb" />
    </div>
  </AdminLayout>
</template>

<style scoped>
.panel { min-width: 0; border: 1px solid var(--d-line); border-radius: 18px; background: var(--d-panel); }
</style>
