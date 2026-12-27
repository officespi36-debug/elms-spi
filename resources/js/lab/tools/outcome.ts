import { cleanInputs, type L, type Row, type Tool } from './types'

export interface Fact { km: string; en: string; v: string }
/** ok is null when the lab has no right or wrong outcome. */
export interface Outcome { ok: boolean | null; summary: Fact[] }

const fact = (l: L, v: string | number): Fact => ({ km: (typeof l === 'string' ? l : l[0]).slice(0, 140), en: (typeof l === 'string' ? l : l[1]).slice(0, 140), v: String(v).slice(0, 140) })
const ofRows = (rows: Row[]): Outcome => {
  const judged = rows.filter(row => row.tone)
  return { ok: judged.length ? judged.every(row => row.tone === 'ok') : null, summary: [...judged.filter(row => row.tone === 'bad'), ...rows.filter(row => row.tone !== 'bad')].slice(0, 3).map(row => fact(row.l, row.v)) }
}

/** What a run came to, kept with the run so that the history can be read in both languages. */
export const outcomeOf = (tool: Tool, state: any): Outcome => {
  switch (tool.kind) {
    // Trying numbers is neither right nor wrong: exercises ask for bad cases too.
    case 'model': return { ...ofRows(tool.run(cleanInputs(tool, state.ran ?? state.v)).rows), ok: null }
    case 'sheet': {
      const result = tool.total?.(state)
      if (result?.rows.length) return ofRows(result.rows)
      const checks = tool.checks?.length ?? 0, done = state.done.filter(Boolean).length
      return { ok: checks ? done === checks : null, summary: [fact(['បានពិនិត្យ', 'Checked'], `${done}/${checks}`)] }
    }
    case 'quiz': {
      const right = tool.items.filter((item, i) => item.a[state.picked[i]]?.ok).length
      return { ok: right === tool.items.length, summary: [fact(['ពិន្ទុ', 'Score'], `${right}/${tool.items.length}`), fact(['បានឆ្លើយ', 'Answered'], `${state.picked.filter((pick: unknown) => pick !== null).length}/${tool.items.length}`)] }
    }
    case 'cards': {
      const known = tool.cards.filter(card => (state.recall[card.w] ?? 0) >= 2).length
      return { ok: known === tool.cards.length ? true : null, summary: [fact(['ចាំបាន', 'Known'], `${known}/${tool.cards.length}`)] }
    }
    case 'speak': return { ok: null, summary: [fact(['បានវាយតម្លៃ', 'Rated'], `${state.rated.filter(Boolean).length}/${tool.prompts.length}`)] }
    case 'shell': return { ok: null, summary: [fact(['ពាក្យបញ្ជា', 'Commands'], state.lines.length), ...(state.lines.length ? [fact(['ចុងក្រោយ', 'Last'], state.lines[state.lines.length - 1])] : [])] }
    case 'code': return { ok: null, summary: [fact(['លទ្ធផល', 'Output'], String(state.output).trim().split('\n').pop() || '—')] }
    case 'web': return { ok: null, summary: [fact('HTML', `${state.html.length}`), fact('CSS', `${state.css.length}`), fact('JavaScript', `${state.js.length}`)] }
    case 'algorithm': return { ok: null, summary: [fact(['របៀប', 'Method'], state.method)] }
  }
}

/** Whether there is anything to run yet. */
export const isEmpty = (tool: Tool, state: any) => {
  if (tool.kind === 'quiz') return state.picked.every((pick: unknown) => pick === null)
  if (tool.kind === 'shell') return !state.lines.length
  if (tool.kind === 'cards') return !Object.keys(state.recall).length
  if (tool.kind === 'speak') return !state.rated.some(Boolean)
  return false
}

/** The starting numbers, fields or program of an exercise. */
export const applyExercise = (state: any, set: any) => {
  if (!set) return
  const { v, f, ...rest } = set
  if (v) Object.assign(state.v, v)
  if (f) Object.assign(state.f, f)
  for (const key of Object.keys(rest)) if (key in state) state[key] = rest[key]
}
