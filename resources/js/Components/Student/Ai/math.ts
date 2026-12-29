import { shallowRef } from 'vue'

// Formulas in an answer. They arrive as LaTeX in <span class="math">; KaTeX draws them and is loaded only when one is there.
const safe = (text: string) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const plain = (html: string) => html.replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&amp;/g, '&')

// The same rules as App\Support\AiMath on the server, for the answer while it is being written.
const CODE = /(```[\s\S]*?(?:```|$)|`[^`\n]*`)/
const FORMULA = /\\\[([\s\S]{1,2000}?)\\\]|\\\(([\s\S]{1,800}?)\\\)|\$\$([\s\S]{1,2000}?)\$\$|\$(?=\S)([^$\n]{1,500}?)(?<=\S)\$(?!\d)/g
const isFormula = (tex: string) => /[=+^_\\<>×÷]|\d\s*[a-z]\b|^[-−]?\d+(?:[.,]\d+)*%?$|^[-−(\d][\d\s().,/*−-]*$|^[-−]?[A-Za-z0-9()/]{1,12}'?$/.test(tex)

/** Runs `toHtml` on the text with the formulas taken out, then puts them back. */
export const aroundMath = (text: string, toHtml: (text: string) => string) => {
  const kept: string[] = []
  const parts = text.split(CODE).map((part, i) => (i % 2 ? part : part.replace(FORMULA, (whole, block?: string, inline?: string, display?: string, dollar?: string) => {
    if (dollar !== undefined && !isFormula(dollar)) return whole
    kept.push(`<span class="math"${block !== undefined || display !== undefined ? ' data-display' : ''}>${safe((block ?? inline ?? display ?? dollar ?? '').trim())}</span>`)
    return `\uE000${kept.length - 1}\uE001`
  })))
  // A formula still being written is not shown half.
  const last = parts.length - 1
  if (last % 2 === 0) parts[last] = parts[last].replace(/(?:\$\$|\\\[)(?![\s\S]*(?:\$\$|\\\]))[\s\S]*$/, '').replace(/\$[^$\n\s][^$\n]{0,120}$/, '')
  return toHtml(parts.join('')).replace(/\uE000(\d+)\uE001/g, (_, no) => kept[Number(no)] ?? '')
}

type Draw = (tex: string, display: boolean) => string
const draw = shallowRef<Draw | null>(null)
let loading: Promise<void> | null = null
const load = () => {
  loading ??= Promise.all([import('katex'), import('katex/dist/katex.min.css')]).then(async ([katex]) => {
    // @ts-expect-error the chemistry part comes without types
    await import('katex/contrib/mhchem')
    draw.value = (tex, displayMode) => katex.default.renderToString(tex, { displayMode, throwOnError: false, strict: false, errorColor: 'currentColor', maxExpand: 300, maxSize: 20, macros: { '\\mk': '\\htmlClass{mk}{#1}', '\\mb': '\\htmlClass{mb}{#1}' }, trust: use => use.command === '\\htmlClass' && ['mk', 'mb'].includes(use.class) })
  }).catch(() => { loading = null })
}
const drawn = new Map<string, string>()

// A line cut before each = or ≈ that is not inside a group: ['d', '= v \times t', '= 80'].
const cut = (tex: string) => {
  const parts = ['']
  let depth = 0
  for (let i = 0; i < tex.length; i++) {
    const about = depth === 0 && /^\\approx(?![a-zA-Z])/.test(tex.slice(i))
    if (about || (tex[i] === '=' && depth === 0)) parts.push('')
    const length = about ? 7 : tex[i] === '\\' ? 2 : 1
    if (length === 1) depth += tex[i] === '{' ? 1 : tex[i] === '}' ? -1 : 0
    parts[parts.length - 1] += tex.slice(i, i + length)
    i += length - 1
  }
  return parts
}
// Lines of a calculation stand under each other at the = sign, as on a board; a = b = c takes a line for each step.
const LINES = /(?:<span class="math" data-display>[^<]*<\/span>\s*(?:<br\s*\/?>\s*|<\/p>\s*<p>\s*)?)+/g
const aligned = (html: string) => html.replace(LINES, block => {
  const lines = [...block.matchAll(/data-display>([^<]*)</g)].map(m => cut(plain(m[1].trim())))
  if (lines.some(line => line.length < 2 || /\\begin|\\\\|\\left|\\ce|&/.test(line.join('')) || !line[0].trim()) || (lines.length === 1 && lines[0].length < 3)) return block
  const rows = lines.flatMap(([left, ...rest]) => rest.map((part, i) => `${i ? '' : left}&${part}`))
  const rest = /(?:<br\s*\/?>\s*|<\/p>\s*<p>\s*)$/.exec(block)?.[0] ?? ''
  return `<span class="math" data-display>${safe(`\\begin{aligned}${rows.join('\\\\[.5em]')}\\end{aligned}`)}</span>${rest}`
})
/** Draws the formulas in safe HTML; until KaTeX is there their text stays. */
export const withMath = (html: string) => {
  if (!html.includes('class="math"')) return html
  const pen = draw.value
  if (!pen) { load(); return html }
  return aligned(html).replace(/<span class="math"( data-display)?>([\s\S]*?)<\/span>/g, (whole, display: string | undefined, tex: string) => {
    let done = drawn.get(whole)
    if (done === undefined) {
      done = `<span class="math"${display ?? ''}>${pen(plain(tex), !!display)}</span>`
      if (drawn.size > 800) drawn.clear()
      drawn.set(whole, done)
    }
    return done
  })
}
