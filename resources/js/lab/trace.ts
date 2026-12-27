import type { CodeRunner, LabLanguage, RunEnd } from './runner'

/** What a program looked like just before a line ran. Line 0 is the end of the program. */
export interface Step { line: number; place: string; names: Array<[string, string]>; printed: number }
export interface Trace { steps: Step[]; output: string; end: 'done' | 'limit' | 'error'; error: string }
export const TRACE_LIMIT = 300

export const canTrace = (language: string) => ['python', 'javascript', 'c'].includes(language)

// The student's program runs inside this one, which notes every line and prints the notes at the end.
const python = (code: string) => `
import sys, json, io
def _simulate(source):
    steps, out, real = [], io.StringIO(), sys.stdout
    end, error = 'done', ''
    class Enough(BaseException):
        pass
    def show(value):
        try:
            text = repr(value)
        except Exception:
            text = '?'
        return text if len(text) <= 120 else text[:119] + '…'
    def names(scope):
        kinds = (type(sys), type, type(show), type(len))
        return [[k, show(v)] for k, v in list(scope.items()) if k[0] not in '_.' and not isinstance(v, kinds)][:14]
    def trace(frame, event, arg):
        name = frame.f_code.co_name
        if frame.f_code.co_filename != 'main.py' or (name[0] == '<' and name != '<module>'):
            return None
        if event == 'line':
            if len(steps) >= ${TRACE_LIMIT}:
                raise Enough()
            steps.append([frame.f_lineno, '' if name == '<module>' else name, names(frame.f_locals), len(out.getvalue())])
        return trace
    scope = {'__name__': '__main__'}
    try:
        program = compile(source, 'main.py', 'exec')
        sys.stdout = out
        sys.settrace(trace)
        exec(program, scope)
    except Enough:
        end = 'limit'
    except SystemExit:
        pass
    except BaseException as problem:
        end, error = 'error', type(problem).__name__ + ': ' + str(problem)
    finally:
        sys.settrace(None)
        sys.stdout = real
    if end == 'done':
        steps.append([0, '', names(scope), len(out.getvalue())])
    print(json.dumps({'steps': steps, 'output': out.getvalue()[:4000], 'end': end, 'error': error}))
_simulate(${JSON.stringify(code)})
`

async function javascript(code: string) {
  const { parse } = await import('acorn')
  const tree = parse(code, { ecmaVersion: 'latest', locations: true, allowAwaitOutsideFunction: true, allowReturnOutsideFunction: true }) as any
  const marks: Array<{ at: number; text: string }> = []

  const pattern = (node: any): string[] => {
    if (!node) return []
    if (node.type === 'Identifier') return [node.name]
    if (node.type === 'ObjectPattern') return node.properties.flatMap((row: any) => pattern(row.value ?? row.argument))
    if (node.type === 'ArrayPattern') return node.elements.flatMap(pattern)
    return pattern(node.left ?? node.argument)
  }
  const declared = (list: any[]) => list.flatMap(row => (row.type === 'VariableDeclaration' ? row.declarations.flatMap((d: any) => pattern(d.id)) : []))
  const mark = (node: any, scope: string[], place: string) => {
    // A name that is not set yet cannot be read; it is left out.
    const values = [...new Set(scope)].slice(-14).map(name => `[${JSON.stringify(name)},()=>${name}]`).join(',')
    return `__step(${node.loc.start.line},${JSON.stringify(place)},[${values}]);`
  }
  const body = (list: any[], scope: string[], place: string) => {
    const inner = [...scope, ...declared(list)]
    for (const row of list) {
      if (row.type !== 'FunctionDeclaration' && row.type !== 'EmptyStatement') marks.push({ at: row.start, text: mark(row, inner, place) })
      walk(row, inner, place)
    }
  }
  const single = (node: any, scope: string[], place: string) => {
    if (!node) return
    if (node.type === 'BlockStatement') return body(node.body, scope, place)
    marks.push({ at: node.start, text: `{${mark(node, scope, place)}` })
    walk(node, scope, place)
    marks.push({ at: node.end, text: '}' })
  }
  const walk = (node: any, scope: string[], place: string): void => {
    if (!node || typeof node.type !== 'string') return
    if (/Function/.test(node.type)) {
      const name = node.id?.name ?? 'function'
      const inner = [...scope, ...node.params.flatMap(pattern)]
      if (node.body.type === 'BlockStatement') body(node.body.body, inner, name)
      else walk(node.body, inner, name)
      return
    }
    if (node.type === 'BlockStatement') return body(node.body, scope, place)
    if (node.type === 'SwitchCase') { walk(node.test, scope, place); return body(node.consequent, scope, place) }
    if (/^(For|ForOf|ForIn|While|DoWhile)Statement$/.test(node.type)) {
      const inner = [...scope, ...declared([node.init ?? node.left].filter(Boolean))]
      for (const part of [node.init, node.test, node.update, node.right]) walk(part, inner, place)
      return single(node.body, inner, place)
    }
    if (node.type === 'IfStatement') {
      walk(node.test, scope, place)
      single(node.consequent, scope, place)
      return single(node.alternate, scope, place)
    }
    for (const value of Object.values(node)) {
      if (Array.isArray(value)) value.forEach(row => walk(row, scope, place))
      else if (value && typeof value === 'object') walk(value, scope, place)
    }
  }
  body(tree.body, [], '')

  let traced = ''
  let from = 0
  marks.map((row, order) => ({ ...row, order })).sort((a, b) => a.at - b.at || a.order - b.order).forEach(row => {
    traced += code.slice(from, row.at) + row.text
    from = row.at
  })
  traced += code.slice(from)

  return `
const __result = { steps: [], output: '', end: 'done', error: '' }
const __enough = {}
const __show = value => {
  let text
  try { text = typeof value === 'function' ? null : typeof value === 'bigint' ? value + 'n' : value === undefined ? 'undefined' : JSON.stringify(value) ?? String(value) } catch { text = String(value) }
  return text && text.length > 120 ? text.slice(0, 119) + '…' : text
}
const __step = (line, place, names) => {
  if (__result.steps.length >= ${TRACE_LIMIT}) { __result.end = 'limit'; throw __enough }
  const seen = []
  for (const [name, read] of names) { try { const text = __show(read()); if (text) seen.push([name, text]) } catch {} }
  __result.steps.push([line, place, seen, __result.output.length])
}
const __print = (...values) => { __result.output += values.map(v => typeof v === 'string' ? v : v instanceof Error ? v.name + ': ' + v.message : __show(v) ?? '[function]').join(' ') + '\\n' }
try {
  await (async console => {
${traced}
;__step(0, '', [${[...new Set(declared(tree.body))].slice(-14).map(name => `[${JSON.stringify(name)},()=>${name}]`).join(',')}])
  })({ log: __print, info: __print, table: __print, warn: __print, error: __print })
} catch (error) {
  if (error !== __enough) { __result.end = 'error'; __result.error = error instanceof Error ? error.name + ': ' + error.message : String(error) }
}
__result.output = __result.output.slice(0, 4000)
console.log(JSON.stringify(__result))
`
}

/** Runs a program once and returns every step of it, or why it could not be run. */
export async function traceProgram(runner: CodeRunner, language: LabLanguage, code: string, input: string): Promise<Trace | RunEnd> {
  let source = code
  if (language === 'python') source = python(code)
  if (language === 'javascript') {
    try { source = await javascript(code) } catch (error) {
      if (!(error instanceof SyntaxError)) return { reason: 'load-failed' }
      return { steps: [], output: '', end: 'error', error: `${error.name}: ${error.message}` }
    }
  }
  let text = ''
  let problems = ''
  const end = await runner.run(language, source, input, (part, error) => { if (error) problems += part; else text += part }, true)
  if (end.reason !== 'exit') return end
  try {
    const row = JSON.parse(text)
    return { ...row, steps: row.steps.map(([line, place, names, printed]: [number, string, Array<[string, string]>, number]) => ({ line, place, names, printed })) }
  } catch { return { steps: [], output: '', end: 'error', error: problems.trim() || 'The steps could not be read.' } }
}
