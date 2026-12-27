import { load } from 'js-yaml'
import type { Cmd } from './linux'
import type { CiRun, CiStep, Repo } from './repo'
import { Session } from './session'
import { build, type World } from './world'

/* eslint-disable @typescript-eslint/no-explicit-any */
const list = (v: unknown): string[] => (v === undefined || v === null ? [] : Array.isArray(v) ? v.map(String) : [String(v)])
const starts = (on: any, branch: string) => {
  if (typeof on === 'string' || Array.isArray(on)) return list(on).includes('push')
  if (!on || typeof on !== 'object' || !('push' in on)) return false
  const wanted = list(on.push?.branches)
  return !wanted.length || wanted.some(w => new RegExp(`^${w.replace(/[.+^${}()|\\]/g, '\\$&').replace(/\*+/g, '.*')}$`).test(branch))
}

/** Runs the workflows of a repository after a push: each job on a new machine, like GitHub Actions. */
export const pipeline = async (world: World, url: string, branch: string): Promise<string> => {
  const far = world.remotes![url]
  const commit = far.commits[far.branches[branch]]
  let text = ''
  for (const [path, blob] of Object.entries(commit.tree).filter(([p]) => /^\.github\/workflows\/[^/]+\.ya?ml$/.test(p))) {
    let flow: any
    const run: CiRun = { id: (far.runs[0]?.id ?? 0) + 1, name: path.split('/').pop()!, branch, title: commit.msg.split('\n')[0], ok: true, steps: [] }
    const fail = (why: string) => { run.ok = false; run.steps.push({ name: 'Read the workflow file', ok: false, log: why }) }
    try { flow = load(blob.c) } catch (error) { fail(`Invalid workflow file: ${(error as Error).message.split('\n')[0]}`) }
    if (run.ok) {
      if (!flow || typeof flow !== 'object') fail('Invalid workflow file: it is empty')
      else if (!('on' in flow)) fail('Invalid workflow file: "on" is missing')
      else if (!starts(flow.on, branch)) continue
      else if (!flow.jobs || typeof flow.jobs !== 'object' || !Object.keys(flow.jobs).length) fail('Invalid workflow file: "jobs" is missing')
      else {
        run.name = String(flow.name ?? run.name)
        await jobs(flow, far, branch, run)
      }
    }
    far.runs = [run, ...far.runs].slice(0, 10)
    text += `\n${run.ok ? '\x1b[32m✓\x1b[0m' : '\x1b[31m✗\x1b[0m'} Workflow "${run.name}" #${run.id}: ${run.ok ? 'success' : 'failure'}\n  See the steps: gh run view ${run.id}${run.ok ? '' : ' --log-failed'}\n`
  }
  return text
}
const jobs = async (flow: any, far: Repo, branch: string, run: CiRun) => {
  const left = Object.keys(flow.jobs)
  const ended: Record<string, boolean> = {}
  while (left.length) {
    const at = left.findIndex(name => list(flow.jobs[name]?.needs).every(n => n in ended))
    if (at < 0) { run.ok = false; run.steps.push({ name: left[0], ok: false, log: `Job "${left[0]}" needs a job that does not exist` }); return }
    const [name] = left.splice(at, 1)
    const job = flow.jobs[name]
    const add = (step: Partial<CiStep>) => { run.steps.push({ name: `${name} / ${step.name}`, ok: step.ok ?? true, log: (step.log ?? '').slice(-3000) }); if (step.ok === false) ended[name] = false }
    ended[name] = true
    if (list(job?.needs).some(n => !ended[n])) { ended[name] = false; run.steps.push({ name: `${name} / skipped`, ok: false, log: 'A job that it needs has failed' }); run.ok = false; continue }
    if (!job?.['runs-on']) { add({ name: 'start', ok: false, log: '"runs-on" is missing' }); run.ok = false; continue }
    if (!Array.isArray(job.steps) || !job.steps.length) { add({ name: 'start', ok: false, log: '"steps" is missing' }); run.ok = false; continue }
    const world = build({ hosts: { runner: { user: 'runner' } } })
    const host = world.hosts.runner
    host.files['/home/runner/work'] = { d: 1, m: 0o755, o: 'runner', g: 'runner' }
    let output = ''
    const s = new Session(world, 'runner', { write: t => { output += t }, ask: async () => '', wait: async () => {}, edit: () => {}, clear: () => {} })
    s.place.cwd = '/home/runner/work'
    s.place.vars = Object.assign(Object.create(null), { CI: 'true', GITHUB_REF_NAME: branch }, Object.fromEntries(Object.entries({ ...flow.env, ...job.env }).map(([k, v]) => [k, String(v)])))
    for (const [i, step] of job.steps.entries()) {
      if (!ended[name]) break
      const title = String(step?.name ?? step?.uses ?? String(step?.run ?? '').split('\n')[0] ?? i)
      if (step?.uses) {
        if (/^actions\/checkout(@|$)/.test(step.uses)) {
          for (const [path, blob] of Object.entries(far.commits[far.branches[branch]].tree)) {
            const parts = path.split('/')
            for (let n = 1; n < parts.length; n++) host.files[`/home/runner/work/${parts.slice(0, n).join('/')}`] ??= { d: 1, m: 0o755, o: 'runner', g: 'runner' }
            host.files[`/home/runner/work/${path}`] = { c: blob.c, m: blob.x ? 0o755 : 0o644, o: 'runner', g: 'runner' }
          }
          add({ name: title, log: `Checked out ${branch}` })
        } else if (/^actions\/(setup-|cache|upload-artifact|download-artifact)/.test(step.uses)) add({ name: title, log: 'The simulator skips this action.' })
        else add({ name: title, ok: false, log: `Unable to resolve action ${step.uses} (this simulator has actions/checkout)` })
        continue
      }
      if (typeof step?.run !== 'string') { add({ name: title, ok: false, log: 'Every step must define a "uses" or "run" key' }); continue }
      output = ''
      let ok = true
      for (const [k, v] of Object.entries(step.env ?? {})) s.place.vars[k] = String(v)
      const depth = s.places.length
      for (const line of step.run.split('\n')) {
        if (!line.trim() || line.trim().startsWith('#')) continue
        output += `$ ${line.trim()}\n`
        await s.run(line)
        s.places.length = Math.min(s.places.length, depth)
        if (s.code) { ok = false; output += `Error: Process completed with exit code ${s.code}.\n`; break }
      }
      // eslint-disable-next-line no-control-regex
      add({ name: title, ok, log: output.replace(/\x1b\[\d*m/g, '') })
    }
    if (!ended[name]) run.ok = false
  }
}

/** gh run list | view: the results of the pipelines. */
export const gh = (c: Cmd, far: Repo | null): number => {
  const [what, verb, ...rest] = c.args
  if (what !== 'run' || !['list', 'view', 'ls'].includes(verb)) { c.out('gh run list\ngh run view NUMBER --log\n'); return what && what !== 'help' && what !== '--help' ? 1 : 0 }
  if (!far) return c.fail('no git remotes found. Go into the folder of a repository that has a remote.')
  if (!far.runs.length) { c.out('no runs found\n'); return 0 }
  if (verb !== 'view') { far.runs.forEach(r => c.out(`${r.ok ? '\x1b[32m✓\x1b[0m' : '\x1b[31m✗\x1b[0m'}  #${r.id}  ${r.name}  ${r.branch}  ${r.title}\n`)); return 0 }
  const no = rest.find(a => /^#?\d+$/.test(a))?.replace('#', '')
  const run = no ? far.runs.find(r => r.id === Number(no)) : far.runs[0]
  if (!run) return c.fail(`run ${no} not found`)
  c.out(`${run.ok ? '✓' : '✗'} ${run.branch} ${run.name} #${run.id}\n\n`)
  for (const step of run.steps) {
    c.out(`  ${step.ok ? '\x1b[32m✓\x1b[0m' : '\x1b[31m✗\x1b[0m'} ${step.name}\n`)
    if (rest.includes('--log') || (rest.includes('--log-failed') && !step.ok)) c.out(step.log.trimEnd().split('\n').map(l => `      ${l}\n`).join(''))
  }
  return 0
}
