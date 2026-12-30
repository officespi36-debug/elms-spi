<script setup lang="ts">
// A drawing in an answer: a figure the AI writes as SVG, shown while it is being drawn, or a finished picture.
// An SVG is only ever shown inside <img>, where it can run nothing and load nothing.
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue'
import { CodeXml, Download, Image as ImageIcon, LoaderCircle, Maximize2, RotateCcw, X } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'
import { request } from '@/lab/api'
import CodeBlock from './CodeBlock.vue'
import { cutFigure, forReading, traceFigure } from './figure'

const props = defineProps<{ svg?: string; picture?: string; live?: boolean; /** The part of the picture to show: top, left, bottom, right, from 0 to 1000; then its corners and lines when they are known. */ box?: string }>()
const shown = ref(props.box ? '' : props.picture ?? '')
const failed = ref(false)
const code = ref(false)

// The browser's own reader closes what is still open, so a half-written drawing can be shown too.
const toPicture = (text: string) => {
  const svg = new DOMParser().parseFromString(text, 'text/html').querySelector('svg')
  if (!svg || !svg.querySelector('rect,path,circle,ellipse,line,polygon,polyline,text')) return ''
  svg.querySelectorAll('script,foreignObject').forEach(node => node.remove())
  const [, , width, height] = (svg.getAttribute('viewBox') ?? '').split(/[\s,]+/).map(Number)
  svg.setAttribute('width', String(width || 800))
  svg.setAttribute('height', String(height || 560))
  return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(new XMLSerializer().serializeToString(svg))}`
}
let timer = 0
let turn = 0
const show = () => {
  timer = 0
  const next = toPicture(props.svg ?? '')
  if (!next) { failed.value = !props.live; return }
  // Swapped only when it can be drawn, so nothing blinks.
  const mine = ++turn
  const image = new Image()
  image.onload = () => { if (mine === turn) { shown.value = next; failed.value = false } }
  image.onerror = () => { if (mine === turn && !props.live) failed.value = !shown.value }
  image.src = next
}
watch(() => [props.svg, props.live] as const, () => { if (props.svg === undefined) return; if (!props.live) { window.clearTimeout(timer); show() } else if (!timer) timer = window.setTimeout(show, 260) }, { immediate: true })
onBeforeUnmount(() => { window.clearTimeout(timer); turn++ })

// A figure of a photographed page is cut out of the photo here and cleaned at once. A figure of plain lines is then drawn
// sharp: its corners and lines are found in the photo, and the AI reads the letters.
const original = ref('')
const nice = ref('')
const asPhoto = ref(false)
let gone = false
onBeforeUnmount(() => { gone = true })
const offer = (made: string) => { nice.value = made; if (!asPhoto.value) shown.value = made }
const swap = () => { asPhoto.value = !asPhoto.value; shown.value = asPhoto.value ? original.value : nice.value }
const sharpen = async (image: HTMLImageElement, place: string, box: number[], known?: string) => {
  if (known) { const made = known === '-' ? undefined : traceFigure(image, box, known)?.draw(); if (made) offer(made.picture); return }
  const traced = props.live ? undefined : traceFigure(image, box)
  if (!traced) return
  const address = props.picture!.replace(/\/picture(\?.*)?$/, '/figure')
  const asked = { box: place, sheet: traced.sheet(), picture: forReading(image, box), corners: traced.corners }
  // The quick AI first; the careful one has few calls a day and looks only when a letter was not read.
  for (const careful of [false, true]) {
    const { letters, plain } = await request<{ letters: string[] | null; plain: boolean }>(address, 'POST', { ...asked, careful })
    if (gone || !letters) return
    const made = plain ? traced.draw(letters) : undefined
    if (made) offer(made.picture)
    if (made || !plain || careful) { await request(address, 'POST', { box: place, shape: made?.shape ?? '-' }); return }
  }
}
const cut = async (address: string) => {
  const [place, known] = (props.box ?? '').split(';')
  const box = place.split(' ').map(Number)
  const image = new Image()
  image.src = address
  try {
    await image.decode()
    const { plain, clean } = cutFigure(image, box)
    original.value = plain
    shown.value = plain
    if (clean) offer(clean)
  } catch { failed.value = true; return }
  // Without an answer the cleaned photo stays; it is asked again the next time the chat is opened.
  try { await sharpen(image, place, box, known) } catch { /* the figure is already there */ }
}
if (props.box && props.picture) void cut(props.picture)

const tries = ref(0)
const again = () => { failed.value = false; tries.value++; const address = `${props.picture}?again=${tries.value}`; if (props.box) void cut(address); else shown.value = address }
const title = computed(() => (props.svg ? /<title[^>]*>([^<]{1,120})<\/title>/.exec(props.svg)?.[1].trim() : '') || (props.svg ? t('រូបគំនូស', 'Figure') : t('រូបភាព', 'Picture')))
const save = async () => {
  const link = document.createElement('a')
  link.download = props.picture && !nice.value ? 'picture.jpg' : 'figure.png'
  link.href = shown.value
  if (props.svg) {
    // A PNG opens everywhere; twice the size keeps lines and words sharp in a report.
    const image = new Image()
    image.src = shown.value
    await image.decode()
    const canvas = document.createElement('canvas')
    canvas.width = image.width * 2
    canvas.height = image.height * 2
    canvas.getContext('2d')!.drawImage(image, 0, 0, canvas.width, canvas.height)
    link.href = canvas.toDataURL('image/png')
  }
  link.click()
}
const dialog = useTemplateRef<HTMLDialogElement>('dialog')
const button = 'inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full px-2.5 text-[13.5px] text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)'
</script>

<template>
  <figure class="drawing" :class="[live && 'is-live', box && 'is-cut']" data-drawing @click.stop>
    <CodeBlock v-if="code && svg" :code="svg" language="svg" whole />
    <template v-else>
      <button v-if="shown && !failed" type="button" class="block w-full cursor-zoom-in" :disabled="live" :aria-label="t('មើលរូបឲ្យធំ', 'See it larger')" data-drawing-open @click="dialog?.showModal()"><img :src="shown" :alt="title" class="frame" data-drawing-image @error="picture && (failed = true)" /></button>
      <div v-else-if="failed" class="frame grid place-items-center p-6 text-center text-[14.5px] leading-relaxed text-(color:--d-muted)"><span>{{ picture ? t('មិនអាចបើករូបភាពនេះបានទេ។', 'This picture could not be opened.') : t('រូបនេះគូរមិនចប់។ សូមឲ្យ AI គូរម្តងទៀត។', 'This figure was not finished. Ask the AI to draw it again.') }}<button v-if="picture" type="button" :class="[button, 'mx-auto mt-2']" @click="again"><RotateCcw class="size-4" aria-hidden="true" />{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></span></div>
      <div v-else class="frame grid place-items-center"><LoaderCircle class="nav-motion size-6 animate-spin text-(color:--d-muted)" aria-hidden="true" /></div>
    </template>
    <figcaption v-if="!live" class="mt-1.5 flex flex-wrap items-center gap-0.5">
      <template v-if="shown && !failed">
        <button type="button" :class="button" data-drawing-save @click="save"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក', 'Download') }}</button>
        <button type="button" :class="button" data-drawing-full @click="dialog?.showModal()"><Maximize2 class="size-4" aria-hidden="true" />{{ t('មើលធំ', 'Enlarge') }}</button>
      </template>
      <button v-if="nice && shown && !failed" type="button" :class="button" :aria-pressed="asPhoto" data-drawing-original @click="swap"><ImageIcon class="size-4" aria-hidden="true" />{{ asPhoto ? t('រូបច្បាស់', 'Clear figure') : t('រូបថតដើម', 'Original photo') }}</button>
      <button v-if="svg" type="button" :class="button" :aria-pressed="code" data-drawing-code @click="code = !code"><component :is="code ? ImageIcon : CodeXml" class="size-4" aria-hidden="true" />{{ code ? t('មើលរូប', 'Figure') : t('មើលកូដ', 'Code') }}</button>
    </figcaption>
    <dialog ref="dialog" class="m-auto max-h-none max-w-none bg-transparent p-0 backdrop:bg-black/80" :aria-label="title" @click="dialog?.close()">
      <img v-if="shown" :src="shown" :alt="title" class="max-h-[92dvh] w-auto max-w-[96vw] rounded-[20px] bg-white object-contain" :class="svg ? 'h-[92dvh]' : box && 'w-[min(96vw,1100px)]'" />
      <button type="button" class="fixed right-4 top-4 grid size-11 cursor-pointer place-items-center rounded-full bg-black/60 text-white" :aria-label="t('បិទ', 'Close')"><X class="size-5" aria-hidden="true" /></button>
    </dialog>
  </figure>
</template>

<style scoped>
.drawing { max-width: 720px; }
.is-cut { width: fit-content; max-width: min(100%, 520px); margin: 6px 0 14px; }
.is-cut img.frame { width: auto; min-width: min(280px, 100%); max-height: 420px; object-fit: contain; }
.is-cut div.frame { width: 280px; max-width: 100%; }
.frame { display: block; width: 100%; border: 1px solid var(--d-line); border-radius: 22px; background: #fff; }
div.frame { display: grid; aspect-ratio: 10 / 7; background: var(--d-raised); }
</style>
