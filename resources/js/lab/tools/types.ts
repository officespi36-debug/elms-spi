import { i18n } from '@/Services/i18n'

/** Khmer and English, or one text for both (English exercises, names). */
export type L = [km: string, en: string] | string
export const say = (text: L | undefined) => !text ? '' : typeof text === 'string' ? text : text[i18n.locale.value === 'km' ? 0 : 1]

export interface Row { l: L; v: string | number; tone?: 'ok' | 'bad' }
export interface Chart { x: (string | number)[]; xl: L; yl: L; lines: { l: L; y: number[] }[] }
export interface Result { rows: Row[]; chart?: Chart; note?: L }

interface Input { id: string; l: L; value: number | string; unit?: string; min?: number; max?: number; step?: number; options?: [string, L][] }
interface Column { id: string; l: L; type?: 'text' | 'number' | 'date' | 'time' | 'select'; options?: [string, L][]; min?: number }

/** Change numbers, see the outcome, and compare it with an earlier one. */
export interface ModelTool { kind: 'model'; about: L; inputs: Input[]; run: (v: any) => Result }
/** Questions with an explanation for every choice. */
export interface QuizTool {
  kind: 'quiz'
  passage?: L
  /** Read aloud by the browser; the student sees the text only after answering. */
  listen?: string
  minutes?: number
  items: { q: L; skill?: L; a: { t: L; ok?: boolean; why: L }[] }[]
  reflect: L
}
/** Forms and tables, with totals and checks worked out from them. */
export interface SheetTool {
  kind: 'sheet'
  brief?: L
  fields?: { id: string; l: L; type?: 'text' | 'area' | 'number' | 'date' | 'color' | 'select'; value?: string | number; options?: [string, L][]; min?: number }[]
  tables?: { id: string; l: L; cols: Column[]; rows: Record<string, string | number>[] }[]
  checks?: L[]
  total?: (s: any) => Result
}
/** Commands typed one at a time. create() gives a fresh system, so saved commands can be played again. */
export interface ShellTool { kind: 'shell'; about: L; prompt: string; tasks: L[]; samples: string[]; create: () => (line: string) => string }
/** Python in parts, run together in the isolated worker of the IT lab. */
export interface CodeTool { kind: 'code'; about: L; cells: { l: L; code: string }[] }
export interface CardTool { kind: 'cards'; cards: { w: string; km: string; ex: string }[] }
export interface SpeakTool { kind: 'speak'; prompts: { text: string; tip: L }[] }
export interface PlainTool { kind: 'web' | 'algorithm' }

export type Tool = ModelTool | QuizTool | SheetTool | ShellTool | CodeTool | CardTool | SpeakTool | PlainTool

export const num = (value: unknown) => { const n = Number(value); return Number.isFinite(n) ? n : 0 }
export const round = (value: number, digits = 1) => Number(value.toFixed(digits))
export const money = (value: number) => `$${value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
export const sum = (list: any[], pick: (row: any) => number) => list.reduce((total, row) => total + pick(row), 0)

/** A cleared or impossible number is brought back into its range for the calculation. */
export const cleanInputs = (tool: ModelTool, values: any): Record<string, any> => Object.fromEntries(tool.inputs.map(input => {
  if (input.options) return [input.id, values[input.id]]
  const n = Number(values[input.id])
  return [input.id, Math.min(input.max ?? Infinity, Math.max(input.min ?? -Infinity, values[input.id] === '' || !Number.isFinite(n) ? Number(input.value) : n))]
}))

/** What a tool holds before the student does anything. Everything in it can be saved as JSON. */
export const startOf = (tool: Tool): any => {
  switch (tool.kind) {
    case 'model': return { v: Object.fromEntries(tool.inputs.map(input => [input.id, input.value])), kept: null, ran: null }
    case 'quiz': return { picked: tool.items.map(() => null), reflection: '', left: null }
    case 'sheet': return {
      f: Object.fromEntries((tool.fields ?? []).map(field => [field.id, field.value ?? ''])),
      t: Object.fromEntries((tool.tables ?? []).map(table => [table.id, table.rows.map(row => ({ ...row }))])),
      done: (tool.checks ?? []).map(() => false),
    }
    case 'shell': return { lines: [] }
    case 'code': return { cells: tool.cells.map(cell => cell.code), output: '' }
    case 'cards': return { recall: {} }
    case 'speak': return { rated: tool.prompts.map(() => 0), notes: '' }
    case 'web': return { html: '<h1>Saint Paul Institute</h1>\n<p id="count">0</p>\n<button onclick="add()">Add</button>', css: 'body { font-family: sans-serif; padding: 24px }\nbutton { padding: 10px 20px }', js: "let n = 0\nfunction add() {\n  n += 1\n  document.getElementById('count').textContent = n\n}", width: 'full' }
    case 'algorithm': return { method: 'bubble', numbers: '42, 17, 8, 99, 23, 56, 4, 71', target: 23 }
  }
}
