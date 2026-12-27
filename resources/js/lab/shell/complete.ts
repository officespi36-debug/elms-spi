import { podsOf } from './boxes'
import { iosWords } from './ios'
import { linuxNames } from './linux'
import { WINDOWS } from './windows'
import type { Session } from './session'
import { allowed, baseOf, canEnter, childrenOf, resolvePath } from './world'

const WORDS: Record<string, string> = {
  git: 'add branch checkout clone commit config diff fetch init log merge pull push remote reset restore revert show stash status switch tag',
  docker: 'build compose exec images inspect logs network ps pull restart rm rmi run start stop tag volume', 'docker compose': 'down exec logs ps up',
  kubectl: 'apply config create delete describe edit exec expose get label logs rollout run scale set', 'kubectl get': 'all configmaps deployments namespaces nodes pods secrets services', 'kubectl create': 'configmap deployment namespace secret',
  'kubectl describe': 'configmap deployment pod secret service', 'kubectl rollout': 'history restart status undo', 'kubectl set': 'env image',
  terraform: 'apply destroy init output plan show state validate', gh: 'run', 'gh run': 'list view',
}
/** Names that fit after the words so far, such as branches and pods. */
const named = (s: Session, before: string): string[] => {
  if (Object.hasOwn(WORDS, before)) return WORDS[before].split(' ')
  if (/^git (switch|checkout|merge|branch -[dD])$/.test(before)) return Object.keys(Object.values(s.host.repos ?? {}).find(r => s.place.cwd === r.at || s.place.cwd.startsWith(`${r.at}/`))?.branches ?? {})
  if (/^docker (stop|start|restart|rm|rm -f|logs|exec|inspect)$/.test(before)) return Object.keys(s.host.docker?.containers ?? {})
  const m = before.match(/^kubectl (?:describe|delete|get|logs|exec|scale) ?(\S+)?$/)
  if (!m) return []
  if (!m[1] || /^po/.test(m[1])) return /logs|exec/.test(before) || m[1] ? podsOf(s.host).filter(p => p.ns === s.host.kube?.ns).map(p => p.name) : ['configmap', 'deployment', 'namespace', 'pod', 'secret', 'service']
  return Object.values(s.host.kube?.objects ?? {}).filter(o => o.kind.toLowerCase().startsWith(m[1].replace(/s$/, '')) && o.kind !== 'Pod').map(o => o.metadata.name)
}

/** What the Tab key can add: the new line, and the choices when there are several. */
export const complete = (s: Session, line: string): { line: string; choices: string[] } => {
  const cut = line.lastIndexOf(' ') + 1
  const word = line.slice(cut)
  const before = line.slice(0, cut)
  let options: string[]
  let keep = ''
  if (s.host.os === 'router' || s.host.os === 'switch') options = iosWords(s, before.trim().split(/\s+/).filter(Boolean)).filter(w => !w.startsWith('<'))
  else if (s.host.os === 'win') options = before ? [] : WINDOWS
  else if (!before.replace(/^\s*(sudo|man)\s+/, '').trim() && !word.includes('/')) options = linuxNames()
  else if ((options = named(s, before.trim().replace(/^sudo\s+/, '').replace(/\s+/g, ' ').replace(/^k /, 'kubectl '))).some(o => o.startsWith(word))) { /* The names of a tool. */ } else {
    const slash = word.lastIndexOf('/')
    keep = word.slice(0, slash + 1)
    const home = s.host.users[s.place.user]?.home ?? '/'
    const dir = resolvePath(s.place.cwd, home, slash < 0 ? '.' : keep)
    options = canEnter(s.host, s.place.user, dir) && allowed(s.host, s.place.user, dir, 4) ? childrenOf(s.host, dir).map(p => baseOf(p) + (s.host.files[p].d ? '/' : '')) : []
  }
  const part = word.slice(keep.length)
  options = options.filter(o => o.startsWith(part) && (part || !o.startsWith('.')))
  if (!options.length) return { line, choices: [] }
  let same = options[0]
  for (const o of options) while (!o.startsWith(same)) same = same.slice(0, -1)
  const done = options.length === 1 && !same.endsWith('/')
  return { line: before + keep + same + (done ? ' ' : ''), choices: options.length > 1 && same === part ? options : [] }
}
