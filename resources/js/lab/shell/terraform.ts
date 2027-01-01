import { hash } from './hash'
import type { Cmd } from './linux'
import { baseOf, parentOf } from './world'

// A small Terraform: variables, locals, outputs and the resource local_file, which really makes files.
type Value = string | number | boolean | null | Value[] | { [key: string]: Value }
interface Block { type: string; labels: string[]; body: Body; file: string; line: number }
interface Body { attrs: Record<string, Expr>; blocks: Block[] }
type Scope = (path: Array<string | number>) => Value
type Expr = (scope: Scope) => Value
interface Saved { type: string; name: string; values: Record<string, Value> }
interface State { version: 4; serial: number; outputs: Record<string, Value>; resources: Saved[] }
class TfError extends Error {}
/** A value that is known only after the change has been made. */
const LATER = '(known after apply)'

const text = (v: Value): string => (v === null ? '' : typeof v === 'object' ? JSON.stringify(v) : String(v))
const FUNCTIONS: Record<string, (...args: Value[]) => Value> = {
  upper: a => text(a).toUpperCase(), lower: a => text(a).toLowerCase(), length: a => (typeof a === 'string' || Array.isArray(a) ? a.length : Object.keys(a ?? {}).length),
  join: (a, b) => (b as Value[]).map(text).join(text(a)), tostring: a => text(a), jsonencode: a => JSON.stringify(a), trimspace: a => text(a).trim(),
  // The types of variables.
  list: () => 'list', set: () => 'set', map: () => 'map', object: () => 'object',
}
const parse = (source: string, file: string): Block[] => {
  let i = 0
  const line = () => source.slice(0, i).split('\n').length
  const stop = (why: string): never => { throw new TfError(`Error: ${why}\n\n  on ${file} line ${line()}`) }
  const gap = (rows = true) => { for (;;) { const m = source.slice(i).match(rows ? /^(?:\s+|#[^\n]*|\/\/[^\n]*|\/\*[\s\S]*?\*\/)/ : /^(?:[ \t]+|#[^\n]*|\/\/[^\n]*)/); if (!m) return; i += m[0].length } }
  const word = () => { const m = source.slice(i).match(/^[A-Za-z_][\w-]*/); if (m) i += m[0].length; return m?.[0] }
  const eat = (ch: string) => { gap(); if (source.startsWith(ch, i)) { i += ch.length; return true } return false }
  const quoted = (): Expr => {
    const parts: Expr[] = []
    let plain = ''
    const push = () => { const now = plain; parts.push(() => now); plain = '' }
    for (;;) {
      if (i >= source.length || source[i] === '\n') stop('Unterminated string: the quote is not closed')
      if (source[i] === '"') { i++; push(); return scope => parts.map(p => text(p(scope))).join('') }
      if (source[i] === '\\') { plain += ({ n: '\n', t: '\t', '"': '"', '\\': '\\' } as Record<string, string>)[source[i + 1]] ?? source[i + 1]; i += 2 } else if (source.startsWith('${', i)) { i += 2; push(); parts.push(value()); if (!eat('}')) stop('Missing } after ${') } else plain += source[i++]
    }
  }
  const single = (): Expr => {
    gap()
    if (source[i] === '"') { i++; return quoted() }
    const here = source.slice(i).match(/^<<(-?)(\w+)\n([\s\S]*?)\n?[ \t]*\2(?=\n|$)/)
    if (here) {
      i += here[0].length
      const rows = here[3].split('\n')
      const cut = here[1] ? Math.min(...rows.filter(r => r.trim()).map(r => r.match(/^ */)![0].length)) : 0
      const inner = `"${rows.map(r => r.slice(Number.isFinite(cut) ? cut : 0)).join('\n').replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/\n/g, '\\n')}\\n"`
      const outer = { source, i }
      source = inner; i = 1
      const made = quoted()
      ;({ source, i } = outer)
      return made
    }
    const no = source.slice(i).match(/^-?\d+(\.\d+)?/)
    if (no) { i += no[0].length; return () => Number(no[0]) }
    if (eat('[')) { const list: Expr[] = []; while (!eat(']')) { if (i >= source.length) stop('Missing ]'); list.push(value()); eat(',') } return scope => list.map(x => x(scope)) }
    if (eat('{')) {
      const list: [string, Expr][] = []
      while (!eat('}')) {
        if (i >= source.length) stop('Missing }')
        const key = source[i] === '"' ? (i++, text(quoted()(() => ''))) : word() ?? stop('Invalid key in a map')
        if (!eat('=') && !eat(':')) stop('Missing = in a map')
        list.push([key, value()])
        eat(',')
      }
      return scope => Object.fromEntries(list.map(([k, x]) => [k, x(scope)]))
    }
    if (eat('(')) { const x = value(); if (!eat(')')) stop('Missing )'); return x }
    const name = word()
    if (!name) return stop('Invalid expression: a value is expected here')
    if (name === 'true' || name === 'false') return () => name === 'true'
    if (name === 'null') return () => null
    if (/^(string|number|bool|any)$/.test(name)) return () => name
    if (source[i] === '(') {
      i++
      const args: Expr[] = []
      while (!eat(')')) { if (i >= source.length) stop('Missing )'); args.push(value()); eat(',') }
      if (!Object.hasOwn(FUNCTIONS, name)) stop(`Call to unknown function "${name}" (this simulator has: ${Object.keys(FUNCTIONS).join(', ')})`)
      return scope => FUNCTIONS[name](...args.map(x => x(scope)))
    }
    const path: Array<string | number> = [name]
    for (;;) {
      if (source[i] === '.') { i++; path.push(word() ?? stop('Invalid reference')) } else if (source[i] === '[') { i++; const x = value()(() => stop('Only a number or a text can stand here')); if (!eat(']')) stop('Missing ]'); path.push(x as string | number) } else break
    }
    if (path.length < 2) stop(`Invalid reference: "${name}" alone means nothing. A text needs quotes: "${name}"`)
    return scope => scope(path)
  }
  function value(): Expr {
    const left = single()
    gap(false)
    const op = source.slice(i).match(/^(==|!=|\+|-|\*|\?)/)?.[0]
    if (!op) return left
    i += op.length
    if (op === '?') { const yes = value(); if (!eat(':')) stop('Missing : after ?'); const no = value(); return scope => (left(scope) ? yes(scope) : no(scope)) }
    const right = single()
    const both: Expr = scope => { const [a, b] = [left(scope), right(scope)]; return op === '==' ? a === b : op === '!=' ? a !== b : op === '+' ? Number(a) + Number(b) : op === '-' ? Number(a) - Number(b) : Number(a) * Number(b) }
    if (!eat('?')) return both
    const yes = value()
    if (!eat(':')) stop('Missing : after ?')
    const no = value()
    return scope => (both(scope) ? yes(scope) : no(scope))
  }
  const body = (inside: boolean): Body => {
    const made: Body = { attrs: {}, blocks: [] }
    for (;;) {
      gap()
      if (i >= source.length) { if (inside) stop('Missing }: a block is not closed'); return made }
      if (source[i] === '}') { if (!inside) stop('A } without its {'); i++; return made }
      const at = line()
      const name = word() ?? stop(`Invalid character "${source[i]}"`)
      gap(false)
      if (source[i] === '=' && source[i + 1] !== '=') { i++; if (made.attrs[name]) stop(`The argument "${name}" was already set`); made.attrs[name] = value(); gap(false); if (i < source.length && !'\n}\r'.includes(source[i])) stop('Missing newline after argument'); continue }
      const labels: string[] = []
      for (gap(false); source[i] === '"' || /[A-Za-z_]/.test(source[i] ?? ''); gap(false)) labels.push(source[i] === '"' ? (i++, text(quoted()(() => ''))) : word()!)
      if (source[i] !== '{') stop(`Argument or block definition required: write ${name} = VALUE, or ${name} { ... }`)
      i++
      made.blocks.push({ type: name, labels, body: body(true), file, line: at })
    }
  }
  return body(false).blocks
}

const show = (v: Value, lead = ''): string => (v === LATER ? LATER : Array.isArray(v) ? `[${v.map(x => show(x)).join(', ')}]` : v && typeof v === 'object' ? `{\n${Object.entries(v).map(([k, x]) => `${lead}  ${k} = ${show(x, `${lead}  `)}`).join('\n')}\n${lead}}` : typeof v === 'string' ? JSON.stringify(v) : String(v))

export const terraform = async (c: Cmd): Promise<number> => {
  const { host } = c
  const dir = c.s.place.cwd
  const at = (name: string) => `${dir === '/' ? '' : dir}/${name}`
  const args = c.args.map(a => a.replace(/^--/, '-'))
  const out = (row: string) => c.out(`${row}\n`)
  const given: Record<string, string> = {}
  for (let i = 0; i < args.length;) {
    const m = args[i].match(/^-var(?:=(.*))?$/)
    if (!m) { i++; continue }
    const row = m[1] ?? args[i + 1] ?? ''
    args.splice(i, m[1] === undefined ? 2 : 1)
    const [k, v] = row.split(/=(.*)/s)
    given[k] = (v ?? '').replace(/^"(.*)"$/, '$1')
  }
  const flag = (name: string) => { const i = args.indexOf(name); if (i < 0) return false; args.splice(i, 1); return true }
  const yes = flag('-auto-approve')
  flag('-no-color')
  const verb = args.shift() ?? ''
  const sources = () => Object.keys(host.files).filter(p => parentOf(p) === dir && p.endsWith('.tf') && !host.files[p].d).sort()
  const stateOf = (): State => { try { return JSON.parse(host.files[at('terraform.tfstate')]?.c ?? '') as State } catch { return { version: 4, serial: 0, outputs: {}, resources: [] } } }
  const keep = (state: State) => c.write(at('terraform.tfstate'), `${JSON.stringify({ ...state, serial: state.serial + 1 }, null, 2)}\n`)

  /** Reads the files and works out what they ask for. */
  const wanted = (askFor = true) => {
    const files = sources()
    if (!files.length) throw new TfError('Error: No configuration files\n\nThe directory has no Terraform configuration files (*.tf).')
    const blocks = files.flatMap(p => parse(host.files[p].c ?? '', baseOf(p)))
    const where = (b: Block) => `\n\n  on ${b.file} line ${b.line}, in ${b.type} ${b.labels.map(l => `"${l}"`).join(' ')}`
    const pick = (type: string, count: number) => blocks.filter(b => b.type === type).map(b => { if (b.labels.length !== count) throw new TfError(`Error: Missing name for ${type}: it needs ${count} label${count > 1 ? 's' : ''} in quotes${where(b)}`); return b })
    for (const b of blocks) if (!['terraform', 'provider', 'variable', 'locals', 'output', 'resource'].includes(b.type)) throw new TfError(`Error: Unsupported block type\n\nBlocks of type "${b.type}" are not expected here.${where(b)}`)
    const vars: Record<string, Value> = {}
    const fromFile = host.files[at('terraform.tfvars')]?.c
    const tfvars: Record<string, Expr> = {}
    if (fromFile) for (const b of parse(`x {\n${fromFile}\n}`, 'terraform.tfvars')) Object.assign(tfvars, b.body.attrs)
    const nothing: Scope = path => { throw new TfError(`Error: Variables not allowed: ${path.join('.')} cannot be used here`) }
    const names = pick('variable', 1)
    for (const k of Object.keys(given)) if (!names.some(b => b.labels[0] === k)) throw new TfError(`Error: Value for undeclared variable\n\nA variable named "${k}" was given on the command line, but the configuration does not declare it.`)
    for (const b of names) {
      const name = b.labels[0]
      const type = b.body.attrs.type?.(nothing)
      const raw = Object.hasOwn(given, name) ? given[name] : tfvars[name] ? tfvars[name](nothing) : b.body.attrs.default ? b.body.attrs.default(nothing) : undefined
      if (raw === undefined && askFor) throw new TfError(`Error: No value for required variable\n\nThe variable "${name}" is not set. Give it with -var "${name}=VALUE", or in terraform.tfvars.${where(b)}`)
      vars[name] = raw === undefined ? '' : type === 'number' && typeof raw === 'string' && /^-?\d+$/.test(raw) ? Number(raw) : raw
    }
    const locals: Record<string, Expr> = Object.assign({}, ...blocks.filter(b => b.type === 'locals').map(b => b.body.attrs))
    const found: Array<{ block: Block; count: number | null }> = []
    const state = stateOf()
    const scope = (index: number | null, deep = 0): Scope => path => {
      if (deep > 20) throw new TfError('Error: Cycle: these values need each other')
      const [first, second, ...rest] = path
      const into = (v: Value, more: Array<string | number>): Value => more.reduce<Value>((x, k) => { const y = (x as Record<string, Value> | null)?.[k as string]; if (y === undefined) throw new TfError(`Error: Unsupported attribute: "${k}" does not exist in ${path.join('.')}`); return y }, v)
      if (first === 'var') { if (!Object.hasOwn(vars, second)) throw new TfError(`Error: Reference to undeclared input variable\n\nAn input variable with the name "${second}" has not been declared.`); return into(vars[second], rest) }
      if (first === 'local') { if (!Object.hasOwn(locals, second)) throw new TfError(`Error: Reference to undeclared local value\n\nA local value with the name "${second}" has not been declared.`); return into(locals[second](scope(index, deep + 1)), rest) }
      if (first === 'count' && second === 'index' && index !== null) return index
      if (first === 'path') return '.'
      const hit = found.find(r => r.block.labels[0] === first && r.block.labels[1] === second)
      if (!hit) throw new TfError(`Error: Reference to undeclared resource\n\nA managed resource "${path.slice(0, 2).join('" "')}" has not been declared.`)
      const no = typeof rest[0] === 'number' ? rest.shift() as number : null
      const values = valuesOf(hit.block, no, deep + 1)
      const field = String(rest[0] ?? '')
      if (field === 'id') return hash(text(values.content))
      return into(values, rest)
    }
    const valuesOf = (b: Block, index: number | null, deep = 0): Record<string, Value> => {
      const { count: _count, depends_on: _after, ...attrs } = b.body.attrs
      for (const k of Object.keys(attrs)) if (!['filename', 'content', 'file_permission'].includes(k)) throw new TfError(`Error: Unsupported argument\n\nAn argument named "${k}" is not expected here.${where(b)}`)
      for (const k of ['filename', 'content']) if (!attrs[k]) throw new TfError(`Error: Missing required argument\n\nThe argument "${k}" is required, but no definition was found.${where(b)}`)
      return Object.fromEntries(Object.entries(attrs).map(([k, x]) => [k, text(x(scope(index, deep)))]))
    }
    for (const b of pick('resource', 2)) {
      if (b.labels[0] !== 'local_file') throw new TfError(`Error: Invalid resource type\n\nThis simulator has only the resource "local_file", not "${b.labels[0]}".${where(b)}`)
      if (found.some(r => r.block.labels.join() === b.labels.join())) throw new TfError(`Error: Duplicate resource "${b.labels[0]}" configuration: "${b.labels[1]}" was already declared${where(b)}`)
      found.push({ block: b, count: null })
    }
    const list: Saved[] = found.flatMap(r => {
      if (!r.block.body.attrs.count) return [{ type: 'local_file', name: r.block.labels[1], values: valuesOf(r.block, null) }]
      const n = Number(r.block.body.attrs.count(scope(null)))
      if (!Number.isInteger(n) || n < 0 || n > 50) throw new TfError(`Error: Invalid count: use a whole number from 0 to 50${where(r.block)}`)
      return Array.from({ length: n }, (_, i) => ({ type: 'local_file', name: `${r.block.labels[1]}[${i}]`, values: valuesOf(r.block, i) }))
    })
    const outputs = Object.fromEntries(pick('output', 1).map(b => { if (!b.body.attrs.value) throw new TfError(`Error: Missing required argument\n\nThe argument "value" is required.${where(b)}`); return [b.labels[0], b.body.attrs.value(scope(null))] }))
    return { list, outputs, state }
  }
  const ready = () => { if (!host.files[at('.terraform')]) throw new TfError('Error: Inconsistent dependency lock file\n\nThe provider is not installed yet. Run "terraform init" first.') }
  const id = (r: Saved) => `${r.type}.${r.name}`
  /** What is there now: a file that somebody removed or changed by hand is noticed. */
  const real = (r: Saved) => host.files[c.path(text(r.values.filename))]?.c
  const compare = (list: Saved[], state: State) => {
    const add = list.filter(r => { const old = state.resources.find(x => id(x) === id(r)); return !old || real(old) === undefined })
    const swap = list.filter(r => { const old = state.resources.find(x => id(x) === id(r)); return old && !add.includes(r) && (JSON.stringify(old.values) !== JSON.stringify(r.values) || real(old) !== text(r.values.content)) })
    const gone = state.resources.filter(x => !list.some(r => id(r) === id(x)))
    return { add, swap, gone }
  }
  const explain = ({ add, swap, gone }: ReturnType<typeof compare>, state: State) => {
    if (!add.length && !swap.length && !gone.length) return false
    out('Terraform will perform the following actions:\n')
    const block = (r: Saved, sign: string, word: string, values: Record<string, Value>) => out(`  # ${id(r)} ${word}\n${sign} resource "${r.type}" "${r.name.replace(/\[.*/, '')}" {\n${Object.entries(values).map(([k, v]) => `      ${k} = ${v === LATER ? LATER : show(v)}`).join('\n')}\n    }\n`)
    add.forEach(r => block(r, '\x1b[32m  +\x1b[0m', 'will be created', { ...r.values, id: LATER }))
    swap.forEach(r => block(r, '\x1b[31m-\x1b[0m/\x1b[32m+\x1b[0m', 'must be replaced', { ...r.values, id: LATER }))
    gone.forEach(r => block(r, '\x1b[31m  -\x1b[0m', 'will be destroyed', r.values))
    out(`Plan: ${add.length + swap.length} to add, 0 to change, ${gone.length + swap.length} to destroy.`)
    void state
    return true
  }
  const agree = async (question: string) => yes || (out(`\n${question}\n  Only 'yes' will be accepted to approve.\n`), await c.io.ask('  Enter a value: ') === 'yes')
  const printOutputs = (o: Record<string, Value>) => Object.entries(o).forEach(([k, v]) => out(`${k} = ${show(v)}`))

  const run = async (): Promise<number> => {
    switch (verb) {
      case '': case 'help': case '-help':
        out('terraform init | validate | plan | apply | destroy\nterraform output | state list | show\n\nThis simulator has the resource local_file:\n\nresource "local_file" "hello" {\n  filename = "hello.txt"\n  content  = "Hello ELMS"\n}')
        return 0
      case 'version': case '-version': out('Terraform (SPILMS simulator)'); return 0
      case 'init':
        if (!sources().length) { out('Terraform initialized in an empty directory!'); return 0 }
        sources().forEach(p => parse(host.files[p].c ?? '', baseOf(p)))
        out('Initializing the backend...\nInitializing provider plugins...\n- Installing hashicorp/local...')
        await c.io.wait(400)
        if (!host.files[at('.terraform')]) c.make(at('.terraform'))
        out('\n\x1b[32mTerraform has been successfully initialized!\x1b[0m')
        return 0
      case 'validate': ready(); wanted(false); out('\x1b[32mSuccess!\x1b[0m The configuration is valid.'); return 0
      case 'fmt': return 0
      case 'plan': case 'apply': {
        ready()
        const { list, outputs, state } = wanted()
        const work = compare(list, state)
        const news = JSON.stringify(outputs) !== JSON.stringify(state.outputs)
        if (!explain(work, state) && !news) { out('\x1b[32mNo changes.\x1b[0m Your infrastructure matches the configuration.'); if (verb === 'apply') out('\nApply complete! Resources: 0 added, 0 changed, 0 destroyed.'); return 0 }
        if (verb === 'plan') return 0
        if (!await agree('Do you want to perform these actions?')) { out('\nApply cancelled.'); return 1 }
        const done = [...state.resources]
        const drop = (r: Saved) => { done.splice(done.findIndex(x => id(x) === id(r)), 1) }
        for (const r of [...work.gone, ...work.swap.map(r => state.resources.find(x => id(x) === id(r))!)]) { out(`${id(r)}: Destroying...`); delete host.files[c.path(text(r.values.filename))]; drop(r); out(`${id(r)}: Destruction complete`) }
        for (const r of [...work.add, ...work.swap]) {
          out(`${id(r)}: Creating...`)
          await c.io.wait(150)
          const path = c.path(text(r.values.filename))
          if (!host.files[parentOf(path)]) c.make(parentOf(path), true)
          c.write(path, text(r.values.content))
          if (r.values.file_permission) host.files[path].m = parseInt(text(r.values.file_permission), 8) & 0o777
          if (done.some(x => id(x) === id(r))) drop(r)
          done.push(r)
          out(`${id(r)}: Creation complete [id=${hash(text(r.values.content)).slice(0, 12)}]`)
        }
        keep({ ...state, resources: done, outputs })
        out(`\n\x1b[32mApply complete! Resources: ${work.add.length + work.swap.length} added, 0 changed, ${work.gone.length + work.swap.length} destroyed.\x1b[0m`)
        if (Object.keys(outputs).length) { out('\nOutputs:\n'); printOutputs(outputs) }
        return 0
      }
      case 'destroy': {
        ready()
        const state = stateOf()
        if (!explain({ add: [], swap: [], gone: state.resources }, state)) { out('No changes. No objects need to be destroyed.'); return 0 }
        if (!await agree('Do you really want to destroy all resources?')) { out('\nDestroy cancelled.'); return 1 }
        for (const r of state.resources) { delete host.files[c.path(text(r.values.filename))]; out(`${id(r)}: Destruction complete`) }
        keep({ ...state, resources: [], outputs: {} })
        out(`\n\x1b[32mDestroy complete! Resources: ${state.resources.length} destroyed.\x1b[0m`)
        return 0
      }
      case 'output': {
        const raw = flag('-raw')
        const { outputs } = stateOf()
        if (!args[0]) { if (!Object.keys(outputs).length) out('Warning: No outputs found'); printOutputs(outputs); return 0 }
        if (!Object.hasOwn(outputs, args[0])) throw new TfError(`Error: Output "${args[0]}" not found`)
        c.out(raw ? text(outputs[args[0]]) : `${show(outputs[args[0]])}\n`)
        return 0
      }
      case 'state':
        if (args[0] !== 'list') throw new TfError('usage: terraform state list')
        stateOf().resources.forEach(r => out(id(r)))
        return 0
      case 'show':
        stateOf().resources.forEach(r => out(`# ${id(r)}:\nresource "${r.type}" "${r.name}" {\n${Object.entries(r.values).map(([k, v]) => `    ${k} = ${show(v)}`).join('\n')}\n}\n`))
        return 0
      default: throw new TfError(['workspace', 'import', 'taint', 'graph', 'console', 'providers', 'test'].includes(verb) ? `terraform ${verb}: a real command, but this simulator does not have it. Type terraform help.` : `Terraform has no command named "${verb}".`)
    }
  }
  try { return await run() } catch (error) {
    if (!(error instanceof TfError)) throw error
    c.io.write(`${error.message}\n`, true)
    return 1
  }
}
