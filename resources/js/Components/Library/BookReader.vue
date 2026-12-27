<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
import { ChevronLeft, ChevronRight, ExternalLink, Minus, Plus } from 'lucide-vue-next'
import { getDocument, PDFWorker, TextLayer, type PDFDocumentProxy } from 'pdfjs-dist/legacy/build/pdf.mjs'
// As a ?worker it is built to a .js file; servers do not always know the type of .mjs.
import Worker from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?worker'
import FilePreview from '@/Components/Common/FilePreview.vue'
import { t } from './library'

// A PDF as an open book: two pages side by side on a wide screen, one on a phone.
// The page where the reader stopped is remembered on this device.
const props = defineProps<{ url: string; name: string; bookKey: string; size?: string | null }>()
const PLACE = `spi_book_${props.bookKey}`
const ZOOMS = [1, 1.25, 1.5, 2, 2.5]
const PAPERS = [
  { key: 'white', name: () => t('ក្រដាសស', 'White paper'), colour: '#ffffff' },
  { key: 'warm', name: () => t('ក្រដាសលឿង ស្រួលភ្នែក', 'Warm paper, easy on the eyes'), colour: '#f3e3c3' },
  { key: 'night', name: () => t('ក្រដាសងងឹត', 'Dark paper'), colour: '#22252c' },
]
const recall = (key: string) => { try { return localStorage.getItem(key) } catch { return null } }
const remember = (key: string, value: string) => { try { localStorage.setItem(key, value) } catch { /* private window */ } }

const state = ref<'opening' | 'open' | 'failed'>('opening')
const loaded = ref(0)
const book = shallowRef<PDFDocumentProxy | null>(null)
const count = computed(() => book.value?.numPages ?? 0)
const ratio = ref(0.707) // width of a page for a height of 1
const page = ref(1)
const picked = ref(1) // where the slider is while it is being moved
const zoom = ref(0)
const paper = ref(PAPERS.some(p => p.key === recall('spi_book_paper')) ? recall('spi_book_paper')! : 'white')
watch(paper, value => remember('spi_book_paper', value))

const stage = ref<HTMLElement | null>(null)
const room = ref({ width: 0, height: 0 })
const two = computed(() => room.value.width >= 900 && ratio.value < 1 && count.value > 2)
// The first page is the cover and lies alone, as in a printed book.
const visible = computed(() => {
  if (!two.value) return [page.value]
  if (page.value === 1) return [1]
  const left = page.value - (page.value % 2)
  return left < count.value ? [left, left + 1] : [left]
})
const box = computed(() => {
  const { width, height } = room.value
  const across = (width - (width < 640 ? 24 : 64)) / (two.value ? 2 : 1)
  // A whole page fits on a wide screen; on a phone it takes the full width, to stay readable.
  const fit = width < 640 ? across : Math.min(across, (height - 32) * ratio.value)
  const w = Math.max(160, Math.floor(fit * ZOOMS[zoom.value]))
  return { w, h: Math.round(w / ratio.value) }
})

const turn = ref<'' | 'next' | 'back'>('')
const go = (to: number) => {
  const next = Math.min(Math.max(1, to), count.value)
  if (visible.value.includes(next) && next !== page.value) { page.value = next; return }
  if (next === page.value) return
  turn.value = next > page.value ? 'next' : 'back'
  page.value = next
  stage.value?.scrollTo(0, 0)
}
const first = computed(() => visible.value[0] <= 1)
const last = computed(() => visible.value[visible.value.length - 1] >= count.value)
const forward = () => { if (!last.value) go(visible.value[visible.value.length - 1] + 1) }
const back = () => { if (!first.value) go(visible.value[0] - 1) }
watch(page, value => { picked.value = value; remember(PLACE, String(value)) })
const shown = computed(() => visible.value.join('–'))

// ---- Drawing
const leaves = new Map<number, HTMLElement>()
const leaf = (n: number) => (el: unknown) => { if (el) leaves.set(n, el as HTMLElement); else leaves.delete(n) }
interface Drawn { canvas: HTMLCanvasElement; ready: Promise<void> }
const drawn = new Map<string, Drawn>()
let drawing = 0
const draw = (n: number) => {
  const { w } = box.value
  const key = `${n}@${w}`
  const kept = drawn.get(key)
  if (kept) { drawn.delete(key); drawn.set(key, kept); return kept }
  const canvas = document.createElement('canvas')
  const ready = (async () => {
    const sheet = await book.value!.getPage(n)
    const size = sheet.getViewport({ scale: 1 })
    const scale = Math.min(box.value.w / size.width, box.value.h / size.height)
    // Sharp on dense screens, but never larger than a phone can hold.
    const sharp = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(12e6 / (size.width * size.height)) / scale)
    const viewport = sheet.getViewport({ scale: scale * sharp })
    canvas.width = Math.floor(viewport.width)
    canvas.height = Math.floor(viewport.height)
    await sheet.render({ canvas, viewport }).promise
  })()
  ready.catch(() => drawn.delete(key))
  drawn.set(key, { canvas, ready })
  if (drawn.size > 8) drawn.delete(drawn.keys().next().value!)
  return drawn.get(key)!
}
// Real text over the picture of the page: it can be selected, copied and read aloud.
const write = async (n: number, holder: HTMLElement, mine: number) => {
  const sheet = await book.value!.getPage(n)
  const size = sheet.getViewport({ scale: 1 })
  const scale = Math.min(box.value.w / size.width, box.value.h / size.height)
  const text = document.createElement('div')
  text.className = 'book-text'
  text.style.setProperty('--total-scale-factor', String(scale))
  await new TextLayer({ textContentSource: await sheet.getTextContent(), container: text, viewport: sheet.getViewport({ scale }) }).render()
  if (mine !== drawing) return
  holder.querySelector('.book-text')?.remove()
  holder.append(text)
}
const paint = async () => {
  if (!book.value || !room.value.width) return
  const mine = ++drawing
  await nextTick()
  const pages = [...visible.value]
  await Promise.all(pages.map(async n => {
    try {
      const { canvas, ready } = draw(n)
      await ready
      const holder = leaves.get(n)?.querySelector<HTMLElement>('[data-sheet]')
      if (mine !== drawing || !holder) return
      const text = holder.querySelector('.book-text')
      holder.replaceChildren(canvas, ...(text ? [text] : []))
      await write(n, holder, mine)
    } catch (error) { console.warn('Page could not be drawn', n, error) }
  }))
  if (mine !== drawing) return
  // The next pages are prepared, so turning is immediate.
  for (const n of [pages[pages.length - 1] + 1, pages[pages.length - 1] + 2]) if (n <= count.value && (two.value || n === pages[0] + 1)) await draw(n).ready.catch(() => {})
}
watch([visible, box, book], paint, { flush: 'post' })

// ---- Keys and swipes
const onKey = (e: KeyboardEvent) => {
  if (state.value !== 'open' || e.ctrlKey || e.metaKey || e.altKey || (e.target as HTMLElement)?.matches?.('input, select, textarea')) return
  const action = ({ ArrowRight: forward, PageDown: forward, ArrowLeft: back, PageUp: back, Home: () => go(1), End: () => go(count.value) } as Record<string, () => void>)[e.key]
  if (!action || (zoom.value && e.key.startsWith('Arrow'))) return
  e.preventDefault()
  action()
}
let from: Touch | null = null
const touchStart = (e: TouchEvent) => { from = e.touches.length === 1 && !zoom.value ? e.touches[0] : null }
const touchEnd = (e: TouchEvent) => {
  if (!from) return
  const x = e.changedTouches[0].clientX - from.clientX
  const y = e.changedTouches[0].clientY - from.clientY
  from = null
  if (Math.abs(x) > 50 && Math.abs(x) > Math.abs(y) * 1.5) (x < 0 ? forward : back)()
}

let watcher: ResizeObserver | null = null
let gone = false
let worker: PDFWorker | null = null
let task: ReturnType<typeof getDocument> | null = null
onMounted(async () => {
  window.addEventListener('keydown', onKey)
  watcher = new ResizeObserver(([entry]) => { room.value = { width: Math.round(entry.contentRect.width), height: Math.round(entry.contentRect.height) } })
  watcher.observe(stage.value!)
  try {
    worker = new PDFWorker({ port: new Worker() as unknown as null })
    task = getDocument({ url: props.url, worker, wasmUrl: '/vendor/pdfjs/wasm/', standardFontDataUrl: '/vendor/pdfjs/fonts/' })
    task.onProgress = ({ loaded: bytes }: { loaded: number }) => { loaded.value = bytes }
    const doc = await task.promise
    const size = (await doc.getPage(1)).getViewport({ scale: 1 })
    if (gone) return
    ratio.value = size.width / size.height
    page.value = picked.value = Math.min(Math.max(1, Number(recall(PLACE)) || 1), doc.numPages)
    book.value = doc
    state.value = 'open'
  } catch (error) {
    if (!gone) { console.warn('Book could not be opened', error); state.value = 'failed' }
  }
})
onBeforeUnmount(() => {
  gone = true
  drawing++
  window.removeEventListener('keydown', onKey)
  watcher?.disconnect()
  task?.destroy().catch(() => {}).finally(() => worker?.destroy())
})
const round = 'grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-ink) transition-colors hover:bg-(--d-raised) disabled:cursor-default disabled:opacity-35'
</script>

<template>
  <div class="flex h-full min-h-0 flex-col" :data-book="state">
    <div class="relative min-h-0 flex-1 bg-(--d-canvas)">
      <div ref="stage" class="custom-scrollbar size-full overflow-auto" tabindex="-1" data-stage @touchstart.passive="touchStart" @touchend.passive="touchEnd">
        <FilePreview v-if="state === 'failed'" :name="name" :url="url" class="m-3 sm:m-5" />
        <div v-else-if="state === 'opening'" class="grid size-full place-items-center px-6 text-center" role="status">
          <div><img :src="'/images/glyphs/book.svg'" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-4 text-[15px] leading-relaxed">{{ t('កំពុងបើកសៀវភៅ…', 'Opening the book…') }}</p><p v-if="loaded" class="text-[13px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ (loaded / 1048576).toFixed(1) }} MB<template v-if="size"> / {{ size }}</template></p></div>
        </div>
        <div v-else class="flex min-h-full w-fit min-w-full items-center justify-center p-3 sm:p-4">
          <div class="book flex" :class="[`is-${paper}`, visible.length > 1 && 'is-open']" :style="{ '--w': `${box.w}px`, '--h': `${box.h}px` }">
            <div v-for="(n, side) in visible" :key="n" :ref="leaf(n)" class="leaf nav-motion" :class="[visible.length > 1 && (side ? 'is-right' : 'is-left'), turn && `turn-${turn}`]" role="group" :aria-label="t(`ទំព័រ ${n}`, `Page ${n}`)" :data-leaf="n"><div class="sheet" data-sheet></div></div>
          </div>
        </div>
      </div>
      <template v-if="state === 'open'">
        <button type="button" class="side left-3" :disabled="first" :aria-label="t('ទំព័រមុន', 'Previous page')" data-prev @click="back"><ChevronLeft class="size-6" aria-hidden="true" /></button>
        <button type="button" class="side right-3" :disabled="last" :aria-label="t('ទំព័របន្ទាប់', 'Next page')" data-next @click="forward"><ChevronRight class="size-6" aria-hidden="true" /></button>
      </template>
    </div>

    <div v-if="state === 'open'" class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 border-t border-(--d-line) px-3 py-2 sm:flex-nowrap sm:px-5">
      <div class="flex w-full min-w-0 items-center gap-2 sm:flex-1">
        <button type="button" :class="[round, 'sm:hidden']" :disabled="first" :aria-label="t('ទំព័រមុន', 'Previous page')" @click="back"><ChevronLeft class="size-5" aria-hidden="true" /></button>
        <input v-model.number="picked" type="range" min="1" :max="count" step="1" class="h-11 min-w-0 flex-1 cursor-pointer accent-(--d-accent)" :aria-label="t('ទៅទំព័រ', 'Go to page')" :aria-valuetext="t(`ទំព័រ ${picked} នៃ ${count}`, `Page ${picked} of ${count}`)" data-slider @change="go(picked)" />
        <span class="min-w-20 whitespace-nowrap text-center text-[14px] tabular-nums" aria-live="polite" data-place>{{ picked === page ? shown : picked }} / {{ count }}</span>
        <button type="button" :class="[round, 'sm:hidden']" :disabled="last" :aria-label="t('ទំព័របន្ទាប់', 'Next page')" @click="forward"><ChevronRight class="size-5" aria-hidden="true" /></button>
      </div>
      <div class="flex items-center gap-1" role="group" :aria-label="t('ពណ៌ក្រដាស', 'Paper colour')">
        <button v-for="p in PAPERS" :key="p.key" type="button" class="grid size-11 cursor-pointer place-items-center rounded-full" :aria-pressed="paper === p.key" :aria-label="p.name()" :title="p.name()" :data-paper="p.key" @click="paper = p.key"><span class="size-6 rounded-full border border-(--d-line-strong)" :class="paper === p.key && 'outline-2 outline-offset-2 outline-(--d-accent)'" :style="{ background: p.colour }"></span></button>
      </div>
      <div class="flex items-center">
        <button type="button" :class="round" :disabled="!zoom" :aria-label="t('បង្រួម', 'Zoom out')" data-smaller @click="zoom--"><Minus class="size-5" aria-hidden="true" /></button>
        <span class="w-12 text-center text-[14px] tabular-nums">{{ ZOOMS[zoom] * 100 }}%</span>
        <button type="button" :class="round" :disabled="zoom === ZOOMS.length - 1" :aria-label="t('ពង្រីក', 'Zoom in')" data-larger @click="zoom++"><Plus class="size-5" aria-hidden="true" /></button>
        <a :href="url" target="_blank" rel="noopener" :class="round" :aria-label="t('បើកក្នុងផ្ទាំងថ្មី', 'Open in a new tab')" :title="t('បើកក្នុងផ្ទាំងថ្មី', 'Open in a new tab')"><ExternalLink class="size-[18px]" aria-hidden="true" /></a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.book { perspective: 2400px; border-radius: 4px; box-shadow: 0 1px 2px #0003, 0 12px 32px #00000038; }
.leaf { position: relative; width: var(--w); height: var(--h); background: #fff; border-radius: 4px; overflow: hidden; }
.leaf.is-left { border-radius: 4px 0 0 4px; transform-origin: right; }
.leaf.is-right { border-radius: 0 4px 4px 0; transform-origin: left; }
/* The fold between two open pages. */
.leaf:is(.is-left, .is-right)::after { content: ''; position: absolute; inset-block: 0; width: 7%; pointer-events: none; }
.leaf.is-left::after { right: 0; background: linear-gradient(to left, #00000020, transparent); }
.leaf.is-right::after { left: 0; background: linear-gradient(to right, #00000020, transparent); }
.sheet { position: absolute; inset: 0; display: grid; place-items: center; }
.sheet :deep(canvas) { max-width: 100%; max-height: 100%; width: 100%; height: 100%; object-fit: contain; }
.is-warm .leaf { background: #f6e8cd; }
.is-warm .sheet :deep(canvas) { mix-blend-mode: multiply; }
.is-night .leaf { background: #1b1d22; }
.is-night .sheet :deep(canvas) { filter: invert(.88) hue-rotate(180deg); }

/* The page that lands turns over the fold; a single page slides in. */
.turn-next:not(.is-right) { animation: land-left .32s ease-out; }
.turn-back:not(.is-left) { animation: land-right .32s ease-out; }
.turn-next:not(.is-left, .is-right) { animation-name: slide-left; }
.turn-back:not(.is-left, .is-right) { animation-name: slide-right; }
@keyframes land-left { from { transform: rotateY(88deg); } }
@keyframes land-right { from { transform: rotateY(-88deg); } }
@keyframes slide-left { from { transform: translateX(28px); opacity: .4; } }
@keyframes slide-right { from { transform: translateX(-28px); opacity: .4; } }

.side { position: absolute; top: 50%; display: none; width: 48px; height: 48px; margin-top: -24px; place-items: center; border-radius: 999px; border: 1px solid var(--d-line-strong); background: var(--d-panel); color: var(--d-ink); cursor: pointer; }
.side:hover { border-color: var(--d-ink); }
.side:disabled { opacity: 0; pointer-events: none; }
@media (min-width: 640px) { .side { display: grid; } }

/* From the PDF.js viewer: places the text exactly over the page. */
.sheet :deep(.book-text) {
  --min-font-size: 1;
  --text-scale-factor: calc(var(--total-scale-factor) * var(--min-font-size));
  --min-font-size-inv: calc(1 / var(--min-font-size));
  position: absolute; margin: auto; inset: 0; overflow: clip; line-height: 1; letter-spacing: normal; text-align: initial; text-size-adjust: none; transform-origin: 0 0;
}
.sheet :deep(.book-text :is(span, br)) { position: absolute; color: transparent; white-space: pre; cursor: text; transform-origin: 0 0; }
.sheet :deep(.book-text > :not(.markedContent)), .sheet :deep(.book-text .markedContent span:not(.markedContent)) {
  --font-height: 0; --scale-x: 1; --rotate: 0deg;
  font-size: calc(var(--text-scale-factor) * var(--font-height));
  transform: rotate(var(--rotate)) scaleX(var(--scale-x)) scale(var(--min-font-size-inv));
}
.sheet :deep(.book-text .markedContent) { display: contents; }
.sheet :deep(.book-text ::selection) { background: #3d8bff59; }
</style>
