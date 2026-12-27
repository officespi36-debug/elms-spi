<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { Bookmark, ChevronDown, Search, X } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import ItemCover from '@/Components/Library/ItemCover.vue'
import ItemDialog from '@/Components/Library/ItemDialog.vue'
import VideoCover from '@/Components/Library/VideoCover.vue'
import { authorOf, categoryColour, categoryGlyph, categoryName, nameOf, plain, SHELVES, t, titleOf, type Category, type LibraryEntry, type Named, type Subject } from '@/Components/Library/library'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLearningSession } from '@/Services/useLearningSession'

const props = defineProps<{ items: LibraryEntry[]; programs: Named[]; subjects: Subject[] }>()

const STEP = 24
const field = 'block h-12 w-full cursor-pointer appearance-none truncate rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-4 pr-11 text-[15px] text-(color:--d-ink) outline-none focus:border-(--d-accent) dark:[color-scheme:dark]'
const NEW_DAYS = 14
const items = ref<LibraryEntry[]>([])
watch(() => props.items, rows => { items.value = rows.map(row => ({ ...row })) }, { immediate: true })
const programs = computed(() => new Map(props.programs.map(row => [row.id, row])))
const subjects = computed(() => new Map(props.subjects.map(row => [row.id, row])))

// ---- Search and filters
type View = 'all' | 'pdf' | 'saved' | 'downloaded'
const VIEWS: View[] = ['all', 'pdf', 'saved', 'downloaded']
const viewName = (view: View) => ({ all: t('ទាំងអស់', 'All'), pdf: 'PDF', saved: t('បានរក្សាទុក', 'Saved'), downloaded: t('បានទាញយក', 'Downloads') })[view]
const viewGlyph: Partial<Record<View, string>> = { pdf: 'document', saved: 'saved', downloaded: 'download' }
const find = ref('')
const program = ref(0)
const subject = ref(0)
const category = ref<Category | ''>('')
const view = ref<View>('all')
const sort = ref<'newest' | 'title'>('newest')
const limit = ref({ files: STEP, videos: STEP })
watch([find, program, subject, category, view, sort], () => { limit.value = { files: STEP, videos: STEP } })
const subjectChoices = computed(() => props.subjects.filter(row => !program.value || row.major_id === program.value))
watch(program, () => { if (!subjectChoices.value.some(row => row.id === subject.value)) subject.value = 0 })

const words = computed(() => new Map(props.items.map(row => {
  const parts = [programs.value.get(row.program ?? 0), subjects.value.get(row.subject ?? 0)].flatMap(x => [x?.name, x?.name_kh])
  return [row.key, plain([row.title, row.title_kh, row.author, row.author_kh, row.about, row.name, row.course?.title, row.course?.title_kh, row.lesson?.title, row.lesson?.kh_title, ...parts].filter(Boolean).join(' '))]
})))
const inView = (row: LibraryEntry, which: View) => which === 'all' || (which === 'pdf' ? row.format === 'pdf' : which === 'saved' ? row.saved : !!row.downloaded_at)
const found = computed(() => {
  const terms = plain(find.value).split(/\s+/).filter(Boolean)
  return items.value.filter(row => (!program.value || row.program === program.value) && (!subject.value || row.subject === subject.value) && terms.every(term => words.value.get(row.key)?.includes(term)))
})
const shown = computed(() => {
  const rows = found.value.filter(row => inView(row, view.value) && (!category.value || row.category === category.value))
  if (sort.value === 'title') return rows.sort((a, b) => titleOf(a).localeCompare(titleOf(b)))
  // What was fetched last comes first in the list of downloads.
  return view.value === 'downloaded' ? rows.sort((a, b) => b.downloaded_at!.localeCompare(a.downloaded_at!)) : rows
})
// Books stand upright and videos lie flat, so each has its own shelf.
const files = computed(() => shown.value.filter(row => row.category !== 'video'))
const videos = computed(() => shown.value.filter(row => row.category === 'video'))
const inCategory = (which: Category) => found.value.filter(row => row.category === which && inView(row, view.value)).length
const viewCount = (which: View) => found.value.filter(row => inView(row, which) && (!category.value || row.category === category.value)).length
const shelves = computed<Category[]>(() => (props.items.some(row => row.category === 'video') ? [...SHELVES, 'video'] : [...SHELVES]))
const filtered = computed(() => !!(find.value.trim() || program.value || subject.value || category.value || view.value !== 'all'))
const clear = () => { find.value = ''; program.value = 0; subject.value = 0; category.value = ''; view.value = 'all' }

// ---- One item
const openKey = ref('')
const opened = computed(() => items.value.find(row => row.key === openKey.value) ?? null)
const sameCourse = computed(() => items.value.filter(row => row.category === 'video' && row.course?.id === opened.value?.course?.id).sort((a, b) => a.key.localeCompare(b.key, 'en', { numeric: true })))
const page = usePage()
watch(() => page.url, url => {
  const query = new URLSearchParams(url.split('?')[1])
  if (query.get('q')) find.value = query.get('q')!
  if (query.get('open')) openKey.value = query.get('open')!
}, { immediate: true })
const isNew = (row: LibraryEntry) => !row.opened && Date.now() - Date.parse(row.added) < NEW_DAYS * 86_400_000

const reading = ref(false)
useLearningSession({ courseId: () => opened.value?.course?.id ?? null, activityType: 'document', enabled: computed(() => reading.value && !!opened.value?.course) })

const post = (row: LibraryEntry, action: 'view' | 'bookmark') => fetch(`/api/student/content/${row.key}/${action}`, {
  method: 'POST',
  credentials: 'same-origin',
  headers: { 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '', Accept: 'application/json' },
})
const failed = ref('')
const saving = new Set<string>()
const save = async (row: LibraryEntry) => {
  if (saving.has(row.key)) return
  saving.add(row.key)
  failed.value = ''
  const before = row.saved
  row.saved = !before
  try {
    const response = await post(row, 'bookmark')
    if (!response.ok) throw new Error(String(response.status))
    row.saved = (await response.json()).isBookmarked
  } catch {
    row.saved = before
    failed.value = t('រក្សាទុកមិនបាន។ សូមសាកម្តងទៀត។', 'It could not be saved. Please try again.')
  } finally { saving.delete(row.key) }
}
// Reading a file here is noted by the server when it sends the file; a link is not.
const markOpened = (row: LibraryEntry) => { if (!row.opened) { row.opened = true; if (row.link) post(row, 'view').catch(() => {}) } }
const markDownloaded = (row: LibraryEntry) => { row.opened = true; row.downloaded_at = new Date().toISOString() }
</script>

<template>
  <StudentLayout :title="t('បណ្ណាល័យឌីជីថល', 'Digital Library')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-8 notranslate" translate="no">
      <header class="flex min-w-0 items-center gap-4 pb-7 pt-2">
        <img :src="'/images/glyphs/library.svg'" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
        <div class="min-w-0">
          <h1 class="text-[30px] font-light leading-[1.5] text-(color:--d-ink) sm:text-[42px] sm:leading-[1.45]">{{ t('បណ្ណាល័យឌីជីថល', 'Digital Library') }}</h1>
          <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សៀវភៅរបស់សាលា និងឯកសារពីវគ្គដែលអ្នករៀន', 'Books of the institute and files from your courses') }}</p>
        </div>
      </header>

      <section v-if="!items.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-12 text-center sm:px-10 sm:py-16" data-empty>
        <ul class="flex justify-center gap-5" aria-hidden="true"><li v-for="item in SHELVES" :key="item"><img :src="categoryGlyph(item)" alt="" width="48" height="48" class="size-10 sm:size-12" /></li></ul>
        <h2 class="mt-7 text-balance text-[22px] font-normal leading-relaxed text-(color:--d-ink)">{{ t('បណ្ណាល័យមិនទាន់មានឯកសារទេ', 'The library has nothing yet') }}</h2>
        <p class="mx-auto mt-1.5 max-w-xl text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សៀវភៅបង្ហាញនៅទីនេះពេលសាលាដាក់ចូល។ ឯកសារមេរៀនបង្ហាញពេលសាស្ត្រាចារ្យដាក់ក្នុងវគ្គរបស់អ្នក។', 'Books appear here when the institute adds them, and course files when your teachers do.') }}</p>
      </section>

      <template v-else>
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-[minmax(0,1fr)_260px_260px]">
          <label class="relative col-span-2 block xl:col-span-1"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="pointer-events-none absolute left-4 top-3.5 size-5 text-(color:--d-muted)" aria-hidden="true" /><input id="lib-find" v-model="find" type="search" maxlength="120" autocomplete="off" :placeholder="t('ចំណងជើង អ្នកនិពន្ធ ឬមុខវិជ្ជា', 'Title, author or subject')" class="block h-12 w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-12 pr-4 text-[15px] text-(color:--d-ink) outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)" /></label>
          <div class="relative"><label for="lib-program" class="sr-only">{{ t('ជំនាញ', 'Program') }}</label><select id="lib-program" v-model="program" :class="field"><option :value="0">{{ t('គ្រប់ជំនាញ', 'All programs') }}</option><option v-for="row in programs.values()" :key="row.id" :value="row.id">{{ nameOf(row) }}</option></select><ChevronDown class="pointer-events-none absolute right-4 top-3.5 size-5 text-(color:--d-muted)" aria-hidden="true" /></div>
          <div class="relative"><label for="lib-subject" class="sr-only">{{ t('មុខវិជ្ជា', 'Subject') }}</label><select id="lib-subject" v-model="subject" :class="field"><option :value="0">{{ t('គ្រប់មុខវិជ្ជា', 'All subjects') }}</option><option v-for="row in subjectChoices" :key="row.id" :value="row.id">{{ nameOf(row) }}</option></select><ChevronDown class="pointer-events-none absolute right-4 top-3.5 size-5 text-(color:--d-muted)" aria-hidden="true" /></div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4" :class="shelves.length > 4 ? 'md:grid-cols-3 xl:grid-cols-5' : 'lg:grid-cols-4'" role="group" :aria-label="t('ប្រភេទ', 'Categories')">
          <button v-for="item in shelves" :key="item" type="button" class="edge-light nav-motion relative flex min-w-0 cursor-pointer items-center gap-3 rounded-[18px] border bg-(--d-panel) p-3.5 text-left max-md:last:odd:col-span-2 sm:gap-4 sm:p-5" :class="category === item ? 'is-on' : 'border-(--d-line)'" :style="{ '--edge': categoryColour[item] }" :aria-pressed="category === item" :data-category="item" @click="category = category === item ? '' : item">
            <img :src="categoryGlyph(item)" alt="" width="44" height="44" class="size-9 shrink-0 sm:size-11" />
            <span class="min-w-0"><span class="block text-[24px] font-light leading-[1.25] tabular-nums text-(color:--d-ink) sm:text-[28px]">{{ inCategory(item) }}</span><span class="edge-title block truncate text-[15px] leading-relaxed text-(color:--d-muted)">{{ categoryName(item) }}</span></span>
          </button>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap gap-2" role="group" :aria-label="t('បង្ហាញ', 'Show')">
            <button v-for="item in VIEWS" :key="item" type="button" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border px-3.5 text-sm transition-colors" :class="view === item ? 'border-transparent bg-(--d-ink) text-(color:--d-canvas)' : 'border-(--d-line-strong) text-(color:--d-ink) hover:border-(--d-ink)'" :aria-pressed="view === item" :data-view="item" @click="view = item"><img v-if="viewGlyph[item]" :src="`/images/glyphs/${viewGlyph[item]}.svg`" alt="" width="18" height="18" class="size-[18px]" />{{ viewName(item) }}<span class="tabular-nums opacity-75">{{ viewCount(item) }}</span></button>
          </div>
          <div class="relative w-full sm:w-52"><label for="lib-sort" class="sr-only">{{ t('តម្រៀប', 'Sort') }}</label><select id="lib-sort" v-model="sort" :class="field"><option value="newest">{{ t('ថ្មីបំផុត', 'Newest first') }}</option><option value="title">{{ t('តាមចំណងជើង', 'By title') }}</option></select><ChevronDown class="pointer-events-none absolute right-4 top-3.5 size-5 text-(color:--d-muted)" aria-hidden="true" /></div>
        </div>
        <p v-if="failed" role="alert" class="mt-4 text-[15px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]">{{ failed }}</p>

        <div v-if="!shown.length" class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-none>
          <p class="text-balance text-lg leading-relaxed text-(color:--d-ink)">{{ view === 'saved' && !viewCount('saved') && !find ? t('អ្នកមិនទាន់រក្សាទុកអ្វីទេ', 'You have not saved anything yet') : view === 'downloaded' && !find ? t('អ្នកមិនទាន់ទាញយកអ្វីទេ', 'You have not downloaded anything yet') : t('រកមិនឃើញអ្វីត្រូវនឹងតម្រងនេះទេ', 'Nothing fits this search') }}</p>
          <button v-if="filtered" type="button" class="dash-outline mt-5 h-11 cursor-pointer px-5 text-sm" data-clear @click="clear"><X class="size-4" aria-hidden="true" />{{ t('បង្ហាញទាំងអស់', 'Show everything') }}</button>
        </div>
        <template v-else>
          <section v-if="files.length" class="mt-7">
            <h2 v-if="videos.length" class="mb-4 text-[20px] font-normal leading-relaxed text-(color:--d-ink)">{{ t('សៀវភៅ និងឯកសារ', 'Books and files') }}</h2>
            <ul class="grid grid-cols-2 gap-x-4 gap-y-7 sm:grid-cols-3 sm:gap-x-6 lg:grid-cols-4 xl:grid-cols-6" data-items>
              <li v-for="row in files.slice(0, limit.files)" :key="row.key" class="relative min-w-0">
                <button type="button" class="item block w-full cursor-pointer text-left" :title="titleOf(row)" :data-item="row.key" @click="openKey = row.key">
                  <ItemCover :cover="row.cover" :title="titleOf(row)" :category="row.category" :format="row.format" class="book nav-motion" />
                  <span class="item-title mt-3 block truncate text-[15px] font-medium leading-relaxed text-(color:--d-ink)"><span v-if="isNew(row)" class="mr-1.5 text-[13px] text-(color:--d-accent)">{{ t('ថ្មី', 'New') }}</span>{{ titleOf(row) }}</span>
                  <span v-if="row.course" class="mt-1 flex min-w-0 items-center gap-2 text-[13px] leading-relaxed text-(color:--d-muted)"><PersonAvatar :name="row.author" :src="row.course.teacher_photo" class="teacher size-6" /><span class="truncate">{{ authorOf(row) || titleOf(row.course) }}</span></span>
                  <span v-else class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ authorOf(row) || nameOf(programs.get(row.program ?? 0)) || categoryName(row.category) }}</span>
                </button>
                <button type="button" class="save" :class="row.saved && 'is-saved'" :aria-pressed="row.saved" :aria-label="t(`រក្សាទុក ${titleOf(row)}`, `Save ${titleOf(row)}`)" :data-save="row.key" @click="save(row)"><Bookmark class="size-[18px]" :fill="row.saved ? 'currentColor' : 'none'" aria-hidden="true" /></button>
              </li>
            </ul>
            <button v-if="files.length > limit.files" type="button" class="dash-outline mt-8 h-11 cursor-pointer px-5 text-sm" @click="limit.files += STEP">{{ t(`បង្ហាញបន្ថែម (នៅសល់ ${files.length - limit.files})`, `Show more (${files.length - limit.files} left)`) }}</button>
          </section>

          <section v-if="videos.length" class="mt-7" :class="files.length && 'mt-12!'">
            <h2 v-if="files.length" class="mb-4 text-[20px] font-normal leading-relaxed text-(color:--d-ink)">{{ t('វីដេអូមេរៀន', 'Lesson videos') }}</h2>
            <ul class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" data-items>
              <li v-for="row in videos.slice(0, limit.videos)" :key="row.key" class="relative min-w-0">
                <button type="button" class="item edge-light relative block w-full cursor-pointer overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel) text-left" :style="{ '--edge': categoryColour.video }" :title="titleOf(row)" :data-item="row.key" @click="openKey = row.key">
                  <VideoCover :item="row" :program="nameOf(programs.get(row.program ?? 0))" />
                  <span class="flex items-center gap-3 p-4">
                    <PersonAvatar :name="row.author" :src="row.course?.teacher_photo" class="teacher size-11" />
                    <span class="min-w-0 flex-1">
                      <span class="edge-title block truncate text-[16px] font-medium leading-relaxed text-(color:--d-ink)"><span v-if="isNew(row)" class="mr-1.5 text-[13px] text-(color:--d-accent)">{{ t('ថ្មី', 'New') }}</span>{{ titleOf(row) }}</span>
                      <span class="block truncate text-[14px] leading-relaxed text-(color:--d-muted)">{{ authorOf(row) || (row.course && titleOf(row.course)) }}</span>
                    </span>
                  </span>
                </button>
                <button type="button" class="save" :class="row.saved && 'is-saved'" :aria-pressed="row.saved" :aria-label="t(`រក្សាទុក ${titleOf(row)}`, `Save ${titleOf(row)}`)" :data-save="row.key" @click="save(row)"><Bookmark class="size-[18px]" :fill="row.saved ? 'currentColor' : 'none'" aria-hidden="true" /></button>
              </li>
            </ul>
            <button v-if="videos.length > limit.videos" type="button" class="dash-outline mt-8 h-11 cursor-pointer px-5 text-sm" @click="limit.videos += STEP">{{ t(`បង្ហាញបន្ថែម (នៅសល់ ${videos.length - limit.videos})`, `Show more (${videos.length - limit.videos} left)`) }}</button>
          </section>
        </template>
      </template>
    </div>
    <ItemDialog :item="opened" :videos="sameCourse" :program="programs.get(opened?.program ?? 0)" :subject="subjects.get(opened?.subject ?? 0)" @close="openKey = ''" @open="openKey = $event.key" @save="save" @opened="markOpened" @downloaded="markDownloaded" @reading="reading = $event" />
  </StudentLayout>
</template>

<style scoped>
.is-on { border-color: var(--edge); background: color-mix(in srgb, var(--edge) 10%, var(--d-panel)); }
.book { box-shadow: 0 1px 2px #0003, 0 8px 20px #00000026; transition: transform .22s ease-out; }
.teacher:not(img) { background: #2f6fe0; border-color: transparent; color: #fff; font-size: 18px; font-weight: 500; }
.teacher.size-6:not(img) { font-size: 11px; }
.save { position: absolute; top: 10px; right: 10px; z-index: 4; display: grid; width: 40px; height: 40px; place-items: center; border-radius: 999px; background: #16181d; color: #fff; cursor: pointer; }
.save.is-saved { color: #ffb547; }
@media (hover: hover) {
  .item:hover .book { transform: translateY(-5px); }
  .item:hover :deep(.play) { transform: scale(1.1); }
}
</style>
