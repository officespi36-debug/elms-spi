import { ref } from 'vue'

// The short sounds that come with a message: signed in, done, wrong, and news. They are made in the browser,
// so there is no file to fetch. Each person can turn them off on any message.
export type Sound = 'welcome' | 'done' | 'wrong' | 'news'

// [Hz, start in seconds, length in seconds]
const NOTES: Record<Sound, [number, number, number][]> = {
  welcome: [[523.25, 0, 0.35], [659.25, 0.12, 0.35], [783.99, 0.24, 0.4], [1046.5, 0.38, 0.7]],
  done: [[783.99, 0, 0.25], [1174.66, 0.1, 0.5]],
  wrong: [[311.13, 0, 0.22], [233.08, 0.16, 0.42]],
  news: [[880, 0, 0.45]],
}
const KEY = 'elms_sound'
const read = () => { try { return localStorage.getItem(KEY) !== 'off' } catch { return true } }
export const soundOn = ref(read())
export const setSound = (on: boolean) => {
  soundOn.value = on
  try { localStorage.setItem(KEY, on ? 'on' : 'off') } catch { /* kept for this page only */ }
  if (on) play('done')
}

let context: AudioContext | null = null
const ring = (sound: Sound) => {
  const from = context!.currentTime + 0.02
  for (const [pitch, start, length] of NOTES[sound]) {
    const tone = context!.createOscillator()
    const volume = context!.createGain()
    tone.type = 'triangle'
    tone.frequency.value = pitch
    volume.gain.setValueAtTime(0.0001, from + start)
    volume.gain.exponentialRampToValueAtTime(0.16, from + start + 0.015)
    volume.gain.exponentialRampToValueAtTime(0.0001, from + start + length)
    tone.connect(volume).connect(context!.destination)
    tone.start(from + start)
    tone.stop(from + start + length)
  }
}

// Several messages at one moment make one sound.
let last = 0
const WAIT = 5000
/** @returns whether it was heard; browsers keep a page silent until the person has touched it. */
export async function play(sound: Sound): Promise<boolean> {
  if (!soundOn.value || typeof AudioContext === 'undefined' || Date.now() - last < 600) return false
  const at = last = Date.now()
  try {
    context ??= new AudioContext()
    if (context.state !== 'running') await Promise.race([context.resume(), new Promise(done => setTimeout(done, 400))])
    if (context.state === 'running') { ring(sound); return true }
    // Coming back from Google: rung at the first touch, but only while the message is still there.
    const touch = () => {
      removeEventListener('pointerdown', touch, true)
      removeEventListener('keydown', touch, true)
      if (Date.now() - at < WAIT && soundOn.value) context!.resume().then(() => ring(sound)).catch(() => {})
    }
    addEventListener('pointerdown', touch, true)
    addEventListener('keydown', touch, true)
  } catch { /* no sound on this device */ }
  return false
}

// ---- Signing in: heard on the screen that says so, and told once more on the first page after it.
const ARRIVED = 'elms_arrived'
let welcomed = 0
export async function welcome() {
  if (Date.now() - welcomed < 5000) return
  welcomed = Date.now()
  const keep = (heard: boolean) => { try { sessionStorage.setItem(ARRIVED, JSON.stringify({ heard, at: Date.now() })) } catch { /* no greeting then */ } }
  keep(false)
  if (await play('welcome')) keep(true)
}
/** Whether somebody has just signed in, told once. */
export function arrival(): { heard: boolean } | null {
  try {
    const found = JSON.parse(sessionStorage.getItem(ARRIVED) ?? 'null')
    sessionStorage.removeItem(ARRIVED)
    return found && Date.now() - found.at < 20_000 ? found : null
  } catch { return null }
}
