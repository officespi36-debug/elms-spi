<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef } from 'vue'
import { Terminal } from '@xterm/xterm'
import { FitAddon } from '@xterm/addon-fit'
import '@xterm/xterm/css/xterm.css'

// Shows what programs print, and takes the lab's own commands (run, ls, open ...).
const emit = defineEmits<{ command: [line: string] }>()

const host = useTemplateRef<HTMLElement>('host')
const terminal = new Terminal({
  convertEol: true,
  cursorBlink: false,
  fontSize: 13,
  screenReaderMode: true,
  scrollback: 5000,
  theme: { background: '#0f172a', foreground: '#e2e8f0', cursor: '#e2e8f0', red: '#fca5a5', green: '#86efac', brightBlack: '#94a3b8' },
})
const fit = new FitAddon()
terminal.loadAddon(fit)

const PROMPT = '\x1b[32mlab $\x1b[0m '
const history: string[] = []
let at = 0
let line = ''
let busy = false
let observer: ResizeObserver | undefined

const replaceLine = (next: string) => {
  line = next
  terminal.write(`\r\x1b[2K${PROMPT}${line}`)
}

terminal.onData(data => {
  if (busy) {
    if (data === '\x03') emit('command', 'stop')
    return
  }
  if (data === '\r') {
    const entered = line.trim()
    line = ''
    terminal.write('\r\n')
    if (entered) {
      history.push(entered)
      at = history.length
      emit('command', entered)
    } else terminal.write(PROMPT)
  } else if (data === '\x7f') replaceLine([...line].slice(0, -1).join(''))
  else if (data === '\x03') replaceLine('')
  else if (data === '\x1b[A' && at > 0) replaceLine(history[--at])
  else if (data === '\x1b[B' && at < history.length) replaceLine(history[++at] ?? '')
  else if (!data.startsWith('\x1b')) {
    const text = data.replace(/[\r\n]+/g, ' ').replace(/[\x00-\x1f\x7f]/g, '')
    line += text
    terminal.write(text)
  }
})

onMounted(() => {
  terminal.open(host.value!)
  observer = new ResizeObserver(() => { if (host.value?.clientWidth) fit.fit() })
  observer.observe(host.value!)
  terminal.write(PROMPT)
})
onBeforeUnmount(() => {
  observer?.disconnect()
  terminal.dispose()
})

defineExpose({
  // Starts a block of output; what was half typed stays out of it.
  begin(title: string) {
    busy = true
    line = ''
    terminal.write(`\r\x1b[2K\x1b[90m${title}\x1b[0m\r\n`)
  },
  write(text: string, error = false) {
    terminal.write(error ? `\x1b[31m${text}\x1b[0m` : text)
  },
  end(note = '', ok = true) {
    busy = false
    // Written text is handled later, so the cursor is only right once the queue is empty.
    terminal.write('', () => {
      const newLine = terminal.buffer.active.cursorX > 0 ? '\r\n' : ''
      terminal.write(`${note ? `${newLine}\x1b[${ok ? 90 : 31}m${note}\x1b[0m\r\n` : newLine}${PROMPT}`)
    })
  },
  clear() {
    terminal.reset()
    line = ''
    if (!busy) terminal.write(PROMPT)
  },
})
</script>

<template>
  <div ref="host" class="h-full w-full overflow-hidden bg-slate-900 p-3" />
</template>
