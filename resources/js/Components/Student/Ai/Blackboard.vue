<script setup lang="ts">
// One worked exercise, plain on the page as the rest of the answer. All of it can be read at once; "Teacher explains"
// writes it line by line, and the hand points at what each step changes.
// The movement only starts when the student asks for it, so it also runs where Windows animations are off.
import { computed, inject, nextTick, onBeforeUnmount, ref, watch, type ComputedRef } from 'vue'
import { ChevronLeft, ChevronRight, CircleCheckBig, Pause, Play, Split, X } from 'lucide-vue-next'
import { rough } from './math'
import { t } from '@/Components/Student/Lab/work'

const props = defineProps<{ html: string; live?: boolean }>()

interface Block { way: number; no: number; kind: 'way' | 'step' | 'given' | 'find' | 'part' | 'answer' | 'check' | 'text'; label: string; text: string; why: string; sums: string[] }
const STEP = /^(?:ជំហានទី|Step \d)/
const KINDS: [RegExp, Block['kind']][] = [[/^(?:របៀបទី|Method \d)/, 'way'], [STEP, 'step'], [/^(?:គេឲ្យ|គេឱ្យ|Given)/, 'given'], [/^(?:រក|Find)/, 'find'], [/^(?:ផ្ទៀងផ្ទាត់|Check)/, 'check']]

// The parts of the answer's own safe HTML.
const board = computed(() => {
  const blocks: Block[] = []
  let title = ''
  let [ways, current] = [0, 0] // what is given, the answer and the check belong to every way
  if (typeof DOMParser === 'undefined') return { title, blocks }
  const box = new DOMParser().parseFromString(props.html, 'text/html').body
  const add = (kind: Block['kind'], text = '') => {
    if (kind === 'way') current = ++ways
    if (kind === 'answer' || kind === 'check') current = 0
    const way = kind === 'given' || kind === 'find' ? 0 : current
    const no = kind === 'step' ? blocks.filter(block => block.kind === 'step' && block.way === way).length + 1 : 0
    const block: Block = { way, no, kind, label: '', text, why: '', sums: [] }
    blocks.push(block)
    return block
  }
  for (const node of Array.from(box.children)) {
    if (/^H[1-4]$/.test(node.tagName) && !title) { title = node.innerHTML; continue }
    if (node.tagName === 'HR') continue
    if (node.tagName === 'BLOCKQUOTE') { add('answer', node.innerHTML); continue }
    if (node.tagName !== 'P') { add('text', node.outerHTML); continue }
    const first = node.firstChild
    const bold = first instanceof Element && first.tagName === 'STRONG' ? first : null
    const kind = bold ? KINDS.find(([test]) => test.test(bold.textContent ?? ''))?.[1] : undefined
    if (bold && !kind && node.childNodes.length === 1) { add('part', bold.innerHTML); continue }
    // The reason or the formula of a step may stand in a paragraph of its own.
    const open = blocks[blocks.length - 1]
    const loose = !bold && open?.kind === 'step' && Array.from(node.childNodes).every(child => (child instanceof Element ? /^(?:EM|BR)$/.test(child.tagName) || child.matches('.math[data-display]') : !child.textContent?.trim()))
    // What is said about a way stands under its name.
    const said = !bold && open?.kind === 'way' && !node.querySelector('[data-display]')
    if (said) { open.why += (open.why ? '<br>' : '') + (node.childElementCount === 1 && node.firstElementChild!.tagName === 'EM' && node.childNodes.length === 1 ? node.firstElementChild!.innerHTML : node.innerHTML); continue }
    const block = loose ? open : add(kind ?? 'text')
    if (bold && kind) block.label = (bold.textContent ?? '').replace(/[៖:]\s*$/, '')
    for (const child of Array.from(node.childNodes)) {
      if (child === bold && kind) continue
      if (child instanceof Element && child.matches('.math[data-display]') && kind !== 'check') block.sums.push(child.outerHTML)
      else if (child instanceof Element && child.tagName === 'EM') block.why += child.innerHTML
      else if (child instanceof Element && child.tagName === 'BR') block.text += block.text.trim() && !block.sums.length ? '<br>' : ''
      else block.text += child instanceof Element ? child.outerHTML : (child.textContent ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;')
    }
    block.text = block.text.replace(/^(?:\s|<br>)+|(?:\s|<br>)+$/g, '')
  }
  return { title, blocks }
})
const waiting = computed(() => props.html.includes('class="math"') && !props.html.includes('katex')) // the teacher begins when the formulas are drawn
const ways = computed(() => board.value.blocks.filter(block => block.kind === 'way').map(block => ({ no: block.way, name: block.text, why: block.why, steps: board.value.blocks.filter(row => row.kind === 'step' && row.way === block.way).length })))
const way = ref(1)
const chosen = computed(() => ways.value.find(row => row.no === way.value) ?? ways.value[0])
// One way at a time; while the answer is being written all of it is seen.
const shown = (block: Block) => props.live || (block.kind !== 'way' && (!block.way || block.way === chosen.value?.no))
const steps = computed(() => board.value.blocks.flatMap((block, i) => (block.kind === 'step' && shown(block) ? [i] : [])))
const choose = (no: number) => { stop(); focus.value = null; way.value = no }
// Another way can be asked for where the chat takes questions, not on a shared page.
const asker = inject<ComputedRef<((question: string) => void) | null> | null>('askTeacher', null)
const words = (html: string) => {
  const box = new DOMParser().parseFromString(html, 'text/html').body
  box.querySelectorAll('.math').forEach(math => { math.textContent = rough(math.querySelector('annotation')?.textContent ?? math.textContent ?? '') })
  return (box.textContent ?? '').replace(/\s+/g, ' ').trim()
}
const another = () => asker?.value?.(chosen.value
  ? t(`សូមដោះស្រាយ «${words(board.value.title)}» តាមរបៀបទី ${chosen.value.no}៖ ${words(chosen.value.name)}`, `Solve "${words(board.value.title)}" with method ${chosen.value.no}: ${words(chosen.value.name)}`)
  : t(`«${words(board.value.title)}» មានប៉ុន្មានរបៀបធ្វើ? សូមដោះស្រាយតាមរបៀបទី 1, 2, 3 (បើមាន)`, `How many ways are there to do "${words(board.value.title)}"? Solve it with method 1, 2, 3 (if there are)`))

const slate = ref<HTMLElement | null>(null)
const rows = () => Array.from(slate.value?.querySelectorAll<HTMLElement>('[data-block]') ?? [])
const upTo = ref<number | null>(null) // while it is being written, what comes later is not there yet
const focus = ref<number | null>(null)
const playing = ref(false)
const hand = ref({ x: 0, y: 0, on: false })
const ring = ref<{ x: number; y: number; w: number; h: number } | null>(null)

// The lines of a step's calculation, each as the pieces KaTeX drew it in: left and right of the = sign.
const lines = (row?: HTMLElement): HTMLElement[][] => Array.from(row?.querySelectorAll<HTMLElement>('.sum .katex-html') ?? []).flatMap(drawn => {
  const columns = Array.from(drawn.querySelectorAll<HTMLElement>('.mtable')).slice(0, 1).flatMap(table => Array.from(table.children).filter(child => /col-align/.test(child.className)))
    .map(column => Array.from(column.querySelector('.vlist')?.children ?? []).map(cell => (cell.lastElementChild ?? cell) as HTMLElement))
  return columns.length ? columns[0].map((_, i) => columns.map(column => column[i]).filter(Boolean)) : [Array.from(drawn.querySelectorAll<HTMLElement>(':scope > .base'))]
})

let turn = 0
let moves: Animation[] = []
const wait = (ms: number) => new Promise<void>(done => setTimeout(done, ms))
const clear = () => {
  moves.forEach(move => move.cancel())
  moves = []
  slate.value?.querySelectorAll<HTMLElement>('[data-off]').forEach(part => { part.style.clipPath = ''; part.style.opacity = ''; part.removeAttribute('data-off') })
}
const stop = () => { turn++; clear(); playing.value = false; upTo.value = null; hand.value.on = false; ring.value = null }
const hide = (part: HTMLElement | SVGElement | null | undefined, how: 'clip' | 'fade') => {
  if (!part) return
  part.setAttribute('data-off', '')
  if (how === 'clip') part.style.clipPath = 'inset(-40px 100% -40px -4px)'
  else part.style.opacity = '0'
}
const show = async (part: HTMLElement | SVGElement | null | undefined, ms: number) => {
  if (!part) return
  const clip = part.style.clipPath !== ''
  const move = part.animate(clip ? [{ clipPath: 'inset(-40px 100% -40px -4px)' }, { clipPath: 'inset(-40px -8px -40px -4px)' }] : [{ opacity: 0 }, { opacity: 1 }], { duration: ms, easing: clip ? 'linear' : 'ease-out' })
  moves.push(move)
  await move.finished.catch(() => {})
  part.style.clipPath = ''
  part.style.opacity = ''
}
const spot = (part: Element) => {
  const [rect, base] = [part.getBoundingClientRect(), slate.value!.getBoundingClientRect()]
  return { x: rect.left - base.left, y: rect.top - base.top, w: rect.width, h: rect.height }
}
// The hand goes to each term the step changes, and a ring is drawn round it.
const point = async (row: HTMLElement, me: number) => {
  const line = lines(row)[0] ?? []
  const marks = line.flatMap(part => Array.from(part.querySelectorAll<HTMLElement>('.mk, .mb, .cancel-lap, .munder'))).filter(mark => !mark.parentElement?.closest('.mk, .mb, .munder')).slice(0, 8)
  for (const mark of marks) {
    if (me !== turn) return
    const at = spot(mark)
    if (!at.w) continue
    const under = mark.matches('.munder') ? mark.querySelector('.mb') : null // below what the bracket becomes, not over it
    const foot = under ? spot(under) : at
    hand.value = { x: at.x + at.w / 2, y: foot.y + foot.h + 3, on: true }
    await wait(320)
    if (me !== turn) return
    ring.value = at
    mark.querySelectorAll<SVGElement>('svg').forEach(svg => { if (svg.hasAttribute('data-off')) void show(svg, 260) })
    await wait(560)
  }
  if (me === turn) ring.value = null
}
const write = async (parts: HTMLElement[], me: number) => {
  for (const part of parts) {
    if (me !== turn) return
    const at = spot(part)
    const ms = Math.min(1100, Math.max(220, at.w * 4))
    hand.value = { x: at.x, y: at.y + at.h * .8, on: true }
    const follow = setInterval(() => { if (me === turn) hand.value.x = Math.min(at.x + at.w, hand.value.x + at.w / (ms / 40)) }, 40)
    await show(part, ms)
    clearInterval(follow)
  }
}
const see = (row: HTMLElement) => row.scrollIntoView({ block: 'center', behavior: 'smooth' })

const play = async () => {
  if (playing.value) { const here = focus.value; stop(); focus.value = here; return }
  const from = focus.value !== null && focus.value < (steps.value[steps.value.length - 1] ?? 0) ? focus.value : 0
  stop()
  const me = turn
  playing.value = true
  for (let i = from; i < board.value.blocks.length; i++) {
    if (!shown(board.value.blocks[i])) continue
    upTo.value = i
    focus.value = i
    await nextTick()
    const row = rows()[i]
    if (!row || me !== turn) break
    const all = lines(row)
    const why = row.querySelector<HTMLElement>('.why')
    all.flat().forEach(part => hide(part, 'clip'))
    row.querySelectorAll<SVGElement>('.sum .cancel-lap svg').forEach(svg => hide(svg, 'clip'))
    hide(why, 'fade')
    see(row)
    await wait(450)
    if (all.length) {
      await write(all[0], me)
      if (me !== turn) return
      void show(why, 350)
      await point(row, me)
      if (me !== turn) return
      await wait(all.length > 1 ? 500 : 900)
      for (const line of all.slice(1)) { if (me !== turn) return; await write(line, me) }
    } else { void show(why, 350) }
    if (me !== turn) return
    if (board.value.blocks[i].kind === 'answer') { hand.value.on = false; ring.value = null }
    await wait(1100)
    if (me !== turn) return
  }
  if (me === turn) { stop(); focus.value = null }
}
const go = async (i: number) => {
  stop()
  focus.value = i
  const me = turn
  await nextTick()
  const row = rows()[i]
  if (!row) return
  see(row)
  await wait(250)
  await point(row, me)
  await wait(600)
  if (me === turn) hand.value.on = false
}
const turnTo = (by: number) => {
  const list = steps.value
  const now = focus.value === null ? -1 : list.findIndex(i => i === focus.value)
  void go(list[Math.min(list.length - 1, Math.max(0, now === -1 ? (by > 0 ? 0 : list.length - 1) : now + by))])
}
const said = computed(() => {
  const no = focus.value === null ? -1 : steps.value.indexOf(focus.value)
  return no < 0 ? t(`${steps.value.length} ជំហាន`, `${steps.value.length} steps`) : t(`ជំហាន ${no + 1} / ${steps.value.length}`, `Step ${no + 1} of ${steps.value.length}`)
})

watch([() => props.html, () => props.live], stop, { flush: 'post' })
onBeforeUnmount(stop)
const close = () => { stop(); focus.value = null }
const figure = (no: number) => t(String(no).replace(/\d/g, d => '០១២៣៤៥៦៧៨៩'[Number(d)]), String(no))
</script>

<template>
  <section class="bb" :class="playing && 'is-playing'" :data-board="steps.length">
    <div ref="slate" class="slate">
      <div class="head">
        <h3 v-if="board.title" class="title" v-html="board.title"></h3>
        <button v-if="steps.length && !live && !waiting" type="button" class="pill" data-teach @click="play"><Pause v-if="playing" aria-hidden="true" /><Play v-else aria-hidden="true" />{{ playing ? t('ឈប់', 'Pause') : t('គ្រូពន្យល់', 'Teacher explains') }}</button>
      </div>
      <slot />
      <div v-if="!live && ways.length" class="ways" data-ways>
        <p class="many">{{ t(`លំហាត់នេះមាន ${ways.length} របៀបធ្វើ`, ways.length === 1 ? 'There is 1 way to do this' : `There are ${ways.length} ways to do this`) }}</p>
        <div class="tabs"><button v-for="row in ways" :key="row.no" type="button" class="pill" :aria-pressed="row.no === chosen?.no" :data-way="row.no" @click="choose(row.no)"><span>{{ figure(row.no) }}.</span><span v-html="row.name"></span></button></div>
        <p v-if="chosen?.why" class="about" v-html="chosen.why"></p>
        <button v-if="chosen && !chosen.steps && asker" type="button" class="pill" data-another @click="another"><Play aria-hidden="true" />{{ t('បង្ហាញជំហានតាមរបៀបនេះ', 'Show the steps this way') }}</button>
      </div>
      <button v-else-if="!live && steps.length && asker" type="button" class="pill is-first" data-another @click="another"><Split aria-hidden="true" />{{ t('មើលរបៀបធ្វើផ្សេងទៀត', 'See other ways to do this') }}</button>
      <div v-for="(block, i) in board.blocks" v-show="shown(block)" :key="i" data-block class="block" :class="[`is-${block.kind}`, focus === i && 'is-on', upTo !== null && i > upTo && 'is-later', focus !== null && focus !== i && (playing || hand.on) && 'is-dim']">
        <template v-if="block.kind === 'step'">
          <p class="what"><button type="button" class="no" :title="t('ចង្អុលជំហាននេះ', 'Point at this step')" :aria-label="`${block.label} · ${t('ចង្អុលជំហាននេះ', 'Point at this step')}`" data-point @click="go(i)">{{ figure(block.no) }}.</button> <span v-html="block.text"></span></p>
          <p v-if="block.why" class="why" v-html="block.why"></p>
          <div v-if="block.sums.length" class="sum"><div v-for="(sum, n) in block.sums" :key="n" v-html="sum"></div></div>
        </template>
        <template v-else-if="block.kind === 'way'"><p class="part">{{ block.label }}៖ <span v-html="block.text"></span></p><p v-if="block.why" class="about" v-html="block.why"></p></template>
        <template v-else-if="block.kind === 'part'"><p class="part" v-html="block.text"></p></template>
        <template v-else-if="block.kind === 'answer'"><CircleCheckBig class="sign" aria-hidden="true" /><div class="words" v-html="block.text"></div></template>
        <div v-else class="words"><strong v-if="block.label" class="name">{{ block.label }}៖ </strong><span v-html="block.text"></span><p v-if="block.why" class="why" v-html="block.why"></p><div v-if="block.sums.length" class="sum"><div v-for="(sum, n) in block.sums" :key="n" v-html="sum"></div></div></div>
      </div>
      <svg v-if="ring" class="circled" :style="{ left: `${ring.x - 9}px`, top: `${ring.y - 7}px`, width: `${ring.w + 18}px`, height: `${ring.h + 14}px` }" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path class="nav-motion" pathLength="100" d="M88 14C70 2 26 1 9 24-5 46 6 88 44 97c34 6 56-18 53-50C95 20 74 6 50 6" /></svg>
      <svg v-show="hand.on" class="hand nav-motion" :style="{ transform: `translate(${hand.x}px, ${hand.y}px)` }" viewBox="0 0 48 58" width="44" height="53" aria-hidden="true" data-hand>
        <path d="M22 41l19-7 5 15-19 8Z" fill="#4F7BFF" /><path d="M20.500 38.500l19.500-7.500 2 5.500L22.500 44Z" fill="#fff" />
        <path d="M4.500 3.500c2.600-1.400 5.200-.3 6.400 2.200l6 13c1.500-1.700 4.700-1.600 6 .5 1.800-1.300 4.700-.8 5.700 1.300 2-1 4.700.1 5.500 2.300l4.200 10.200-17.800 7.400c-4.500-1.800-10-6.800-13-10.800-1.800-2.500.8-5.800 3.700-4.400l3.300 1.700L2.300 9.600C1.200 7.200 2 4.700 4.500 3.500Z" fill="#FFD2A6" stroke="#6B3F1D" stroke-width="1.800" stroke-linejoin="round" />
        <path d="M17 19l3 6.500M22.800 19.600l2.700 5.900M28.600 21l2.300 5" stroke="#6B3F1D" stroke-width="1.600" stroke-linecap="round" />
      </svg>
    </div>
    <!-- Only while a step is being shown: its small round controls float at the end of what is seen. -->
    <div v-if="steps.length && !live && (playing || focus !== null)" class="tools" data-tools>
      <button type="button" class="tool" :title="t('ជំហានមុន', 'Previous step')" :aria-label="t('ជំហានមុន', 'Previous step')" data-step-back @click="turnTo(-1)"><ChevronLeft aria-hidden="true" /></button>
      <span class="count" role="status">{{ said }}</span>
      <button type="button" class="tool" :title="t('ជំហានបន្ទាប់', 'Next step')" :aria-label="t('ជំហានបន្ទាប់', 'Next step')" data-step-next @click="turnTo(1)"><ChevronRight aria-hidden="true" /></button>
      <button type="button" class="tool" :title="playing ? t('ឈប់', 'Pause') : t('ពន្យល់បន្ត', 'Go on')" :aria-label="playing ? t('ឈប់', 'Pause') : t('ពន្យល់បន្ត', 'Go on')" data-hold @click="play"><Pause v-if="playing" aria-hidden="true" /><Play v-else aria-hidden="true" /></button>
      <button type="button" class="tool" :title="t('បិទ', 'Close')" :aria-label="t('បិទ', 'Close')" data-close-tools @click="close"><X aria-hidden="true" /></button>
    </div>
  </section>
</template>

<style>
.bb { --hot: #b45309; --cool: #1d63d8; --cut: #dc2626; --good: #15803d; max-width: 860px; }
.dark .bb { --hot: #f3c74f; --cool: #8ab9ff; --cut: #ff8a75; --good: #6fdc9b; }
.bb .slate { position: relative; }
.answer .bb p { max-width: none; margin: 0; }
.bb .head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 18px; margin-bottom: 10px; }
.answer .bb .title { min-width: 0; margin: 0; font-size: 17px; font-weight: 600; line-height: 1.7; }
.bb .pill { display: inline-flex; min-height: 38px; flex: none; max-width: 100%; cursor: pointer; align-items: center; gap: 7px; border: 1px solid var(--d-line-strong); border-radius: 999px; padding: 5px 16px; font-size: 14px; font-weight: 500; line-height: 1.6; text-align: left; color: var(--d-ink); transition: background-color .15s, border-color .15s; }
.bb .pill:hover { background: var(--d-raised); }
.bb .pill svg { width: 15px; height: 15px; flex: none; color: var(--ai, var(--d-accent)); }
.bb .pill[aria-pressed=true] { border-color: transparent; background: var(--d-raised); }
.bb .pill[aria-pressed=false] { color: var(--d-muted); }
.bb .ways { margin-bottom: 18px; }
.answer .bb .many, .answer .bb .about { font-size: 14.5px; line-height: 1.8; color: var(--d-muted); }
.bb .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin: 6px 0; }
.bb .is-first { margin-bottom: 16px; }
.bb .block + .block { margin-top: 18px; }
.bb .is-later { visibility: hidden; }
.bb .is-dim:not(.is-later) { opacity: .45; }
.answer .bb .what, .answer .bb .part { font-size: 15.5px; font-weight: 600; line-height: 1.8; }
.bb .no { cursor: pointer; border-radius: 999px; font-weight: 600; }
.bb .no:hover, .bb .is-on .no { color: var(--ai, var(--d-accent)); }
.answer .bb .why { font-size: 14.5px; line-height: 1.85; color: var(--d-muted); }
.bb .why .math, .bb .about .math { display: inline-block; max-width: 100%; }
.bb .sum { min-width: 0; margin-top: 4px; transition-property: none !important; }
.answer .bb .math[data-display] { margin: 0; padding: .3em 0; overflow-x: auto; overflow-y: hidden; }
.answer .bb .math[data-display] .katex { font-size: 1.2em; }
.bb .mk { color: var(--hot); }
.bb .mb { color: var(--cool); }
.bb .sum svg line { stroke: var(--cut); stroke-width: .08em; }
.bb .words { min-width: 0; flex: 1; }
.bb .is-answer { display: flex; align-items: flex-start; gap: 9px; font-size: 16px; font-weight: 600; }
.bb .sign { width: 19px; height: 19px; flex: none; margin-top: 5px; color: var(--good); }
.bb .is-check { font-size: 14.5px; color: var(--d-muted); }
.answer .bb .name { font-weight: 600; color: var(--d-ink); }
.bb .circled { position: absolute; z-index: 2; overflow: visible; pointer-events: none; }
.bb .circled path { fill: none; stroke: var(--hot); stroke-width: 2; stroke-linecap: round; vector-effect: non-scaling-stroke; stroke-dasharray: 100; animation: bb-ring .4s ease-out both; }
@keyframes bb-ring { from { stroke-dashoffset: 100; } to { stroke-dashoffset: 0; } }
.bb .hand { position: absolute; left: 0; top: 0; z-index: 3; width: 34px; height: 41px; pointer-events: none; transition: transform .3s cubic-bezier(.3, .7, .3, 1); }
.bb.is-playing .hand { transition-duration: .2s; }
.bb .tools { position: sticky; bottom: calc(var(--foot, 0px) + 14px); z-index: 4; display: flex; width: fit-content; align-items: center; gap: 2px; margin-top: 16px; border: 1px solid var(--d-line-strong); border-radius: 999px; background: var(--d-panel); padding: 4px; }
.bb .count { padding: 0 6px; font-size: 13.5px; white-space: nowrap; color: var(--d-muted); }
.bb .tool { display: grid; width: 38px; height: 38px; cursor: pointer; place-items: center; border-radius: 999px; color: var(--d-ink); transition: background-color .15s; }
.bb .tool:hover { background: var(--d-raised); }
.bb .tool svg { width: 18px; height: 18px; }
@media (max-width: 480px) { .answer .bb .math[data-display] .katex { font-size: 1.12em; } }
@media print { .bb .pill, .bb .tools, .bb .hand { display: none; } }
</style>
