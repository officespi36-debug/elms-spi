import { dump, loadAll } from 'js-yaml'
import { BoxError, close64, endpoints, keyOf, newKube, podsOf, runInside, serviceAnswer, serviceIp, settle, type Manifest, type Pod } from './boxes'
import type { Cmd } from './linux'

/* eslint-disable @typescript-eslint/no-explicit-any */
const KINDS: Record<string, { kind: string; api: string; names: string[] }> = {
  Pod: { kind: 'Pod', api: 'v1', names: ['pod', 'pods', 'po'] },
  Deployment: { kind: 'Deployment', api: 'apps/v1', names: ['deployment', 'deployments', 'deploy', 'deployment.apps'] },
  Service: { kind: 'Service', api: 'v1', names: ['service', 'services', 'svc'] },
  ConfigMap: { kind: 'ConfigMap', api: 'v1', names: ['configmap', 'configmaps', 'cm'] },
  Secret: { kind: 'Secret', api: 'v1', names: ['secret', 'secrets'] },
  Namespace: { kind: 'Namespace', api: 'v1', names: ['namespace', 'namespaces', 'ns'] },
}
const kindOf = (word: string) => Object.values(KINDS).find(k => k.names.includes(word.toLowerCase()))?.kind
const NAME = /^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/

export const kubectl = async (c: Cmd): Promise<number> => {
  const { host } = c
  const kube = host.kube ??= newKube()
  settle(kube)
  const args = [...c.args]
  const cutAt = args.indexOf('--')
  const inner = cutAt >= 0 ? args.splice(cutAt).slice(1) : []
  const out = (text: string) => c.out(`${text}\n`)
  const flag = (...names: string[]) => names.some(n => { const at = args.indexOf(n); if (at < 0) return false; args.splice(at, 1); return true })
  const values = (...names: string[]) => {
    const list: string[] = []
    for (let i = 0; i < args.length;) {
      const name = names.find(n => args[i] === n || args[i].startsWith(`${n}=`))
      if (!name) { i++; continue }
      const [row] = args.splice(i, 1)
      list.push(row === name ? args.splice(i, 1)[0] ?? '' : row.slice(name.length + 1))
    }
    return list
  }
  const value = (...names: string[]) => values(...names).at(-1)
  const table = (rows: string[][]) => { const wide = rows[0].map((_, i) => Math.max(...rows.map(r => r[i].length)) + 3); rows.forEach(r => out(r.map((x, i) => (i === r.length - 1 ? x : x.padEnd(wide[i]))).join(''))) }
  const all = flag('-A', '--all-namespaces')
  const ns = value('-n', '--namespace') ?? kube.ns
  const dry = flag('--dry-run=client', '--dry-run')
  const format = value('-o', '--output')
  const verb = args.shift() ?? ''
  const key = (kind: string, name: string) => `${kind}/${kind === 'Namespace' ? '' : ns}/${name}`
  const plural = (kind: string) => `${kind.toLowerCase()}s${kind === 'Deployment' ? '.apps' : ''}`
  const label = (kind: string) => `${kind.toLowerCase()}${kind === 'Deployment' ? '.apps' : ''}`
  const kind = (word?: string) => { if (!word) throw new BoxError('error: Required resource not specified.'); const hit = kindOf(word); if (!hit) throw new BoxError(`error: the server doesn't have a resource type "${word}"\n(This simulator has: pods, deployments, services, configmaps, secrets, namespaces, nodes)`); return hit }
  const need = (k: string, name?: string) => { if (!name) throw new BoxError('error: resource name may not be empty'); const o = kube.objects[key(k, name)]; if (!o) throw new BoxError(`Error from server (NotFound): ${plural(k)} "${name}" not found`); return o }
  /** "deployment web" and "deployment/web" mean the same. */
  const target = (): [string, string | undefined] => { const [a, b] = (args.shift() ?? '').split('/'); return [kind(a || undefined), b ?? args.shift()] }
  const yaml = (o: Manifest) => dump(o, { lineWidth: -1, noRefs: true })
  const print = (o: Manifest) => c.out(format === 'json' ? `${JSON.stringify(o, null, 2)}\n` : yaml(o))

  const check = (o: Manifest) => {
    const at = `The ${o.kind} "${o.metadata?.name ?? ''}" is invalid: `
    const row = KINDS[o.kind]
    if (!row) throw new BoxError(`error: no matches for kind "${o.kind}" in version "${o.apiVersion}"\n(This simulator has: ${Object.keys(KINDS).join(', ')})`)
    if (o.apiVersion !== row.api) throw new BoxError(`error: no matches for kind "${o.kind}" in version "${o.apiVersion}" (${o.kind} belongs to ${row.api})`)
    if (!NAME.test(String(o.metadata?.name ?? ''))) throw new BoxError(`${at}metadata.name: a name has only small letters, numbers and "-"`)
    if (o.kind !== 'Namespace') {
      o.metadata.namespace ??= ns
      if (!kube.objects[`Namespace//${o.metadata.namespace}`]) throw new BoxError(`Error from server (NotFound): namespaces "${o.metadata.namespace}" not found`)
    }
    const spec = o.kind === 'Pod' ? o.spec : o.kind === 'Deployment' ? o.spec?.template?.spec : null
    if (spec !== null) {
      if (!Array.isArray(spec?.containers) || !spec.containers.length) throw new BoxError(`${at}spec.${o.kind === 'Pod' ? '' : 'template.spec.'}containers: Required value`)
      for (const box of spec.containers) if (!box?.name || !box?.image) throw new BoxError(`${at}containers: each container needs a name and an image`)
    }
    if (o.kind === 'Deployment') {
      const [want, have] = [o.spec.selector?.matchLabels ?? {}, o.spec.template.metadata?.labels ?? {}]
      if (!Object.keys(want).length) throw new BoxError(`${at}spec.selector: Required value`)
      if (Object.entries(want).some(([k, v]) => have[k] !== v)) throw new BoxError(`${at}spec.template.metadata.labels: \`selector\` does not match template \`labels\``)
      o.spec.replicas ??= 1
      if (!Number.isInteger(o.spec.replicas) || o.spec.replicas < 0 || o.spec.replicas > 50) throw new BoxError(`${at}spec.replicas: use a whole number from 0 to 50`)
    }
    if (o.kind === 'Service') {
      if (!Array.isArray(o.spec?.ports) || !o.spec.ports.length) throw new BoxError(`${at}spec.ports: Required value`)
      o.spec.type ??= 'ClusterIP'
      if (!['ClusterIP', 'NodePort', 'LoadBalancer'].includes(o.spec.type)) throw new BoxError(`${at}spec.type: use ClusterIP, NodePort or LoadBalancer`)
      const used = Object.values(kube.objects).flatMap(s => (s.kind === 'Service' && keyOf(s) !== keyOf(o) ? (s.spec.ports as any[]).map(p => p.nodePort) : []))
      for (const p of o.spec.ports) {
        if (!Number.isInteger(p?.port)) throw new BoxError(`${at}spec.ports: port has to be a number`)
        p.targetPort ??= p.port
        if (o.spec.type === 'ClusterIP') { delete p.nodePort; continue }
        if (p.nodePort === undefined) for (p.nodePort = 30080; used.includes(p.nodePort);) p.nodePort++
        if (p.nodePort < 30000 || p.nodePort > 32767) throw new BoxError(`${at}spec.ports.nodePort: Invalid value: ${p.nodePort}: provided port is not in the valid range. The range of valid ports is 30000-32767`)
        if (used.includes(p.nodePort)) throw new BoxError(`${at}spec.ports.nodePort: ${p.nodePort}: provided port is already allocated`)
      }
    }
  }
  /** Keeps earlier versions of a deployment, for "rollout undo". */
  const store = (o: Manifest) => {
    const id = keyOf(o)
    const old = kube.objects[id]
    if (o.kind === 'Deployment') {
      const past = kube.past[id] ??= []
      const text = JSON.stringify(o.spec.template)
      if (!past.length || JSON.stringify(past.at(-1)) !== text) { past.push(JSON.parse(text)); if (past.length > 10) past.shift() }
    }
    kube.objects[id] = o
    settle(kube)
    return old
  }
  const create = (o: Manifest) => {
    check(o)
    if (dry) { if (format) print(o); else out(`${label(o.kind)}/${o.metadata.name} created (dry run)`); return 0 }
    if (kube.objects[keyOf(o)]) throw new BoxError(`Error from server (AlreadyExists): ${plural(o.kind)} "${o.metadata.name}" already exists`)
    store(o)
    out(`${label(o.kind)}/${o.metadata.name} created`)
    return 0
  }
  const read = (name: string) => {
    if (name === '-') return c.input ?? ''
    const path = c.path(name)
    const list = host.files[path]?.d ? Object.keys(host.files).filter(p => p.startsWith(`${path}/`) && /\.ya?ml$/.test(p) && !p.slice(path.length + 1).includes('/')).sort() : [path]
    if (!list.length || !host.files[list[0]]) throw new BoxError(`error: the path "${name}" does not exist`)
    return list.map(p => host.files[p].c ?? '').join('\n---\n')
  }
  const manifests = (name: string): Manifest[] => {
    let docs: unknown[]
    try { docs = loadAll(read(name)) } catch (error) { throw error instanceof BoxError ? error : new BoxError(`error: error parsing ${name}: ${(error as Error).message.split('\n')[0]}`) }
    const list = docs.filter(Boolean) as Manifest[]
    if (!list.length) throw new BoxError(`error: no objects passed to ${verb}`)
    for (const o of list) if (typeof o !== 'object' || !o.kind || !o.apiVersion) throw new BoxError(`error: error validating "${name}": ${!o.apiVersion ? 'apiVersion' : 'kind'} not set`)
    return list.map(o => ({ ...o, metadata: { ...o.metadata } }))
  }
  const deployment = (name: string, image: string, replicas = 1, port?: number): Manifest => ({
    apiVersion: 'apps/v1', kind: 'Deployment', metadata: { name, namespace: ns, labels: { app: name } },
    spec: { replicas, selector: { matchLabels: { app: name } }, template: { metadata: { labels: { app: name } }, spec: { containers: [{ name: image.split(':')[0].replace(/[^a-z0-9-]/g, '-'), image, ...(port ? { ports: [{ containerPort: port }] } : {}), ...(inner.length ? { command: inner } : {}) }] } } },
  })
  const pairs = (list: string[]) => Object.fromEntries(list.map(row => { const [k, v] = row.split(/=(.*)/s); if (v === undefined) throw new BoxError(`error: invalid literal source ${row}, expected key=value`); return [k, v] }))
  const readyOf = (name: string) => podsOf(host).filter(p => p.owner === name && p.ns === ns)
  const pod = (name?: string): Pod => {
    const [a, b] = (name ?? '').split('/')
    const list = podsOf(host).filter(p => p.ns === ns)
    const hit = b && kindOf(a) === 'Deployment' ? list.find(p => p.owner === b) : list.find(p => p.name === (b ?? a))
    if (!hit) throw new BoxError(name ? `Error from server (NotFound): pods "${b ?? a}" not found` : 'error: expected the name of a pod')
    return hit
  }

  const get = () => {
    const words = (args.shift() ?? '').split(',')
    if (!words[0]) throw new BoxError('You must specify the type of resource to get, for example: kubectl get pods')
    const wants = (value('-l', '--selector') ?? '').split(',').filter(Boolean).map(row => row.split(/==?/))
    const labels = flag('--show-labels')
    flag('-w', '--watch')
    const many = words.length > 1 || words[0] === 'all'
    let shown = 0
    for (const word of words[0] === 'all' ? ['pods', 'services', 'deployments'] : words) {
      const [type, one] = word.split('/')
      const names = one ? [one] : args.filter(a => !a.startsWith('-'))
      if (/^(nodes?|no)$/.test(type)) { table([['NAME', 'STATUS', 'ROLES', 'VERSION'], [host.hostname, 'Ready', 'control-plane', 'v1.31.0']]); shown++; continue }
      if (/^(endpoints|ep)$/.test(type)) { table([['NAME', 'ENDPOINTS'], ...Object.values(kube.objects).filter(o => o.kind === 'Service' && (all || o.metadata.namespace === ns)).map(o => [o.metadata.name, endpoints(host, o).map(p => `${p.ip}:${o.spec.ports[0].targetPort}`).join(',') || '<none>'])]); shown++; continue }
      const k = kind(type)
      const has = (l: Record<string, string> = {}) => wants.every(([a, b]) => (b === undefined ? a in l : l[a] === b))
      const tail = (l: Record<string, string> = {}) => (labels ? [Object.entries(l).map(([a, b]) => `${a}=${b}`).join(',') || '<none>'] : [])
      const lead = (space?: string) => (all && k !== 'Namespace' ? [space ?? ''] : [])
      const wide = format === 'wide'
      if (k === 'Pod' && (!format || wide || format === 'name')) {
        const list = podsOf(host).filter(p => (all || p.ns === ns) && has(p.labels) && (!names.length || names.includes(p.name)))
        for (const n of names) if (!list.some(p => p.name === n)) throw new BoxError(`Error from server (NotFound): pods "${n}" not found`)
        if (!list.length) continue
        if (shown++) out('')
        if (format === 'name') { list.forEach(p => out(`pod/${p.name}`)); continue }
        table([[...(all ? ['NAMESPACE'] : []), 'NAME', 'READY', 'STATUS', ...(wide ? ['IP', 'NODE'] : []), ...(labels ? ['LABELS'] : [])], ...list.map(p => [...lead(p.ns), `${many ? 'pod/' : ''}${p.name}`, `${p.ready ? 1 : 0}/1`, p.status, ...(wide ? [p.ip, host.hostname] : []), ...tail(p.labels)])])
        continue
      }
      let list = Object.values(kube.objects).filter(o => o.kind === k && (k === 'Namespace' || all || o.metadata.namespace === ns) && has(o.metadata.labels))
      if (names.length) list = names.map(n => (k === 'Pod' && !kube.objects[key(k, n)] ? asManifest(pod(n)) : need(k, n)))
      if (!list.length) continue
      if (shown++) out('')
      if (format === 'yaml' || format === 'json') { print(list.length === 1 && names.length ? list[0] : { apiVersion: 'v1', kind: 'List', items: list } as unknown as Manifest); continue }
      if (format === 'name') { list.forEach(o => out(`${label(k)}/${o.metadata.name}`)); continue }
      if (format && !wide) throw new BoxError(`error: unable to match a printer suitable for the output format "${format}", allowed here: json, name, wide, yaml`)
      const cells: Record<string, [string[], (o: Manifest) => string[]]> = {
        Deployment: [['READY', 'UP-TO-DATE', 'AVAILABLE', ...(wide ? ['IMAGES'] : [])], o => { const up = podsOf(host).filter(p => p.owner === o.metadata.name && p.ns === o.metadata.namespace && p.ready).length; return [`${up}/${o.spec.replicas}`, String(o.spec.replicas), String(up), ...(wide ? [o.spec.template.spec.containers[0].image] : [])] }],
        Service: [['TYPE', 'CLUSTER-IP', 'PORT(S)', ...(wide ? ['SELECTOR'] : [])], o => [o.spec.type, serviceIp(o), o.spec.ports.map((p: any) => `${p.port}${p.nodePort ? `:${p.nodePort}` : ''}/TCP`).join(','), ...(wide ? [Object.entries(o.spec.selector ?? {}).map(([a, b]) => `${a}=${b}`).join(',')] : [])]],
        ConfigMap: [['DATA'], o => [String(Object.keys(o.data ?? {}).length)]],
        Secret: [['TYPE', 'DATA'], o => [o.type ?? 'Opaque', String(Object.keys(o.data ?? {}).length)]],
        Namespace: [['STATUS'], () => ['Active']],
      }
      const [heads, row] = cells[k]
      table([[...(all && k !== 'Namespace' ? ['NAMESPACE'] : []), 'NAME', ...heads, ...(labels ? ['LABELS'] : [])], ...list.map(o => [...lead(o.metadata.namespace), `${many ? `${label(k)}/` : ''}${o.metadata.name}`, ...row(o), ...tail(o.metadata.labels)])])
    }
    if (!shown) c.io.write(all ? 'No resources found\n' : `No resources found in ${ns} namespace.\n`)
    return 0
  }
  const asManifest = (p: Pod): Manifest => ({ apiVersion: 'v1', kind: 'Pod', metadata: { name: p.name, namespace: p.ns, labels: p.labels }, spec: p.spec, status: { phase: p.ready ? 'Running' : p.status, podIP: p.ip } })
  const describe = () => {
    const [k, name] = target()
    const lines = (o: object) => Object.entries(o).map(([a, b]) => `${`${a}:`.padEnd(18)}${b}`).join('\n')
    const list = (o: Record<string, unknown> = {}, sign = '=') => Object.entries(o).map(([a, b]) => `${a}${sign}${b}`).join(', ') || '<none>'
    if (k === 'Pod') {
      const p = pod(name)
      out(lines({ Name: p.name, Namespace: p.ns, Node: host.hostname, Labels: list(p.labels), Status: p.status, IP: p.ip, 'Controlled By': p.owner ? `Deployment/${p.owner}` : '<none>', Image: p.spec.containers[0].image, Ready: p.ready ? 'True' : 'False', Environment: Object.keys(p.env).join(', ') || '<none>' }))
      out(`Events:\n  ${p.why ? `Warning  Failed  ${p.why.trim()}` : `Normal   Started  Started container ${p.spec.containers[0].name}`}`)
      return 0
    }
    const o = need(k, name)
    if (k === 'Deployment') out(lines({ Name: o.metadata.name, Namespace: ns, Labels: list(o.metadata.labels), Selector: list(o.spec.selector.matchLabels), Replicas: `${o.spec.replicas} desired | ${readyOf(o.metadata.name).filter(p => p.ready).length} available`, Image: o.spec.template.spec.containers[0].image }))
    else if (k === 'Service') out(lines({ Name: o.metadata.name, Namespace: ns, Selector: list(o.spec.selector), Type: o.spec.type, IP: serviceIp(o), Port: o.spec.ports.map((p: any) => `${p.port}/TCP`).join(', '), TargetPort: o.spec.ports.map((p: any) => `${p.targetPort}/TCP`).join(', '), ...(o.spec.ports[0].nodePort ? { NodePort: o.spec.ports.map((p: any) => `${p.nodePort}/TCP`).join(', ') } : {}), Endpoints: endpoints(host, o).map(p => `${p.ip}:${o.spec.ports[0].targetPort}`).join(', ') || '<none>' }))
    else out(lines({ Name: o.metadata.name, ...(k === 'Namespace' ? { Status: 'Active' } : { Namespace: ns, Data: k === 'Secret' ? Object.entries(o.data ?? {}).map(([a, b]) => `${a} (${String(b).length} characters, hidden)`).join(', ') : `\n${list(o.data, ': ').replace(/, /g, '\n')}` }) }))
    return 0
  }
  const change = (name: string | undefined, work: (o: Manifest) => void, word: string) => {
    const o = JSON.parse(JSON.stringify(need('Deployment', name))) as Manifest
    work(o)
    check(o)
    store(o)
    out(`deployment.apps/${name} ${word}`)
    return 0
  }

  const run = async (): Promise<number> => {
    switch (verb) {
      case '': case 'help': case '--help':
        out('kubectl get pods|deployments|services|all   [-n NAMESPACE] [-o wide|yaml]\nkubectl describe pod NAME | logs NAME | exec NAME -- ls /\nkubectl run NAME --image=nginx\nkubectl create deployment NAME --image=nginx --replicas=2\nkubectl expose deployment NAME --port=80 --type=NodePort\nkubectl scale deployment NAME --replicas=3\nkubectl set image deployment/NAME CONTAINER=nginx:1.27\nkubectl rollout status|history|undo deployment/NAME\nkubectl create configmap|secret generic|namespace NAME\nkubectl apply -f FILE.yaml | delete pod NAME')
        return 0
      case 'version': out('Client Version: v1.31.0 (SPILMS simulator)\nServer Version: v1.31.0'); return 0
      case 'cluster-info': out(`Kubernetes control plane is running at https://${host.hostname}:6443`); return 0
      case 'config': {
        if (args[0] === 'set-context' && args.includes('--current') && ns !== kube.ns) { need('Namespace', ns); kube.ns = ns; out('Context "spilms" modified.'); return 0 }
        if (args[0] === 'current-context') { out('spilms'); return 0 }
        if (args[0] === 'view' || args[0] === 'get-contexts') { out(`context: spilms\nnamespace: ${kube.ns}`); return 0 }
        throw new BoxError('usage: kubectl config set-context --current --namespace=NAME')
      }
      case 'get': return get()
      case 'describe': return describe()
      case 'run': {
        const image = value('--image')
        const env = values('--env').map(row => { const [name, v] = row.split(/=(.*)/s); return { name, value: v ?? '' } })
        const port = value('--port')
        const labels = pairs((value('--labels', '-l') ?? '').split(',').filter(Boolean))
        flag('--restart=Never', '--command')
        const name = args.shift()
        if (!name || !image) throw new BoxError('error: required flag(s) "image" not set\nusage: kubectl run NAME --image=nginx')
        return create({ apiVersion: 'v1', kind: 'Pod', metadata: { name, namespace: ns, labels: Object.keys(labels).length ? labels : { run: name } }, spec: { containers: [{ name, image, ...(port ? { ports: [{ containerPort: Number(port) }] } : {}), ...(env.length ? { env } : {}), ...(inner.length ? { command: inner } : {}) }] } })
      }
      case 'create': case 'apply': {
        const files = values('-f', '--filename')
        if (files.length) {
          for (const file of files) for (const o of manifests(file)) {
            if (verb === 'create' || dry) { create(o); continue }
            check(o)
            const same = JSON.stringify(kube.objects[keyOf(o)]) === JSON.stringify(o)
            out(`${label(o.kind)}/${o.metadata.name} ${store(o) ? same ? 'unchanged' : 'configured' : 'created'}`)
          }
          return 0
        }
        if (verb === 'apply') throw new BoxError('error: must specify one of -f and -k\nusage: kubectl apply -f FILE.yaml')
        const what = args.shift() ?? ''
        if (what === 'secret' && args.shift() !== 'generic') throw new BoxError('usage: kubectl create secret generic NAME --from-literal=KEY=VALUE')
        const k = kind(what || undefined)
        if (k === 'Deployment') {
          const [image, replicas, port] = [value('--image'), value('--replicas'), value('--port')]
          const name = args.shift()
          if (!name || !image) throw new BoxError('error: required flag(s) "image" not set\nusage: kubectl create deployment NAME --image=nginx')
          return create(deployment(name, image, replicas === undefined ? 1 : Number(replicas), Number(port) || undefined))
        }
        if (k === 'ConfigMap' || k === 'Secret') {
          const data: Record<string, string> = pairs(values('--from-literal'))
          for (const row of values('--from-file')) { const [a, b] = row.includes('=') ? row.split('=') : [row.split('/').pop()!, row]; data[a] = read(b) }
          const name = args.shift()
          if (!name) throw new BoxError('error: exactly one NAME is required, got 0')
          return create({ apiVersion: 'v1', kind: k, metadata: { name, namespace: ns }, ...(k === 'Secret' ? { type: 'Opaque' } : {}), data: k === 'Secret' ? Object.fromEntries(Object.entries(data).map(([a, b]) => [a, close64(b)])) : data })
        }
        if (k === 'Namespace') { const name = args.shift(); if (!name) throw new BoxError('error: exactly one NAME is required, got 0'); return create({ apiVersion: 'v1', kind: k, metadata: { name } }) }
        throw new BoxError(`error: write a ${k} in a file and use kubectl apply -f, or use ${k === 'Pod' ? 'kubectl run' : 'kubectl expose'}`)
      }
      case 'expose': {
        const [port, to, type, name] = [value('--port'), value('--target-port'), value('--type'), value('--name')]
        const [k, from] = target()
        const o = need(k, from)
        const box = (k === 'Pod' ? o.spec : o.spec.template?.spec)?.containers?.[0]
        const no = Number(port ?? box?.ports?.[0]?.containerPort)
        if (!no) throw new BoxError(`error: couldn't find port via --port flag or introspection`)
        return create({ apiVersion: 'v1', kind: 'Service', metadata: { name: name ?? from!, namespace: ns, labels: { ...o.metadata.labels } }, spec: { type: type ?? 'ClusterIP', selector: k === 'Pod' ? o.metadata.labels : o.spec.selector.matchLabels, ports: [{ port: no, targetPort: Number(to ?? no) }] } })
      }
      case 'scale': {
        const count = value('--replicas')
        const [, name] = target()
        if (count === undefined || !/^\d+$/.test(count)) throw new BoxError('error: --replicas=COUNT is required')
        return change(name, o => { o.spec.replicas = Number(count) }, 'scaled')
      }
      case 'set': {
        const what = args.shift()
        const [, name] = target()
        if (what === 'image') {
          return change(name, o => {
            const boxes = o.spec.template.spec.containers
            for (const row of args.filter(a => a.includes('='))) { const [a, b] = row.split(/=(.*)/s); const hit = boxes.filter((x: any) => a === '*' || x.name === a); if (!hit.length) throw new BoxError(`error: unable to find container named "${a}" (it has: ${boxes.map((x: any) => x.name).join(', ')})`); hit.forEach((x: any) => { x.image = b }) }
            if (!args.some(a => a.includes('='))) throw new BoxError('usage: kubectl set image deployment/NAME CONTAINER=IMAGE')
          }, 'image updated')
        }
        if (what === 'env') {
          const from = value('--from')
          return change(name, o => {
            const box = o.spec.template.spec.containers[0]
            if (from) { const [a, b] = from.split('/'); const k = kind(a); need(k, b); box.envFrom = [...(box.envFrom ?? []), { [k === 'Secret' ? 'secretRef' : 'configMapRef']: { name: b } }] }
            for (const [k, v] of Object.entries(pairs(args.filter(a => a.includes('='))))) box.env = [...(box.env ?? []).filter((x: any) => x.name !== k), { name: k, value: v }]
          }, 'env updated')
        }
        throw new BoxError('usage: kubectl set image deployment/NAME CONTAINER=IMAGE')
      }
      case 'rollout': {
        const what = args.shift()
        const [, name] = target()
        const o = need('Deployment', name)
        const past = kube.past[keyOf(o)] ?? []
        if (what === 'status') {
          const up = readyOf(name!).filter(p => p.ready).length
          if (up === o.spec.replicas) { out(`deployment "${name}" successfully rolled out`); return 0 }
          out(`Waiting for deployment "${name}" rollout to finish: ${up} of ${o.spec.replicas} updated replicas are available...`)
          throw new BoxError('error: the new pods do not become ready. Look at: kubectl get pods')
        }
        if (what === 'history') { out(`deployment.apps/${name}`); table([['REVISION', 'IMAGE'], ...past.map((t, i) => [String(i + 1), t.spec.containers[0].image])]); return 0 }
        if (what === 'undo') {
          const to = value('--to-revision')
          const back = to ? past[Number(to) - 1] : past.at(-2)
          if (!back) throw new BoxError(to ? `error: unable to find specified revision ${to} in history` : 'error: no rollout history found')
          return change(name, x => { x.spec.template = JSON.parse(JSON.stringify(back)) }, 'rolled back')
        }
        if (what === 'restart') return change(name, x => { x.spec.template.metadata.annotations = { ...x.spec.template.metadata.annotations, restartedAt: new Date().toISOString() } }, 'restarted')
        throw new BoxError('usage: kubectl rollout status|history|undo|restart deployment/NAME')
      }
      case 'delete': {
        const files = values('-f', '--filename')
        const kill = (k: string, name: string) => {
          if (k === 'Namespace' && ['default', 'kube-system'].includes(name)) throw new BoxError(`Error from server (Forbidden): namespaces "${name}" is forbidden: this namespace may not be deleted`)
          if (k === 'Pod' && !kube.objects[key(k, name)]) {
            // A pod of a deployment comes back under a new name.
            const p = pod(name)
            const row = kube.pods[`Deployment/${ns}/${p.owner}`]
            row.ids = row.ids.filter(id => !name.endsWith(`-${id}`))
          } else {
            const id = keyOf(need(k, name))
            delete kube.objects[id]
            delete kube.past[id]
            if (k === 'Namespace') for (const [i, o] of Object.entries(kube.objects)) if (o.metadata.namespace === name) delete kube.objects[i]
            if (k === 'Namespace' && kube.ns === name) kube.ns = 'default'
          }
          settle(kube)
          out(`${label(k)} "${name}" deleted`)
        }
        flag('--force', '--now')
        if (files.length) { for (const f of files) for (const o of manifests(f)) kill(o.kind, o.metadata.name); return 0 }
        const every = flag('--all')
        const [first, ...rest] = args
        const [a, b] = (first ?? '').split('/')
        const k = kind(a || undefined)
        const names = every ? (k === 'Pod' ? podsOf(host).filter(p => p.ns === ns).map(p => p.name) : Object.values(kube.objects).filter(o => o.kind === k && o.metadata.namespace === ns).map(o => o.metadata.name)) : b ? [b, ...rest.map(r => r.split('/').pop()!)] : rest
        if (!names.length && !every) throw new BoxError('error: resource(s) were provided, but no name was specified')
        names.forEach(n => kill(k, n))
        return 0
      }
      case 'logs': {
        flag('-f', '--previous', '-p')
        const p = pod(args[0])
        if (!p.ready && !['CrashLoopBackOff', 'Completed'].includes(p.status)) throw new BoxError(`Error from server (BadRequest): container "${p.spec.containers[0].name}" in pod "${p.name}" is waiting to start: ${p.status}`)
        c.out(p.why || (p.image?.port ? `${p.image.base.split(':')[0]}: ready, listening on port ${p.image.port}\n` : ''))
        return 0
      }
      case 'exec': {
        flag('-it', '-i', '-t', '-ti')
        const p = pod(args.shift())
        if (!p.ready) throw new BoxError(`error: cannot exec into a container that is not running: ${p.status}`)
        const words = inner.length ? inner : args
        if (!words.length) throw new BoxError('error: you must specify at least one command for the container')
        return runInside({
          id: p.name, dir: p.image!.dir, env: { ...p.image!.env, ...p.env }, files: p.image!.files, web: p.image!.web,
          host: name => {
            const [first, space = p.ns] = name.split('.')
            const service = Object.values(kube.objects).find(o => o.kind === 'Service' && (serviceIp(o) === name || (o.metadata.name === first && o.metadata.namespace === space)))
            return service ? serviceAnswer(host, service, service.spec.ports[0]) : null
          },
        }, words, c.out, `kubectl exec ${p.name} --`)
      }
      case 'label': {
        const [k, name] = target()
        const o = need(k, name)
        o.metadata.labels = { ...o.metadata.labels, ...pairs(args.filter(a => a.includes('=') && !a.startsWith('--'))) }
        for (const a of args) if (/^[\w./]+-$/.test(a)) delete o.metadata.labels[a.slice(0, -1)]
        out(`${label(k)}/${name} labeled`)
        return 0
      }
      case 'edit': {
        const [k, name] = target()
        const o = need(k, name)
        c.io.edit(`${label(k)}/${name}`, yaml(o), text => {
          try {
            const next = loadAll(text)[0] as Manifest
            if (!next || next.kind !== k || next.metadata?.name !== name) return 'The kind and the name may not change.'
            check(next)
            store(next)
            return null
          } catch (error) { return (error as Error).message.split('\n')[0] }
        })
        return 0
      }
      default: throw new BoxError(['port-forward', 'top', 'autoscale', 'explain', 'cp', 'drain', 'cordon', 'taint', 'patch', 'replace', 'attach', 'annotate', 'auth', 'api-resources'].includes(verb) ? `kubectl ${verb}: a real command, but this simulator does not have it. Type kubectl help.` : `error: unknown command "${verb}" for "kubectl"`)
    }
  }
  try { return await run() } catch (error) {
    if (!(error instanceof BoxError)) throw error
    c.io.write(`${error.message}\n`, true)
    return error.code
  }
}
