<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Check, LoaderCircle, Plus, X } from 'lucide-vue-next'
import { useDialog } from '@/composables/useDialog'
import ItemCover from './ItemCover.vue'
import { nameOf, t, type Subject } from './library'
import type { OpenBook } from './types'

// Free textbooks for the subjects taught here. Each is fetched from its publisher into the library.
const props = defineProps<{ books: OpenBook[]; subjects: Subject[] }>()
const isOpen = ref(false)
const panel = ref<HTMLElement | null>(null)
const busy = ref('') // key of the book being fetched
const failed = ref<Record<string, string>>({})
const stopping = ref(false)
const close = () => { stopping.value = true; isOpen.value = false }
useDialog(isOpen, panel, close)
defineExpose({ open: () => { failed.value = {}; isOpen.value = true } })

const missing = computed(() => props.books.filter(book => !book.added))
const total = computed(() => Math.ceil(missing.value.reduce((sum, book) => sum + book.size, 0)))
const subject = (book: OpenBook) => nameOf(props.subjects.find(row => row.name === book.subject))
const refresh = () => new Promise<void>(done => router.reload({ only: ['items', 'openBooks'], onFinish: () => done() }))

const fetchBook = async (book: OpenBook) => {
  delete failed.value[book.key]
  try {
    const response = await fetch(`/admin/content/open-books/${book.key}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '', Accept: 'application/json' },
    })
    if (!response.ok) throw new Error((await response.json().catch(() => null))?.message)
    await refresh()
  } catch (error) {
    failed.value[book.key] = (error as Error).message || t('ដាក់ចូលមិនបាន។ សូមសាកម្តងទៀត។', 'It could not be added. Please try again.')
  }
}
// One after another, so the server is never asked for several large files at once.
const add = async (books: OpenBook[]) => {
  if (busy.value) return
  stopping.value = false
  for (const book of books) {
    if (stopping.value) break
    busy.value = book.key
    await fetchBook(book)
  }
  busy.value = ''
}
</script>

<template>
  <div v-if="isOpen" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no" @click.self="close">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="open-books" class="flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:max-w-[860px] sm:rounded-[22px]">
      <div class="flex items-center gap-3.5 border-b border-(--d-line) py-3.5 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <img :src="'/images/glyphs/library.svg'" alt="" width="36" height="36" class="size-9 shrink-0" />
        <h2 id="open-books" class="min-w-0 flex-1 truncate text-lg font-medium leading-relaxed">{{ t('សៀវភៅឥតគិតថ្លៃ', 'Free textbooks') }}</h2>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="close"><X class="size-5" aria-hidden="true" /></button>
      </div>

      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 sm:px-7">
        <p class="pt-5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អ្នកនិពន្ធអនុញ្ញាតឲ្យចែកសៀវភៅទាំងនេះដោយឥតគិតថ្លៃ។ កុំយកទៅលក់។', 'Their authors let anyone share these books free of charge. They may not be sold.') }}</p>
        <ul class="divide-y divide-(--d-line)">
          <li v-for="book in books" :key="book.key" class="flex items-center gap-4 py-4" :data-book="book.key" :data-added="book.added">
            <ItemCover :cover="book.cover" category="book" format="pdf" small class="w-14 shrink-0 border border-(--d-line)" />
            <div class="min-w-0 flex-1">
              <p class="truncate text-[15px] font-medium leading-relaxed" :title="book.title">{{ book.title }}</p>
              <p class="truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [book.author, subject(book)].filter(Boolean).join(' · ') }}</p>
              <p class="truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ book.licence }} · {{ book.size.toFixed(1) }} MB · <a :href="book.site" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2 hover:text-(color:--d-ink)">{{ t('ប្រភព', 'Source') }}</a></p>
              <p v-if="failed[book.key]" role="alert" class="text-[13px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]">{{ failed[book.key] }}</p>
            </div>
            <span v-if="book.added" class="inline-flex shrink-0 items-center gap-1.5 text-[14px] text-(color:--d-done)"><Check class="size-4" aria-hidden="true" />{{ t('មានហើយ', 'Added') }}</span>
            <span v-else-if="busy === book.key" class="inline-flex shrink-0 items-center gap-2 text-[14px] text-(color:--d-muted)" role="status"><LoaderCircle class="size-4 animate-spin" aria-hidden="true" />{{ t('កំពុងដាក់', 'Adding') }}</span>
            <button v-else type="button" class="dash-outline h-11 shrink-0 cursor-pointer px-4 text-sm" :disabled="!!busy" :aria-label="t(`ដាក់ចូល ${book.title}`, `Add ${book.title}`)" :data-add-book="book.key" @click="add([book])"><Plus class="size-4" aria-hidden="true" />{{ t('ដាក់ចូល', 'Add') }}</button>
          </li>
        </ul>
      </div>

      <div v-if="missing.length" class="border-t border-(--d-line) px-5 py-4 sm:px-7">
        <button type="button" class="dash-solid h-12 w-full cursor-pointer px-5 text-[15px]" :disabled="!!busy" data-add-all @click="add(missing.slice())"><LoaderCircle v-if="busy" class="size-[18px] animate-spin" aria-hidden="true" /><Plus v-else class="size-[18px]" aria-hidden="true" />{{ busy ? t(`កំពុងដាក់ចូល នៅសល់ ${missing.length} ក្បាល`, `Adding, ${missing.length} left`) : t(`ដាក់ចូលទាំងអស់ ${missing.length} ក្បាល (${total} MB)`, `Add all ${missing.length} (${total} MB)`) }}</button>
      </div>
    </div>
  </div>
</template>
