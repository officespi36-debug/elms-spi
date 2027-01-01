import { ref } from 'vue'
import { i18n } from '@/Services/i18n'

// A message is heard: a short chime made in the browser, and for most of them a voice that says it in the chosen
// language (public/sounds, recorded once with KiriTTS). Each person can turn both off on any message.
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
  else hush()
}

// ---- The voice
export type Words = 'welcome' | 'account' | 'done' | 'wrong' | 'plan' | 'lesson' | 'course' | 'hello' | 'working'
const clips = new Map<string, Promise<AudioBuffer>>()
const clip = (words: Words) => {
  const path = `/sounds/${i18n.locale.value === 'km' ? 'km' : 'en'}/${words}.mp3`
  if (!clips.has(path)) {
    const loading = fetch(path).then(answer => { if (!answer.ok) throw new Error(path); return answer.arrayBuffer() }).then(data => new OfflineAudioContext(1, 1, 48000).decodeAudioData(data))
    loading.catch(() => clips.delete(path))
    clips.set(path, loading)
  }
  return clips.get(path)!
}
/** Fetches the words while the person still waits, so that they come without a pause. */
export const prepare = (words: Words) => { if (soundOn.value && typeof OfflineAudioContext !== 'undefined') clip(words).catch(() => {}) }

const QUIET = 0.02
const LATE = 3000
const AGAIN = 20_000
const LOUD = 0.8
const said = new Map<Words, number>()
/** True while the voice is heard, so that the robot moves its mouth. */
export const talking = ref(false)
let voices: AudioBufferSourceNode[] = []
let voiceEnd = 0
const hush = () => { voices.forEach(voice => { try { voice.stop() } catch { /* already over */ } }); voices = []; voiceEnd = 0; talking.value = false }
const speak = async (words: Words) => {
  // Saving several things in a row is not read out every time.
  const at = Date.now()
  if (at - (said.get(words) ?? 0) < AGAIN) return
  said.set(words, at)
  const buffer = await clip(words).catch(() => null)
  if (!buffer || !soundOn.value || Date.now() - at > LATE) return
  const wave = buffer.getChannelData(0)
  const begin = Math.max(0, wave.findIndex(value => Math.abs(value) > QUIET) / buffer.sampleRate - 0.05)
  const peak = wave.reduce((most, value) => Math.max(most, Math.abs(value)), 0.1)
  const voice = context!.createBufferSource()
  const volume = context!.createGain()
  volume.gain.value = LOUD / peak
  voice.buffer = buffer
  voice.connect(volume).connect(context!.destination)
  // One sentence after the other, never two at once.
  const from = Math.max(context!.currentTime, chimeEnd, voiceEnd)
  voiceEnd = from + buffer.duration - begin + 0.15
  voice.start(from, begin)
  voices.push(voice)
  setTimeout(() => { if (voices.includes(voice)) talking.value = true }, (from - context!.currentTime) * 1000)
  voice.onended = () => { voices = voices.filter(other => other !== voice); if (!voices.length) talking.value = false }
}

let context: AudioContext | null = null
let chimeEnd = 0
const ring = (sound: Sound) => {
  const from = context!.currentTime + 0.02
  const [, start, length] = NOTES[sound].at(-1)!
  chimeEnd = from + start + length * 0.45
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

// ---- Browsers keep a page silent until the person has touched it. What was to be heard waits for the first touch.
const TOUCHES = ['pointerdown', 'pointerup', 'touchend', 'click', 'keydown']
const waiting = new Map<string, { until: number; sing: () => void }>()
/** True while something waits to be heard, so that the message can say how. */
export const silenced = ref(false)
const touched = () => {
  context ??= new AudioContext()
  // A finger counts only when it is lifted, a mouse when it is pressed: whichever works first.
  context.resume().then(() => {
    if (context!.state !== 'running') return
    TOUCHES.forEach(name => removeEventListener(name, touched, true))
    const now = [...waiting.values()].filter(row => row.until > Date.now())
    waiting.clear()
    silenced.value = false
    if (soundOn.value) now.forEach(row => row.sing())
  }).catch(() => {})
}
if (typeof window !== 'undefined' && typeof AudioContext !== 'undefined') TOUCHES.forEach(name => addEventListener(name, touched, { capture: true, passive: true }))

// Several messages at one moment make one sound.
let last = 0
/** @param patience how long the words still make sense, in ms. @returns whether it was heard now */
export async function play(sound: Sound | null, words?: Words, patience = 5000): Promise<boolean> {
  if (!soundOn.value || typeof AudioContext === 'undefined' || (sound && Date.now() - last < 600)) return false
  const at = Date.now()
  if (sound) last = at
  const sing = () => { if (sound) ring(sound); if (words) speak(words) }
  try {
    context ??= new AudioContext()
    if (context.state !== 'running') await Promise.race([context.resume(), new Promise(done => setTimeout(done, 400))])
    if (context.state === 'running') { sing(); return true }
    waiting.set(words ?? sound ?? '', { until: at + patience, sing })
    if (words) {
      prepare(words)
      silenced.value = true
      setTimeout(() => { if (![...waiting.values()].some(row => row.until > Date.now())) silenced.value = false }, patience + 50)
    }
  } catch { /* no sound on this device */ }
  return false
}

// ---- Signing in: the chime on the screen that says so, the words as well when the next page opens without a reload
// (a reload would cut them off; then the next page says them).
const ARRIVED = 'elms_arrived'
const GREETING = 60_000
interface Arrival { words: 'welcome' | 'account'; rung: boolean; said: boolean; at: number }
let now: Arrival | null = null
export async function welcome(words: Arrival['words'], stays: boolean) {
  const keep = () => { try { sessionStorage.setItem(ARRIVED, JSON.stringify(now)) } catch { /* no greeting then */ } }
  if (!now || Date.now() - now.at > 5000) now = { words, rung: false, said: false, at: Date.now() }
  const mine = now
  if (mine.said || (mine.rung && !stays)) return
  keep()
  const heard = await play(mine.rung ? null : 'welcome', stays ? mine.words : undefined, GREETING)
  mine.rung ||= heard
  mine.said ||= heard && stays
  keep()
}
/** Whether somebody has just signed in, told once. What was not heard yet is heard now. */
export function arrival(): boolean {
  try {
    const found: Arrival | null = JSON.parse(sessionStorage.getItem(ARRIVED) ?? 'null')
    sessionStorage.removeItem(ARRIVED)
    if (!found || Date.now() - found.at > 20_000) return false
    if (!found.said) play(found.rung ? null : 'welcome', found.words, GREETING)
    return true
  } catch { return false }
}
