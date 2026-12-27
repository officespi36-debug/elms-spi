<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef } from 'vue'
import { Terminal } from '@xterm/xterm'
import { FitAddon } from '@xterm/addon-fit'
import '@xterm/xterm/css/xterm.css'
import { complete, Session, Stopped, type Problem, type World } from '@/lab/shell'

// One terminal on one machine: editing the line, history, Tab, Ctrl+C and questions such as a password.
const props = defineProps<{ world: World; id?: string; host: string; label: string; closed: boolean; banner?: boolean }>()
const emit = defineEmits<{ done: [problem: Problem | null]; busy: [running: boolean]; edit: [title: string, text: string, save: (text: string) => string | null] }>()

const box = useTemplateRef<HTMLElement>('box')
const term = new Terminal({
  convertEol: true, cursorBlink: false, fontSize: 14, lineHeight: 1.25,
  // In this mode xterm leaves out text that phone keyboards insert without a key press.
  screenReaderMode: !window.matchMedia('(pointer: coarse)').matches, scrollback: 3000,
  fontFamily: "Consolas, 'SFMono-Regular', Menlo, monospace",
  theme: { background: '#11151c', foreground: '#e6e9ef', cursor: '#e6e9ef', selectionBackground: '#3a4a66', red: '#ff8f8f', green: '#5fe0a0', blue: '#7cb7ff', brightBlack: '#93a0b4' },
})
const fit = new FitAddon()
term.loadAddon(fit)

let line = ''
let cursor = 0
let rows = 0
let at = 0
let draft = ''
let running = false
let secret = false
let question: { text: string; answer: (text: string) => void } | null = null
let stop: ((why: Error) => void) | null = null
const waiting: string[] = []
let observer: ResizeObserver | undefined

const session = new Session(props.world, props.host, {
  write: (text, error) => term.write(error ? `\x1b[31m${text}\x1b[0m` : text),
  ask: (text, hidden) => new Promise<string>((resolve, reject) => {
    term.write('', () => { secret = !!hidden; question = { text, answer: resolve }; stop = reject; line = ''; cursor = 0; rows = 0; draw(); if (!hidden && waiting.length) { set(waiting.shift()!); enter() } })
  }),
  wait: ms => new Promise<void>((resolve, reject) => { const timer = window.setTimeout(resolve, ms); stop = why => { window.clearTimeout(timer); reject(why) } }),
  edit: (title, text, save) => emit('edit', title, text, save),
  clear: () => term.write('\x1b[2J\x1b[3J\x1b[H'),
})

const BANNER = `\x1b[38;5;215m  ____  ____ ___ _     __  __ ____\r\n / ___||  _ \\_ _| |   |  \\/  / ___|\r\n \\___ \\| |_) | || |   | |\\/| \\___ \\\r\n  ___) |  __/| || |___| |  | |___) |\r\n |____/|_|  |___|_____|_|  |_|____/\x1b[0m\r\n\r\n`

const prompt = () => question?.text ?? session.prompt
// The line may be longer than the terminal is wide, so it is drawn again from where its prompt began.
const draw = () => {
  const lead = prompt().split('\n').pop()!
  // eslint-disable-next-line no-control-regex
  const start = [...lead.replace(/\x1b\[\d*m/g, '')].length
  const letters = secret ? [] : [...line]
  const total = start + letters.length
  const spot = start + (secret ? 0 : cursor)
  const full = total > 0 && total % term.cols === 0
  const end = Math.floor((total + (full ? 1 : 0) - 1) / term.cols)
  const row = Math.floor(spot / term.cols)
  term.write(`${rows ? `\x1b[${rows}A` : ''}\r\x1b[J${rows === 0 && prompt().includes('\n') && !line ? prompt() : lead}${letters.join('')}${full ? ' ' : ''}\r${end - row > 0 ? `\x1b[${end - row}A` : ''}${spot % term.cols ? `\x1b[${spot % term.cols}C` : ''}`)
  rows = row
}
const set = (text: string, place = [...text].length) => { line = text; cursor = place; draw() }
const fresh = () => { line = ''; cursor = 0; rows = 0; at = session.history.length; draft = ''; draw() }

const execute = async (text: string) => {
  running = true
  emit('busy', true)
  const problem = await session.run(text)
  stop = null
  running = false
  emit('busy', false)
  emit('done', problem)
  // Writing is queued; the place of the cursor is known only once everything is on the screen.
  term.write('', () => {
    if (term.buffer.active.cursorX > 0) term.write('\r\n')
    fresh()
    const next = waiting.shift()
    if (next !== undefined) { set(next); enter() }
  })
}
const enter = () => {
  cursor = [...line].length
  if (!secret) draw()
  term.write('\r\n')
  const text = line
  if (question) {
    const { answer } = question
    question = null
    secret = false
    stop = null
    line = ''
    answer(text)
  } else if (text.trim()) execute(text)
  else fresh()
}
const type = (text: string) => {
  const letters = [...line]
  letters.splice(cursor, 0, ...text)
  cursor += [...text].length
  line = letters.join('')
  draw()
}
const old = (step: number) => {
  if (question) return
  const next = at + step
  if (next < 0 || next > session.history.length) return
  if (at === session.history.length) draft = line
  at = next
  set(session.history[at] ?? draft)
}

const KEYS: Record<string, () => void> = {
  '\r': enter,
  '\x7f': () => { if (cursor) { const l = [...line]; l.splice(cursor - 1, 1); set(l.join(''), cursor - 1) } },
  '\x1b[3~': () => { const l = [...line]; l.splice(cursor, 1); set(l.join(''), cursor) },
  '\x1b[D': () => { if (cursor) { cursor--; draw() } },
  '\x1b[C': () => { if (cursor < [...line].length) { cursor++; draw() } },
  '\x1b[H': () => { cursor = 0; draw() },
  '\x01': () => { cursor = 0; draw() },
  '\x1b[F': () => { cursor = [...line].length; draw() },
  '\x05': () => { cursor = [...line].length; draw() },
  '\x15': () => set([...line].slice(cursor).join(''), 0),
  '\x0b': () => set([...line].slice(0, cursor).join('')),
  '\x0c': () => { term.write('\x1b[2J\x1b[3J\x1b[H'); rows = 0; draw() },
  '\x1b[A': () => old(-1),
  '\x1b[B': () => old(1),
  '\t': () => {
    if (question) return
    const head = [...line].slice(0, cursor).join('')
    const rest = [...line].slice(cursor).join('')
    const found = complete(session, head)
    if (found.choices.length) { term.write(`\r\n${found.choices.slice(0, 60).join('  ')}\r\n`); rows = 0 }
    set(found.line + rest, [...found.line].length)
  },
}
term.onData(data => {
  if (props.closed) return
  if (data === '\x03') {
    waiting.length = 0
    if (stop) { const why = stop; stop = null; question = null; secret = false; why(new Stopped()); return }
    if (!running) { term.write('^C\r\n'); fresh() }
    return
  }
  if (running && !question) return
  if (KEYS[data]) return KEYS[data]()
  if (data.startsWith('\x1b')) return
  // Several lines pasted at once run one after the other.
  const [first, ...more] = data.replace(/\r\n?/g, '\n').split('\n').map(row => row.replace(/[\x00-\x1f\x7f]/g, ' ')) // eslint-disable-line no-control-regex
  type(first)
  if (more.length) { waiting.push(...more.filter((row, i) => row.trim() || i < more.length - 1)); enter() }
})
term.attachCustomKeyEventHandler(event => {
  const key = event.key.toLowerCase()
  if (event.ctrlKey && key === 'c' && term.hasSelection()) return false
  if (event.ctrlKey && key === 'v') return false
  // Shift+Tab leaves the terminal, for people who use only the keyboard.
  return !(event.shiftKey && event.key === 'Tab')
})

onMounted(() => {
  term.open(box.value!)
  term.textarea?.setAttribute('aria-label', props.label)
  observer = new ResizeObserver(() => { if (box.value?.clientWidth) fit.fit() })
  observer.observe(box.value!)
  if (box.value!.clientWidth) fit.fit()
  if (props.banner && box.value!.clientWidth && term.cols >= 60 && term.rows >= 10) term.write(BANNER)
  // Khmer letters do not fit the fixed cells of a terminal, so what it says itself is in English.
  term.write(`\x1b[90mSimulated machine ${props.host}. Type ${session.host.os === 'router' || session.host.os === 'switch' ? '?' : 'help'} to see its commands.\x1b[0m\r\n`, fresh)
})
onBeforeUnmount(() => {
  stop?.(new Stopped())
  observer?.disconnect()
  term.dispose()
})

defineExpose({
  id: props.id,
  focus: () => term.focus(),
  /** Types a command for the student, who then sees what a click has done. */
  run: (text: string) => { if (!running && !props.closed) { set(text); enter() } },
})
</script>

<template><div ref="box" class="h-full w-full overflow-hidden bg-[#11151c] py-2 pl-3" :data-term="id ?? host" @click="term.focus()" /></template>
