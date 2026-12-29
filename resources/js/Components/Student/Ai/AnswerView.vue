<script setup lang="ts">
// One answer: the text, the lessons it comes from, and the student's opinion of it.
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowUpRight, Bookmark, Check, Copy, RotateCcw, ThumbsDown, ThumbsUp } from 'lucide-vue-next'
import AiRobot from './AiRobot.vue'
import CodeBlock from './CodeBlock.vue'
import DrawingView from './DrawingView.vue'
import { request } from '@/lab/api'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { say, t } from '@/Components/Student/Lab/work'
import { engineOf, piecesOf, stepsOf, type Message } from './chat'

const props = defineProps<{ message: Message; explain?: boolean; again?: boolean; plain?: boolean; live?: boolean; last?: boolean }>()
const emit = defineEmits<{ saved: [on: boolean, count: number]; explain: [name: string]; again: [] }>()
// The check of an answer and the name of a part (a line in bold alone) look different from a step.
const named = (html: string) => html.replace(/<p>(?=<strong>(?:ផ្ទៀងផ្ទាត់|Check))/g, '<p class="check">').replace(/<p>(?=<strong>[^<]*<\/strong><\/p>)/g, '<p class="part">')
const steps = computed(() => stepsOf(piecesOf(props.message, source => `${say(source)} · ${say(source.course)}`)).map(piece => (isSolved(piece) ? { ...piece, content: named(piece.content) } : piece)))
const isFigure = (piece: { code: boolean; language: string; content: string }) => piece.code && /^(?:svg|xml|html)?$/i.test(piece.language) && /^\s*(?:<\?xml[^>]*>\s*)?<svg[\s>]/i.test(piece.content)
// An exercise worked out in steps, or its answer, gets a box of its own.
const isSolved = (piece: { code: boolean; content: string }) => !piece.code && /^\s*<h[1-4]>/.test(piece.content) && /<strong>(?:ជំហានទី|ចម្លើយ|Step \d|Answer)|<em>(?:ព្រោះ|Because)|<strong>(?:គេឲ្យ|គេឱ្យ|Given)/.test(piece.content)
const web = computed(() => !!props.message.sources?.some(source => source.web))
// What was done before the writing, in the words of the page's language.
const done = computed(() => (props.message.steps ?? []).map((step, i, all) => {
  const now = !!props.live && i === all.length - 1 && !props.message.body
  const words = (step.words ?? []).join(' · ')
  const name = step.key === 'plan' ? t('រៀបចំផែនការស្រាវជ្រាវ', 'Planned the research')
    : step.key === 'search' ? t('ស្វែងរកក្នុង Wikipedia និងអត្ថបទវិទ្យាសាស្ត្រ', 'Searched Wikipedia and scientific papers')
      : step.key === 'read' ? t(`អានប្រភព ${step.count}`, `Read ${step.count} sources`)
        : step.key === 'write' ? t('ប្រៀបធៀបប្រភព ហើយសរសេររបាយការណ៍', 'Compared the sources and wrote the report')
          : step.key === 'look' ? t('អានរូបភាព', 'Read the picture')
            : step.key === 'solve' ? t('គិត និងសរសេរចម្លើយ', 'Worked out the answer')
              : step.key === 'think' ? t('គិតអំពីរូបដែលត្រូវគូរ', 'Thought about the drawing')
                : step.key === 'paint' ? t('គូររូបភាព', 'Painted the picture') : t('គូររូបគំនូស', 'Drew the figure')
  return { key: step.key, name, now, words: step.key === 'search' ? words : '' }
}))
const seconds = computed(() => ((props.message.ms ?? 0) / 1000).toFixed(1))
const maker = computed(() => {
  if (props.message.provider === 'elms') return { name: 'E-LMS AI', engine: web.value ? t('ដកស្រង់ពី Wikipedia', 'quoted from Wikipedia') : t('ពីទិន្នន័យក្នុង E-LMS', 'from E-LMS records'), image: 'database' }
  return engineOf(props.message)
})

const copied = ref('')
const copy = async (text: string, key: string) => {
  try { await navigator.clipboard.writeText(text) } catch { return }
  copied.value = key
  setTimeout(() => { if (copied.value === key) copied.value = '' }, 1800)
}
// Links inside the answer: a lesson opens here, anything else in a new tab.
const follow = (event: MouseEvent) => {
  const link = (event.target as HTMLElement).closest('a')
  if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey) return
  event.preventDefault()
  if (link.origin === window.location.origin) router.visit(link.href)
  else window.open(link.href, '_blank', 'noopener')
}

const rating = ref(props.message.my_rating)
const asking = ref(false)
const note = ref('')
const problem = ref('')
const thanked = ref(false)
const REASONS = computed(() => [t('មិនត្រឹមត្រូវ', 'Not correct'), t('មិនត្រូវនឹងសំណួរ', 'Does not answer my question'), t('ពិបាកយល់', 'Hard to understand'), t('ភាសាខ្មែរមិនល្អ', 'Poor Khmer')])
const rate = async (value: 'up' | 'down', reason?: string) => {
  const before = rating.value
  rating.value = value
  problem.value = ''
  asking.value = value === 'down' && reason === undefined
  try {
    await request(`/student/ai/messages/${props.message.id}/feedback`, 'POST', { rating: value, note: reason || undefined })
    thanked.value = value === 'up' || reason !== undefined
  } catch (error) { rating.value = before; asking.value = false; problem.value = (error as Error).message }
}
// Keeping an answer for later: shown at once, put back if the server says no.
const kept = ref(!!props.message.saved)
const keep = async () => {
  const on = !kept.value
  kept.value = on
  problem.value = ''
  try {
    const done = await request<{ count: number }>(`/student/ai/messages/${props.message.id}/save`, 'POST', { saved: on })
    emit('saved', on, done.count)
  } catch (error) { kept.value = !on; problem.value = (error as Error).message }
}
const small = 'grid size-9 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)'
</script>

<template>
  <article class="answer steps" data-answer @click="follow">
    <div class="step is-bot" data-bot>
      <AiRobot head :mood="live && !message.body ? 'thinking' : 'still'" class="bot" />
      <p class="note"><span class="font-medium text-(color:--d-ink)">{{ t('ជំនួយការ AI', 'AI Assistant') }}</span><span v-if="message.looked != null" data-looked> · {{ message.looked ? t(`បានរកក្នុងមេរៀនរបស់អ្នក · ឃើញ ${message.looked} កន្លែង`, `Searched your lessons · ${message.looked} places found`) : t('បានរកក្នុងមេរៀនរបស់អ្នក · រកមិនឃើញ', 'Searched your lessons · nothing found') }}</span></p>
    </div>
    <div v-for="row in done" :key="row.key" class="step is-done" :class="row.now && 'is-now nav-motion'" data-done><p class="note">{{ row.name }}<span v-if="row.words" class="block text-[13px]">{{ row.words }}</span></p></div>
    <div v-if="message.picture" class="step"><DrawingView :picture="message.picture" /></div>
    <div v-for="(piece, i) in steps" :key="i" class="step" :class="live && i === steps.length - 1 && 'is-now nav-motion'">
      <DrawingView v-if="isFigure(piece)" :svg="piece.content" :live="live && i === steps.length - 1" />
      <CodeBlock v-else-if="piece.code" :code="piece.content" :language="piece.language" :explain="explain" :live="live" :whole="message.fresh" @explain="name => emit('explain', name)" @click.stop />
      <div v-else :class="isSolved(piece) && 'solved'" v-html="piece.content"></div>
    </div>

    <section v-if="message.sources?.length" class="step" :aria-label="t('ប្រភព', 'Sources')" data-sources>
      <h3 class="note mb-2">{{ web ? t(`ប្រភព ${message.sources.length}`, `${message.sources.length} sources`) : t('ប្រភពពីមេរៀនរបស់អ្នក', 'Sources in your lessons') }}</h3>
      <ul class="plain-list grid gap-2 sm:grid-cols-2">
          <li v-for="source in message.sources" :key="source.no"><component :is="source.web ? 'a' : Link" :href="source.href" :target="source.web ? '_blank' : undefined" :rel="source.web ? 'noopener noreferrer' : undefined" class="group flex h-full min-w-0 gap-3 rounded-xl border border-(--d-line) px-3.5 py-3 transition-colors hover:border-(--d-line-strong)" :data-source="source.lesson_id"><span class="cite mt-0.5">{{ source.no }}</span><span class="min-w-0 flex-1"><span class="block truncate text-[14.5px] leading-relaxed">{{ say(source) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ say(source.course) }}</span><span class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ source.excerpt }}</span></span><ArrowUpRight class="size-4 shrink-0 text-(color:--d-muted) group-hover:text-(color:--d-ink)" aria-hidden="true" /></component></li>
      </ul>
    </section>
    <p v-else-if="message.sources" class="step note" data-general><span><span class="font-medium">{{ t('ចំណេះដឹងទូទៅ', 'General knowledge') }}</span><span class="text-(color:--d-muted)"> — {{ t('ចម្លើយនេះមិនបានយកពីមេរៀនរបស់អ្នកទេ។ សូមផ្ទៀងផ្ទាត់មុនប្រើ។', 'not taken from your lessons. Check it before you rely on it.') }}</span></span></p>

    <!-- A long answer scrolls its first robot away, so the newest one also ends with the robot. -->
    <div v-if="live" class="step" :class="message.body && 'has-bot'"><AiRobot v-if="message.body" head mood="thinking" class="bot" /><slot /></div>
    <div v-if="!plain" class="step is-end" :class="last && 'has-bot'" data-after>
      <AiRobot v-if="last" head class="bot" />
      <div class="-ml-2 flex flex-wrap items-center gap-0.5 text-[13px] text-(color:--d-muted)">
        <button type="button" :class="small" :title="t('ចម្លងចម្លើយ', 'Copy answer')" :aria-label="t('ចម្លងចម្លើយ', 'Copy answer')" @click="copy(message.body, 'all')"><Check v-if="copied === 'all'" class="size-4" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" /></button>
        <button type="button" :class="[small, kept && 'text-(color:--d-accent)!']" :title="kept ? t('បានរក្សាទុក', 'Saved') : t('រក្សាទុកចម្លើយ', 'Save answer')" :aria-label="t('រក្សាទុកចម្លើយ', 'Save answer')" :aria-pressed="kept" data-keep @click="keep"><Bookmark class="size-4" :fill="kept ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button type="button" :class="[small, rating === 'up' && 'text-(color:--d-done)!']" :title="t('មានប្រយោជន៍', 'Helpful')" :aria-label="t('មានប្រយោជន៍', 'Helpful')" :aria-pressed="rating === 'up'" data-up @click="rate('up')"><ThumbsUp class="size-4" :fill="rating === 'up' ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button type="button" :class="[small, rating === 'down' && 'text-(color:--d-accent)!']" :title="t('មិនល្អ', 'Not helpful')" :aria-label="t('មិនល្អ', 'Not helpful')" :aria-pressed="rating === 'down'" data-down @click="rate('down')"><ThumbsDown class="size-4" :fill="rating === 'down' ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button v-if="again" type="button" :class="small" :title="t('ឆ្លើយម្តងទៀត', 'Answer again')" :aria-label="t('ឆ្លើយម្តងទៀត', 'Answer again')" data-again @click="emit('again')"><RotateCcw class="size-4" aria-hidden="true" /></button>
        <span class="ml-2 truncate" data-maker>{{ [maker.name, maker.engine, message.ms ? t(`${seconds} វិនាទី`, `${seconds} s`) : ''].filter(Boolean).join(' · ') }}</span><span v-if="thanked" role="status" class="ml-2">· {{ t('បានកត់ត្រា', 'Noted') }}</span>
      </div>
      <form v-if="asking" class="mt-2 rounded-xl border border-(--d-line) p-3.5" data-why @submit.prevent="rate('down', note.trim())">
        <p class="text-sm leading-relaxed">{{ t('មានបញ្ហាអ្វី?', 'What was wrong?') }}</p>
        <div class="mt-2 flex flex-wrap gap-2"><button v-for="reason in REASONS" :key="reason" type="button" class="h-9 cursor-pointer rounded-lg border border-(--d-line-strong) px-3 text-[13px] hover:border-(--d-ink)" data-reason @click="rate('down', reason)">{{ reason }}</button></div>
        <div class="mt-2.5 flex gap-2"><input v-model="note" type="text" maxlength="300" :class="field" :aria-label="t('សរសេរមូលហេតុ', 'Write the reason')" :placeholder="t('ឬសរសេរមូលហេតុ', 'Or write the reason')" /><button type="submit" class="dash-outline h-11 shrink-0 cursor-pointer px-4 text-sm" :disabled="!note.trim()">{{ t('ផ្ញើ', 'Send') }}</button></div>
      </form>
      <p v-if="problem" role="alert" :class="['mt-2 text-sm leading-relaxed', bad]">{{ problem }}</p>
    </div>
  </article>
</template>

<style scoped>
/* One line down the left side, starting at the robot, with a dot for each step; the step being written has the bright dot. */
.step { position: relative; padding: 0 0 16px 42px; }
.step::before { content: ''; position: absolute; left: 11px; top: .72em; width: 9px; height: 9px; border-radius: 50%; background: var(--d-line-strong); }
.step::after { content: ''; position: absolute; left: 15px; top: calc(.72em + 15px); bottom: calc(-.72em + 6px); width: 1px; background: var(--d-line-strong); opacity: .6; }
.step:last-child { padding-bottom: 0; }
.step:last-child::after { display: none; }
.step.is-bot { display: flex; min-height: 50px; align-items: flex-start; }
.step.is-bot::before, .step.has-bot::before { display: none; }
.step.is-bot::after { top: 36px; }
.bot { position: absolute; left: 0; top: 2px; width: 32px; height: auto; }
.is-bot > .note { padding-top: 3px; }
.step.is-done { padding-bottom: 10px; }
.step.is-done .note { font-size: 14.5px; }
.step:has(> .drawing)::before { top: 14px; }
.step:has(> .drawing)::after { top: 29px; }
.answer :deep(.math[data-display]) { display: block; max-width: 100%; margin: 0; padding: .55em 0 .4em; overflow-x: auto; overflow-y: hidden; }
.answer :deep(.math[data-display] + br) { display: none; }
.answer :deep(.math[data-display] .katex-display) { margin: 0; text-align: left; }
.answer :deep(.math[data-display] .katex-display > .katex) { text-align: left; }
.answer :deep(.katex) { font-size: 1.14em; }
.answer :deep(.katex .cjk_fallback), .answer :deep(.katex .text) { font-family: inherit; }
.step.is-now::before { background: var(--d-accent); animation: now 1.2s ease-in-out infinite; }
.step.is-end::before { background: var(--d-done); }
.step:has(> .code-view)::before { top: 24px; }
.step:has(> .code-view)::after { top: 39px; }
@keyframes now { 50% { opacity: .35; transform: scale(.8); } }
/* One exercise: the question, what is done and why, the line with its marks and the new line on the board, then the answer and its check.
   The board and its chalk are the same in light and dark. */
.step:has(> .solved)::before { top: 25px; }
.step:has(> .solved)::after { top: 40px; }
.solved { max-width: 860px; border: 1px solid var(--d-line-strong); border-radius: 14px; padding: 14px 20px 16px; }
.answer .solved :deep(:is(h1, h2, h3, h4)) { margin: 0 0 14px; border-bottom: 1px solid var(--d-line); padding-bottom: 12px; font-size: 18px; font-weight: 600; }
.answer .solved :deep(p) { margin: 0 0 16px; }
.answer .solved :deep(p > strong:first-child) { color: var(--d-accent); }
.answer .solved :deep(em) { font-style: normal; font-size: 14.5px; color: var(--d-muted); }
.answer .solved :deep(.math[data-display]) { margin-top: 10px; border-radius: 10px; background: #1c3a32; padding: .8em 20px; color: #f5f2e7; }
.answer .solved :deep(.math[data-display] .katex) { font-size: 1.26em; }
.answer .solved :deep(.math[data-display] .mk) { color: #ffd84d; }
.answer .solved :deep(.math[data-display] .mb) { color: #8fd3ff; }
.answer .solved :deep(.math[data-display] svg line) { stroke: #ff8a75; stroke-width: .09em; }
.answer .solved :deep(.math[data-display] + br + .math[data-display]) { margin-top: 4px; }
.answer .solved :deep(hr) { display: none; }
.answer .solved :deep(blockquote) { margin: 0 0 14px; border: 1px solid var(--d-done); border-radius: 10px; padding: 10px 16px; font-size: 16.5px; color: var(--d-ink); }
.answer .solved :deep(blockquote p) { margin: 0; }
.answer .solved :deep(blockquote strong:first-child), .answer .solved :deep(p.check > strong:first-child) { color: var(--d-done); }
.answer .solved :deep(p.part) { margin-top: 20px; font-size: 16.5px; }
.answer .solved :deep(p.part > strong:first-child) { color: var(--d-ink); }
.answer .solved :deep(p.check) { font-size: 14.5px; }
.answer .solved > :deep(:last-child) { margin-bottom: 0; }
@media (max-width: 640px) { .solved { padding: 12px 14px 14px; } }
.note { max-width: none; font-size: 14px; font-weight: 400; color: var(--d-muted); }
.steps .plain-list { list-style: none; margin: 0; padding: 0; max-width: none; }
@media (max-width: 640px) { .step { padding-left: 40px; } }
/* Lines of text stay short enough to read; code and tables may use the whole width. */
.answer :deep(:is(p, ul, ol, blockquote)) { max-width: 860px; }
.answer { font-size: 15.5px; line-height: 1.85; overflow-wrap: anywhere; }
.answer :deep(p) { margin: 0 0 .7em; }
.answer :deep(ul), .answer :deep(ol) { margin: .4em 0 .8em; padding-left: 1.4em; }
.answer :deep(ul) { list-style: disc; }
.answer :deep(ol) { list-style: decimal; }
.answer :deep(li) { margin: .25em 0; }
.answer :deep(:is(h1, h2, h3, h4)) { margin: 1em 0 .4em; font-size: 17px; font-weight: 500; line-height: 1.6; }
.step > div > :deep(:first-child) { margin-top: 0; }
.step > div > :deep(:last-child) { margin-bottom: 0; }
.answer :deep(strong) { font-weight: 600; }
.answer :deep(p code), .answer :deep(li code), .answer :deep(td code) { border-radius: 5px; background: var(--d-raised); padding: .1em .4em; font-size: .88em; }
.answer :deep(hr) { max-width: 860px; margin: 1.1em 0; border: 0; border-top: 1px solid var(--d-line); }
.answer :deep(blockquote) { margin: .7em 0; border-left: 2px solid var(--d-line-strong); padding-left: 1em; color: var(--d-muted); }
.answer :deep(table) { display: block; max-width: 100%; overflow-x: auto; margin: .8em 0; border-collapse: collapse; font-size: 14.5px; }
.answer :deep(:is(th, td)) { border: 1px solid var(--d-line); padding: .5em .8em; text-align: left; vertical-align: top; }
.answer :deep(th) { font-weight: 500; background: var(--d-raised); }
.answer :deep(a) { color: var(--d-accent); text-decoration: underline; text-underline-offset: 3px; }
.cite, .answer :deep(a.cite) { display: inline-grid; min-width: 20px; height: 20px; place-items: center; border-radius: 6px; background: var(--d-raised); padding: 0 5px; font-size: 12px; line-height: 1; color: var(--d-ink); text-decoration: none; font-variant-numeric: tabular-nums; }
.answer :deep(a.cite) { margin: 0 1px; vertical-align: 2px; }
.answer :deep(a.cite:hover) { background: var(--d-accent-fill); color: var(--d-on-accent); }
</style>
