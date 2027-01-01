import { i18n } from '@/Services/i18n'
import { formatMoment } from '@/composables/cambodiaTime'
import type { Fact } from '@/lab/tools/outcome'

export interface Text { km: string; en: string }
export interface Exercise { id: string; title: Text; steps: Text[]; set: any; tool?: string }
export interface Run { id: number; tool: string; exercise: Text | null; ok: boolean | null; summary: Fact[]; ms: number; at: string }
export type SentStatus = 'submitted' | 'returned' | 'graded'
export interface Sent {
  id: number; project_id: number | null; tool: string; exercise: Text | null; title: string; status: SentStatus
  course: (Text & { id: number }) | null; score: number | null; feedback: string | null; at: string; answered_at: string | null; href: string | null
}
export interface Course extends Text { id: number; teacher: Text | null }
export interface Work { runs: Run[]; sent: Sent[]; courses: Course[] }

export const isKm = () => i18n.locale.value === 'km'
export const t = (km: string, en: string) => (isKm() ? km : en)
export const say = (text: Text | null | undefined) => (text ? t(text.km, text.en) : '')
export const when = (iso: string | null, time = true) => (iso ? formatMoment(iso, isKm(), time) : '')
export const points = (score: number | null) => (score === null ? '—' : String(Math.round(score * 100) / 100))
export const glyph = (name: string) => `/images/glyphs/${name}.svg`

export const PROGRAMS = [
  { key: 'AG', slug: 'agronomy', km: 'កសិកម្ម', en: 'Agriculture', image: glyph('agriculture') },
  { key: 'SW', slug: 'social-work', km: 'សង្គមកិច្ច', en: 'Social Work', image: glyph('social') },
  { key: 'ENG', slug: 'english', km: 'អក្សរសាស្ត្រអង់គ្លេស', en: 'English Literature', image: glyph('english') },
  { key: 'TUM', slug: 'tourism', km: 'ទេសចរណ៍', en: 'Tourism', image: glyph('tourism') },
  { key: 'IT', slug: 'it', km: 'ព័ត៌មានវិទ្យា', en: 'IT', image: glyph('code') },
] as const
// The line around a program's card, in the colour of its icon.
const EDGES: Record<string, string> = { IT: '#a78bff', SW: '#f06fb4', TUM: '#46c2b6', AG: '#6fcf5f', ENG: '#a78bff' }
export const edgeOfProgram = (key: string) => EDGES[key] ?? '#4d9bff'
export const programOf = (key: string | null) => PROGRAMS.find(row => row.key === key)

const tech = (name: string) => `/images/tech/${name}.svg`
const LAB_IMAGES: Record<string, string> = {
  'AG-L01': glyph('agriculture'), 'AG-L02': glyph('soil'), 'AG-L03': glyph('water'), 'AG-L04': glyph('inspect'), 'AG-L05': glyph('coins'), 'AG-L06': glyph('weather'), 'AG-L07': glyph('box'), 'AG-L08': glyph('shield'),
  'SW-L01': glyph('folder'), 'SW-L02': glyph('assignment'), 'SW-L03': glyph('survey'), 'SW-L04': glyph('discussion'), 'SW-L05': glyph('route'), 'SW-L06': glyph('pen'), 'SW-L07': glyph('scales'), 'SW-L08': glyph('target'),
  'ENG-L01': glyph('headphones'), 'ENG-L02': glyph('mic'), 'ENG-L03': glyph('english'), 'ENG-L04': glyph('cards'), 'ENG-L05': glyph('book'), 'ENG-L06': glyph('pen'), 'ENG-L07': glyph('discussion'), 'ENG-L08': glyph('exam'),
  'TUM-L01': glyph('bed'), 'TUM-L02': glyph('route'), 'TUM-L03': glyph('bell'), 'TUM-L04': glyph('key'), 'TUM-L05': glyph('mic'), 'TUM-L06': glyph('coins'), 'TUM-L07': glyph('smile'), 'TUM-L08': glyph('leaf'),
  'LAB-01': tech('javascript'), 'LAB-02': glyph('web'), 'LAB-03': glyph('terminal'), 'LAB-04': tech('python'), 'LAB-05': glyph('database'), 'LAB-06': glyph('design'), 'LAB-07': glyph('network'), 'LAB-08': glyph('results'), 'LAB-09': glyph('server'),
  'LAB-10': tech('git'), 'LAB-11': glyph('router'), 'LAB-12': glyph('shield'), 'LAB-13': glyph('survey'), 'LAB-14': glyph('ai'), 'LAB-15': glyph('inspect'), 'LAB-16': glyph('design'), 'LAB-17': glyph('switch'), 'LAB-18': glyph('chip'),
}
export const labImage = (code: string) => LAB_IMAGES[code] ?? glyph('lab')

export const statusName = (status: SentStatus) => ({ submitted: t('រង់ចាំគ្រូ', 'Waiting for the teacher'), returned: t('ត្រូវកែ', 'Changes asked'), graded: t('បានពិន្ទុ', 'Graded') })[status]
export const spent = (ms: number) => (ms ? `${(ms / 1000).toFixed(ms < 10000 ? 1 : 0)} s` : '')
