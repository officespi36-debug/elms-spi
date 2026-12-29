<script setup lang="ts">
// One exercise on a blackboard. All of it can be read at once; "Teacher explains" writes it line by line, and the hand
// points at what each step changes. The board and its chalk are the same in light and dark.
// The movement only starts when the student asks for it, so it also runs where Windows animations are off.
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch, type ComputedRef } from 'vue'
import { ChevronLeft, ChevronRight, CircleCheckBig, ClipboardList, Lightbulb, Pause, Play, SearchCheck, Split, Target } from 'lucide-vue-next'
import AiRobot from './AiRobot.vue'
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
const choose = (no: number) => { stop(); focus.value = null; way.value = no; void place() }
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

// Every = of the exercise under the one before, and the reasons right beside the working, all at one chalk line.
const place = async () => {
  await nextTick()
  const area = slate.value
  if (!area) return
  const all = rows()
  const sums = steps.value.map(i => all[i]?.querySelector<HTMLElement>('.sum')).filter((sum): sum is HTMLElement => !!sum)
  sums.forEach(sum => { sum.style.paddingLeft = '' })
  area.style.removeProperty('--work')
  let work = 230
  const at = sums.map(sum => {
    const sign = Array.from(sum.querySelectorAll('.katex-html .mrel')).find(rel => rel.textContent?.trim() === '=')
    return sign ? sign.getBoundingClientRect().left - sum.getBoundingClientRect().left : 0
  })
  const most = Math.max(0, ...at)
  sums.forEach((sum, i) => {
    const parts = Array.from(sum.querySelectorAll('.katex-html .base'))
    const wide = parts.length ? edges(parts).right - sum.getBoundingClientRect().left : 0
    const move = most - at[i]
    if (at[i] && move > 1 && wide + move < sum.clientWidth) sum.style.paddingLeft = `${move}px`
    work = Math.max(work, wide + (sum.style.paddingLeft ? move : 0))
  })
  area.style.setProperty('--work', `${Math.ceil(work) + 30}px`)
}
const edges = (parts: Element[]) => {
  const all = parts.map(part => part.getBoundingClientRect()).filter(rect => rect.width)
  return { left: Math.min(...all.map(r => r.left)), right: Math.max(...all.map(r => r.right)), top: Math.min(...all.map(r => r.top)), bottom: Math.max(...all.map(r => r.bottom)) }
}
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

let sized: ResizeObserver | null = null
onMounted(() => {
  void place()
  document.fonts?.addEventListener('loadingdone', place) // the formulas' own letters come later and are wider
  if (slate.value) { let wide = 0; sized = new ResizeObserver(([box]) => { if (Math.abs(box.contentRect.width - wide) > 1) { wide = box.contentRect.width; void place() } }); sized.observe(slate.value) }
})
watch([() => props.html, () => props.live], () => { stop(); void place() }, { flush: 'post' })
onBeforeUnmount(() => { stop(); document.fonts?.removeEventListener('loadingdone', place); sized?.disconnect() })
</script>

<template>
  <section class="bb" :class="playing && 'is-playing'" :data-board="steps.length">
    <div ref="slate" class="slate">
      <h3 v-if="board.title" class="title" v-html="board.title"></h3>
      <div v-if="!live && ways.length" class="ways" data-ways>
        <p class="many"><Split class="fork" aria-hidden="true" />{{ t(`លំហាត់នេះមាន ${ways.length} របៀបធ្វើ`, ways.length === 1 ? 'There is 1 way to do this' : `There are ${ways.length} ways to do this`) }}</p>
        <div class="tabs"><button v-for="row in ways" :key="row.no" type="button" class="tab" :aria-pressed="row.no === chosen?.no" :data-way="row.no" @click="choose(row.no)"><b>{{ row.no }}</b><span v-html="row.name"></span></button></div>
        <p v-if="chosen?.why" class="about" v-html="chosen.why"></p>
        <button v-if="chosen && !chosen.steps && asker" type="button" class="more" data-another @click="another"><Play aria-hidden="true" />{{ t('បង្ហាញជំហានតាមរបៀបនេះ', 'Show the steps this way') }}</button>
      </div>
      <button v-else-if="!live && steps.length && asker" type="button" class="more is-first" data-another @click="another"><Split aria-hidden="true" />{{ t('មើលរបៀបធ្វើផ្សេងទៀត', 'See other ways to do this') }}</button>
      <div v-for="(block, i) in board.blocks" v-show="shown(block)" :key="i" data-block class="block" :class="[`is-${block.kind}`, focus === i && 'is-on', upTo !== null && i > upTo && 'is-later', focus !== null && focus !== i && (playing || hand.on) && 'is-dim', block.why && block.sums.length && 'has-why']">
        <template v-if="block.kind === 'step'">
          <button type="button" class="no" :title="t('ចង្អុលជំហាននេះ', 'Point at this step')" :aria-label="`${block.label} · ${t('ចង្អុលជំហាននេះ', 'Point at this step')}`" data-point @click="go(i)">{{ block.no }}</button>
          <p class="what" v-html="block.text"></p>
          <div v-if="block.sums.length" class="sum"><div v-for="(sum, n) in block.sums" :key="n" v-html="sum"></div></div>
          <p v-if="block.why" class="why"><Lightbulb class="bulb" aria-hidden="true" /><span v-html="block.why"></span></p>
        </template>
        <template v-else-if="block.kind === 'way'"><p class="part">{{ block.label }}៖ <span v-html="block.text"></span></p><p v-if="block.why" class="about" v-html="block.why"></p></template>
        <template v-else-if="block.kind === 'part'"><p class="part" v-html="block.text"></p></template>
        <template v-else-if="block.kind === 'answer'"><CircleCheckBig class="sign" aria-hidden="true" /><div class="words" v-html="block.text"></div></template>
        <template v-else>
          <component :is="{ given: ClipboardList, find: Target, check: SearchCheck }[block.kind as 'given']" v-if="block.label" class="sign" aria-hidden="true" />
          <div class="words"><strong v-if="block.label" class="name">{{ block.label }}៖ </strong><span v-html="block.text"></span><p v-if="block.why" class="why"><Lightbulb class="bulb" aria-hidden="true" /><span v-html="block.why"></span></p><div v-if="block.sums.length" class="sum"><div v-for="(sum, n) in block.sums" :key="n" v-html="sum"></div></div></div>
        </template>
      </div>
      <svg v-if="ring" class="circled" :style="{ left: `${ring.x - 9}px`, top: `${ring.y - 7}px`, width: `${ring.w + 18}px`, height: `${ring.h + 14}px` }" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path class="nav-motion" pathLength="100" d="M88 14C70 2 26 1 9 24-5 46 6 88 44 97c34 6 56-18 53-50C95 20 74 6 50 6" /></svg>
      <svg v-show="hand.on" class="hand nav-motion" :style="{ transform: `translate(${hand.x}px, ${hand.y}px)` }" viewBox="0 0 48 58" width="44" height="53" aria-hidden="true" data-hand>
        <path d="M22 41l19-7 5 15-19 8Z" fill="#4F7BFF" /><path d="M20.500 38.500l19.500-7.500 2 5.500L22.500 44Z" fill="#fff" />
        <path d="M4.500 3.500c2.600-1.400 5.200-.3 6.400 2.200l6 13c1.500-1.700 4.700-1.600 6 .5 1.800-1.300 4.700-.8 5.700 1.300 2-1 4.700.1 5.500 2.300l4.200 10.200-17.800 7.400c-4.500-1.800-10-6.800-13-10.800-1.800-2.500.8-5.800 3.700-4.400l3.300 1.700L2.300 9.600C1.200 7.200 2 4.700 4.500 3.500Z" fill="#FFD2A6" stroke="#6B3F1D" stroke-width="1.800" stroke-linejoin="round" />
        <path d="M17 19l3 6.500M22.800 19.600l2.700 5.900M28.600 21l2.300 5" stroke="#6B3F1D" stroke-width="1.600" stroke-linecap="round" />
      </svg>
    </div>
    <div class="tray">
      <AiRobot :mood="playing ? 'thinking' : 'still'" class="teacher" />
      <span class="chalks" aria-hidden="true"><i style="background:#fdfaf0"></i><i style="background:#ffd84d"></i><i style="background:#8fd3ff"></i><i style="background:#ff8a75"></i></span>
      <div v-if="steps.length && !live && !waiting" class="tools">
        <span class="count" role="status">{{ said }}</span>
        <button type="button" class="tool" :title="t('ជំហានមុន', 'Previous step')" :aria-label="t('ជំហានមុន', 'Previous step')" data-step-back @click="turnTo(-1)"><ChevronLeft aria-hidden="true" /></button>
        <button type="button" class="tool" :title="t('ជំហានបន្ទាប់', 'Next step')" :aria-label="t('ជំហានបន្ទាប់', 'Next step')" data-step-next @click="turnTo(1)"><ChevronRight aria-hidden="true" /></button>
        <button type="button" class="tool is-main" data-teach @click="play"><Pause v-if="playing" aria-hidden="true" /><Play v-else aria-hidden="true" />{{ playing ? t('ឈប់', 'Pause') : t('គ្រូពន្យល់', 'Teacher explains') }}</button>
      </div>
    </div>
  </section>
</template>

<style>
.bb { --chalk: #ffffff; --soft: #d5e3dc; --yellow: #ffd95a; --blue: #9ad8ff; --red: #ff8a75; --green: #8ff0b4; max-width: 920px; border-radius: 14px; background: #6e4a2e; padding: 7px 7px 0; color: var(--chalk); container-type: inline-size; overflow: clip; }
.bb .slate { position: relative; overflow: hidden; border-radius: 8px; background: #16382d; padding: 24px 30px 28px; }
.answer .bb .title { margin: 0 0 24px; border-bottom: 1px solid rgb(255 255 255 / .22); padding-bottom: 16px; font-size: 23px; font-weight: 600; line-height: 1.6; color: var(--yellow); }
.answer .bb .title .katex { color: var(--chalk); }
.answer .bb p { max-width: none; margin: 0; }
.bb .ways { margin-bottom: 26px; }
.answer .bb .many { display: flex; align-items: center; gap: 9px; font-size: 16px; font-weight: 600; line-height: 1.7; }
.bb .fork { width: 20px; height: 20px; flex: none; color: var(--yellow); }
.bb .tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
.bb .tab { display: inline-flex; min-height: 44px; cursor: pointer; align-items: center; gap: 10px; border: 1px solid rgb(255 255 255 / .35); border-radius: 10px; padding: 7px 16px 7px 9px; font-size: 16px; font-weight: 500; line-height: 1.6; text-align: left; color: var(--chalk); }
.bb .tab b { display: grid; width: 27px; height: 27px; flex: none; place-items: center; border-radius: 7px; background: rgb(255 255 255 / .14); font-size: 15px; line-height: 1; }
.bb .tab:hover { border-color: #fff; }
.bb .tab[aria-pressed=true] { border-color: var(--chalk); background: var(--chalk); color: #16382d; }
.answer .bb .tab[aria-pressed=true] .katex { color: #16382d; }
.bb .tab[aria-pressed=true] b { background: #16382d; color: #fff; }
.answer .bb .about { margin-top: 12px; font-size: 16px; line-height: 1.9; color: var(--soft); }
.bb .more { display: inline-flex; min-height: 44px; margin-top: 14px; cursor: pointer; align-items: center; gap: 9px; border-radius: 10px; background: var(--yellow); padding: 7px 18px 7px 14px; font-size: 16px; font-weight: 600; line-height: 1.6; color: #2b2208; }
.bb .more.is-first { margin: 0 0 24px; border: 1px solid rgb(255 255 255 / .35); background: none; font-weight: 500; color: var(--chalk); }
.bb .more:hover { background: #ffe58c; color: #2b2208; }
.bb .more svg { width: 18px; height: 18px; flex: none; }
.bb .block { position: relative; }
.bb .block + .block { margin-top: 24px; }
.bb .is-later { visibility: hidden; }
.bb .is-dim:not(.is-later) { opacity: .45; }
.bb .is-step { display: grid; grid-template-columns: 34px minmax(0, 1fr); gap: 8px 16px; }
.bb .is-step + .is-step { border-top: 1px solid rgb(255 255 255 / .1); padding-top: 24px; }
.bb .no { display: grid; width: 34px; height: 34px; cursor: pointer; place-items: center; border-radius: 50%; background: var(--yellow); font-size: 17px; font-weight: 700; line-height: 1; color: #16382d; }
.bb .no:hover, .bb .is-on .no { background: #fff; }
.answer .bb .what { align-self: center; font-size: 18px; font-weight: 600; line-height: 1.7; }
.bb .sum { grid-column: 2; min-width: 0; transition-property: none !important; } /* measured right after it is moved */
.answer .bb .math[data-display] { margin: 0; padding: .35em 0; overflow-x: auto; overflow-y: hidden; color: var(--chalk); }
.answer .bb .math[data-display] .katex { font-size: 1.6em; }
.bb .mk { color: var(--yellow); }
.bb .mb { color: var(--blue); }
.bb .sum svg line { stroke: var(--red); stroke-width: .1em; }
.answer .bb .why { grid-column: 2; display: flex; gap: 9px; font-size: 16px; line-height: 1.9; color: var(--soft); }
.answer .bb .why .katex { color: var(--chalk); }
.bb .bulb { width: 19px; height: 19px; flex: none; margin-top: 5px; color: var(--yellow); }
.bb .has-why > .why .bulb { margin-top: 0; }
.bb .why .math { display: inline-block; max-width: 100%; }
@container (min-width: 660px) {
  .bb .is-step.has-why { grid-template-columns: 34px min(var(--work, 60%), 60%) minmax(0, 1fr); }
  .bb .has-why .what { grid-column: 2 / 4; }
  .answer .bb .has-why > .why { grid-column: 3; align-items: center; border-left: 1px solid rgb(255 255 255 / .28); padding-left: 20px; }
}
@container (max-width: 480px) { .bb .slate { padding: 18px 15px 20px; } .answer .bb .title { font-size: 20px; } .bb .is-step { column-gap: 12px; } .bb .is-step > .sum, .answer .bb .is-step > .why { grid-column: 1 / -1; } .bb .has-why > .why .bulb { margin-top: 5px; } .answer .bb .math[data-display] .katex { font-size: 1.2em; } .bb .count { display: none; } }
.bb .is-given, .bb .is-find, .bb .is-check, .bb .is-answer { display: flex; gap: 10px; }
.bb .words { min-width: 0; flex: 1; }
.answer .bb .words p { margin: 0; }
.bb .sign { width: 21px; height: 21px; flex: none; margin-top: 4px; color: var(--blue); }
.bb .is-find .sign, .bb .is-find .name { color: var(--yellow); }
.answer .bb .name { font-weight: 600; color: var(--blue); }
.answer .bb .part { margin-top: 8px; font-size: 17px; font-weight: 600; color: var(--chalk); }
.bb .is-answer { align-items: center; border-radius: 10px; background: var(--green); padding: 12px 20px; font-size: 20px; font-weight: 600; color: #0d2a20; }
.answer .bb .is-answer .katex, .answer .bb .is-answer strong, .bb .is-answer .sign { color: #0d2a20; }
.bb .is-answer .sign { width: 25px; height: 25px; margin-top: 0; }
.bb .is-check .sign, .answer .bb .is-check .name { color: var(--green); }
.bb .is-check { font-size: 16px; line-height: 1.9; }
.bb .circled { position: absolute; z-index: 2; overflow: visible; pointer-events: none; }
.bb .circled path { fill: none; stroke: var(--yellow); stroke-width: 2.6; stroke-linecap: round; vector-effect: non-scaling-stroke; stroke-dasharray: 100; animation: bb-ring .4s ease-out both; }
@keyframes bb-ring { from { stroke-dashoffset: 100; } to { stroke-dashoffset: 0; } }
.bb .hand { position: absolute; left: 0; top: 0; z-index: 3; pointer-events: none; transition: transform .3s cubic-bezier(.3, .7, .3, 1); filter: none; }
.bb.is-playing .hand { transition-duration: .2s; }
.bb .tray { position: sticky; bottom: 0; z-index: 4; display: flex; min-height: 56px; align-items: center; gap: 14px; margin: 0 -7px; background: #6e4a2e; padding: 6px 15px; }
.bb .teacher { width: 40px; height: auto; flex: none; }
.bb .chalks { display: flex; align-items: end; gap: 6px; }
.bb .chalks i { width: 24px; height: 7px; border-radius: 3px; }
.bb .tools { display: flex; margin-left: auto; align-items: center; gap: 8px; }
.bb .count { margin-right: 4px; font-size: 14px; color: #fff3e2; }
.bb .tool { display: inline-flex; min-width: 42px; height: 42px; cursor: pointer; align-items: center; justify-content: center; gap: 8px; border-radius: 11px; background: #4d321d; font-size: 15px; font-weight: 500; color: #fff3e2; }
.bb .tool:hover { background: #3b2514; }
.bb .tool svg { width: 20px; height: 20px; }
.bb .tool.is-main { background: var(--yellow); padding: 0 17px 0 14px; color: #33230f; }
.bb .tool.is-main:hover { background: #ffe37d; }
.bb .tool.is-main svg { fill: currentColor; }
.bb button:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
@media (max-width: 640px) { .bb { padding: 8px 8px 0; } .bb .chalks { display: none; } }
@media print { .bb .tools, .bb .hand { display: none; } }
</style>
