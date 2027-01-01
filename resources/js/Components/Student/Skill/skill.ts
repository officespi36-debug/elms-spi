import type { LabLanguage } from '@/lab/runner'
import { i18n } from '@/Services/i18n'

export interface Text { km: string; en: string | null }
export type Level = 'easy' | 'medium' | 'hard'
export interface ExerciseHead {
  slug: string
  program: string
  title: Text
  about: Text
  level: Level
  minutes: number
  xp: number
}
export interface CatalogueRow extends ExerciseHead {
  questions: number
  tries: number
  best: number | null
  passed: boolean
  open: boolean
  last_at: string | null
}
export interface Try {
  id: number
  number: number
  slug: string
  title: Text
  program: string
  level: Level
  percent: number
  passed: boolean
  xp: number
  hints: number
  seconds: number
  at: string
}

export type Choice = Text & { id: string }
export interface Table { name: string; columns: string[]; rows: Array<Array<string | number | null>> }
export interface Question {
  no: number
  prompt: Text
  points: number
  hints: number
  kind: 'choice' | 'text' | 'match' | 'order' | 'sql' | 'program'
  options?: Choice[]
  left?: Choice[]
  right?: Choice[]
  steps?: Choice[]
  tables?: Table[]
  language?: LabLanguage
  starter?: string
  inputs?: string[]
  example?: string
}
export type Answer = string | string[] | Record<string, string> | { code: string; outputs: string[] }
export interface Review extends Try {
  answersShown: boolean
  items: Array<{ no: number; part: number; answer: Answer | null; right: Answer | null; why: Text | null; hint: Text | null }> | null
}

export const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
export const say = (text: Text | null | undefined) => (text ? t(text.km, text.en || text.km) : '')
export const levelName = (level: Level) => ({ easy: t('ងាយ', 'Easy'), medium: t('មធ្យម', 'Medium'), hard: t('ពិបាក', 'Hard') })[level]

const GLYPHS: Record<string, string> = { it: 'code', sw: 'social', ag: 'agriculture', eng: 'english', tum: 'tourism' }
export const glyph = (name: string) => `/images/glyphs/${name}.svg`
export const programGlyph = (program: string) => glyph(GLYPHS[program] ?? 'practice')
export const LANGUAGE_ICONS: Record<string, string> = { sql: glyph('database'), python: '/images/tech/python.svg', javascript: '/images/tech/javascript.svg', c: '/images/tech/c.svg' }
// What an exercise is about, so that those of one program can be told apart.
const TOPICS: Record<string, string> = {
  'rice-pest-image-id': 'inspect', 'soil-and-fertiliser': 'soil', 'field-calculations': 'math',
  'present-tense-fill': 'pen', 'linking-ideas': 'link', 'conditionals-passive': 'book',
  'ethical-case-study': 'scales', 'listening-skills': 'discussion', 'case-management': 'folder',
  'tour-itinerary-order': 'route', 'guest-service': 'smile', 'tour-costing': 'coins',
}
export const topicGlyph = (slug: string) => LANGUAGE_ICONS[slug.split('-')[0]] ?? (TOPICS[slug] ? glyph(TOPICS[slug]) : undefined)
export const exerciseGlyph = (row: { slug: string; program: string }) => topicGlyph(row.slug) ?? programGlyph(row.program)

export const spent = (seconds: number) => {
  const minutes = Math.floor(seconds / 60)
  return minutes ? t(`${minutes} នាទី`, `${minutes} min`) : t(`${seconds} វិនាទី`, `${seconds} sec`)
}

export async function send<T>(url: string, method: 'POST' | 'PUT', body: unknown, keepalive = false): Promise<T> {
  const response = await fetch(url, {
    method,
    keepalive,
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '' },
    body: JSON.stringify(body),
  })
  if (!response.ok) throw new Error(String(response.status))
  return response.json()
}
export const problem = (error: unknown) => {
  const status = error instanceof Error ? error.message : ''
  if (status === '419' || status === '401') return t('វគ្គចូលប្រើបានផុតកំណត់។ សូមផ្ទុកទំព័រឡើងវិញ។', 'Your session has ended. Please reload the page.')
  if (status === '429') return t('លឿនពេកបន្តិច។ សូមរង់ចាំមួយនាទី រួចសាកម្តងទៀត។', 'That was a little too fast. Wait a minute and try again.')
  return t('មិនអាចភ្ជាប់បានទេ។ ចម្លើយនៅលើទំព័រនេះដដែល សូមសាកម្តងទៀត។', 'No connection. Your answers are still on this page; please try again.')
}
