import { hash } from './hash'
import type { Host } from './world'

// What Docker and Kubernetes share: images, and what runs inside a container. Plain data and rules, no parser.
export interface Image { id: string; port?: number; files: Record<string, string>; env: Record<string, string>; cmd: string; dir: string; web?: string; base: string }
export interface Container { id: string; image: string; running: boolean; ports: Record<string, number>; env: Record<string, string>; mounts: Record<string, string>; net: string; log: string; code: number; app?: string; service?: string }
export interface Docker { images: Record<string, Image>; containers: Record<string, Container>; networks: string[]; volumes: Record<string, Record<string, string>> }
export const newDocker = (): Docker => ({ images: Object.create(null), containers: Object.create(null), networks: ['bridge', 'host', 'none'], volumes: Object.create(null) })

// The images that can be pulled. Nothing is downloaded: they only behave like the real ones.
interface Known { tags: string[]; port?: number; web?: string; cmd: string; needs?: string[]; files?: Record<string, string> }
export const HUB: Record<string, Known> = {
  nginx: { tags: ['latest', 'alpine', '1.25', '1.26', '1.27', '1.27-alpine'], port: 80, web: '/usr/share/nginx/html', cmd: "nginx -g 'daemon off;'", files: { '/usr/share/nginx/html/index.html': '<h1>Welcome to nginx!</h1>\n' } },
  httpd: { tags: ['latest', 'alpine', '2.4'], port: 80, web: '/usr/local/apache2/htdocs', cmd: 'httpd-foreground', files: { '/usr/local/apache2/htdocs/index.html': '<html><body><h1>It works!</h1></body></html>\n' } },
  redis: { tags: ['latest', 'alpine', '7'], port: 6379, cmd: 'redis-server' },
  mysql: { tags: ['latest', '8', '8.0', '8.4'], port: 3306, cmd: 'mysqld', needs: ['MYSQL_ROOT_PASSWORD', 'MYSQL_ALLOW_EMPTY_PASSWORD', 'MYSQL_RANDOM_ROOT_PASSWORD'] },
  postgres: { tags: ['latest', '16', '17', 'alpine'], port: 5432, cmd: 'postgres', needs: ['POSTGRES_PASSWORD'] },
  alpine: { tags: ['latest', '3.20'], cmd: '/bin/sh', files: { '/etc/os-release': 'NAME="Alpine Linux"\n' } },
  ubuntu: { tags: ['latest', '22.04', '24.04'], cmd: '/bin/bash', files: { '/etc/os-release': 'NAME="Ubuntu"\n' } },
  busybox: { tags: ['latest'], cmd: 'sh', files: { '/etc/passwd': 'root:x:0:0:root:/root:/bin/sh\n' } },
  'hello-world': { tags: ['latest'], cmd: '/hello' },
}
export const known = (ref: string) => { const [name, tag = 'latest'] = ref.split(':'); return Object.hasOwn(HUB, name) && HUB[name].tags.includes(tag) ? { ...HUB[name], name, tag } : null }
/** Why this image would stop right after starting, or null. */
export const missingEnv = (base: string, env: Record<string, string>) => {
  const needs = known(base)?.needs
  return needs && !needs.some(k => env[k]) ? `error: database is uninitialized and password option is not specified\n  You need to specify ${needs.length > 1 ? `one of: ${needs.join(', ')}` : needs[0]}\n` : null
}
export const full = (ref: string) => (ref.includes(':') ? ref : `${ref}:latest`)
export const pulled = (ref: string): Image | null => {
  const row = known(ref)
  return row ? { id: hash(`image ${row.name}:${row.tag}`).slice(0, 12), port: row.port, files: { ...row.files }, env: {}, cmd: row.cmd, dir: '/', web: row.web, base: `${row.name}:${row.tag}` } : null
}

/** A container seen from the inside. */
export interface Inside { id: string; dir: string; env: Record<string, string>; files: Record<string, string>; web?: string; host(name: string): { up: boolean; page?: string | null } | null }
/** Files of a container: its image, with the mounts on top. */
export const filesOf = (host: Host, box: Container): Record<string, string> => {
  const docker = host.docker!
  const files = { ...docker.images[box.image]?.files }
  for (const [to, from] of Object.entries(box.mounts).sort((a, b) => a[0].length - b[0].length)) {
    for (const path of Object.keys(files)) if (path === to || path.startsWith(`${to}/`)) delete files[path]
    if (from.startsWith('/')) { for (const [path, node] of Object.entries(host.files)) if (!node.d && (path === from || path.startsWith(`${from}/`))) files[to + path.slice(from.length)] = node.c ?? '' } else for (const [path, text] of Object.entries(docker.volumes[from] ?? {})) files[to + path] = text
  }
  return files
}
/** The page a web image answers with: null is "not found", undefined is "this is no web server". */
export const pageOf = (web: string | undefined, files: Record<string, string>, url: string): string | null | undefined => (web ? files[`${web}${url === '/' ? '/index.html' : url}`] ?? null : undefined)

export class BoxError extends Error { constructor(message: string, public code = 1) { super(message) } }
/** The few programs that a container of the simulator can run. */
export const runInside = (box: Inside, words: string[], out: (text: string) => void, how: string): number => {
  const [what, ...rest] = ['sh', 'bash', '/bin/sh', '/bin/bash'].includes(words[0]) && words[1] === '-c' ? (words[2] ?? '').split(/\s+/) : words
  const path = (p = '.') => (p.startsWith('/') ? p.replace(/(.)\/$/, '$1') : `${box.dir === '/' ? '' : box.dir}/${p}`.replace(/\/\.$/, '') || '/')
  const say = (text: string) => out(`${text}\n`)
  if (what === 'echo') { say(rest.join(' ')); return 0 }
  if (what === 'env' || what === 'printenv') {
    const env: Record<string, string> = { HOSTNAME: box.id, ...box.env }
    if (rest[0]) { if (!Object.hasOwn(env, rest[0])) return 1; say(env[rest[0]]) } else Object.entries(env).forEach(([k, v]) => say(`${k}=${v}`))
    return 0
  }
  if (what === 'hostname') { say(box.id); return 0 }
  if (what === 'pwd') { say(box.dir); return 0 }
  if (what === 'sleep' || what === 'true') return 0
  if (what === 'date') { say(new Date().toUTCString()); return 0 }
  if (what === 'cat') {
    for (const name of rest) { if (!Object.hasOwn(box.files, path(name))) throw new BoxError(`cat: ${name}: No such file or directory`); out(box.files[path(name)]) }
    return 0
  }
  if (what === 'ls') {
    const at = path(rest.find(a => !a.startsWith('-')))
    if (Object.hasOwn(box.files, at)) { say(at); return 0 }
    const lead = at === '/' ? '/' : `${at}/`
    const names = [...new Set(Object.keys(box.files).filter(p => p.startsWith(lead)).map(p => p.slice(lead.length).split('/')[0]))].sort()
    if (!names.length) throw new BoxError(`ls: ${at}: No such file or directory`)
    say(names.join('\n'))
    return 0
  }
  if (what === 'ping' || what === 'curl' || what === 'wget') {
    const name = (rest.find((a, i) => !a.startsWith('-') && rest[i - 1] !== '-c') ?? '').replace(/^https?:\/\//, '').split(/[:/]/)[0]
    const far = box.host(name)
    if (!far) throw new BoxError(what === 'ping' ? `ping: bad address '${name}'` : `curl: (6) Could not resolve host: ${name}`)
    if (what === 'ping') { say(`PING ${name}: 56 data bytes\n64 bytes from ${name}: seq=0 ttl=64 time=0.1 ms\n\n--- ${name} ping statistics ---\n1 packets transmitted, 1 packets received, 0% packet loss`); return 0 }
    if (!far.up) throw new BoxError(`curl: (7) Failed to connect to ${name}: Connection refused`, 7)
    if (far.page === undefined) throw new BoxError('curl: (52) Empty reply from server', 52)
    out(far.page ?? '<h1>404 Not Found</h1>\n')
    return 0
  }
  if (['sh', 'bash', '/bin/sh', '/bin/bash'].includes(what)) throw new BoxError(`An open shell inside a container is not in this simulator.\nRun one command: ${how} ls /`, 126)
  throw new BoxError(`exec: "${what}": executable file not found in $PATH\n(In a container the simulator has: ls, cat, env, echo, pwd, hostname, date, ping, curl)`, 127)
}

// ---- Kubernetes: objects are kept as their manifests, and the pods of a deployment are worked out from them.
/* eslint-disable @typescript-eslint/no-explicit-any */
export interface Manifest { apiVersion: string; kind: string; metadata: { name: string; namespace?: string; labels?: Record<string, string>; annotations?: Record<string, string> }; [key: string]: any }
export interface Kube { ns: string; objects: Record<string, Manifest>; pods: Record<string, { hash: string; ids: string[] }>; past: Record<string, any[]>; next: number }
export const newKube = (): Kube => ({ ns: 'default', objects: Object.fromEntries(['default', 'kube-system'].map(name => [`Namespace//${name}`, { apiVersion: 'v1', kind: 'Namespace', metadata: { name } }])), pods: {}, past: {}, next: 1 })
export const keyOf = (o: Manifest) => `${o.kind}/${o.kind === 'Namespace' ? '' : o.metadata.namespace ?? 'default'}/${o.metadata.name}`
export interface Pod { name: string; ns: string; labels: Record<string, string>; spec: any; owner?: string; status: string; ready: boolean; image?: Image; env: Record<string, string>; ip: string; why: string }

/** Keeps the names of the pods of each deployment in step with what it asks for. */
export const settle = (kube: Kube) => {
  for (const [key, o] of Object.entries(kube.objects)) {
    if (o.kind !== 'Deployment') continue
    const mark = hash(JSON.stringify(o.spec.template)).slice(0, 9)
    const now = kube.pods[key]?.hash === mark ? kube.pods[key].ids : []
    const want = o.spec.replicas ?? 1
    while (now.length < want) now.push(hash(`${key} ${mark} ${kube.next++}`).replace(/[0-9]/g, d => 'bcdfghjklm'[Number(d)]).slice(0, 5))
    kube.pods[key] = { hash: mark, ids: now.slice(0, want) }
  }
  for (const key of Object.keys(kube.pods)) if (!kube.objects[key]) delete kube.pods[key]
}
export const podsOf = (host: Host): Pod[] => {
  const kube = host.kube
  if (!kube) return []
  const state = (name: string, ns: string, labels: Record<string, string>, spec: any, owner?: string): Pod => {
    const box = spec?.containers?.[0] ?? {}
    const env: Record<string, string> = {}
    const pod: Pod = { name, ns, labels, spec, owner, status: 'Running', ready: true, env, ip: `10.244.0.${parseInt(hash(`${ns}/${name}`).slice(0, 4), 16) % 250 + 4}`, why: '' }
    const bad = (status: string, why: string): Pod => ({ ...pod, status, ready: false, why })
    const ref = String(box.image ?? '')
    const image = host.docker?.images[full(ref)] ?? pulled(ref)
    if (!image) return bad('ImagePullBackOff', `Failed to pull image "${ref}": not found`)
    pod.image = image
    const from = (kind: string, row: any) => kube.objects[`${kind}/${ns}/${row?.name}`]
    for (const [kind, key] of [['ConfigMap', 'configMapRef'], ['Secret', 'secretRef']] as const) {
      for (const row of box.envFrom ?? []) {
        if (!row?.[key]) continue
        const o = from(kind, row[key])
        if (!o) return bad('CreateContainerConfigError', `${kind.toLowerCase()} "${row[key].name}" not found`)
        for (const [k, v] of Object.entries(o.data ?? {})) env[k] = kind === 'Secret' ? open64(String(v)) : String(v)
      }
    }
    for (const row of box.env ?? []) {
      const [kind, link] = row.valueFrom?.configMapKeyRef ? ['ConfigMap', row.valueFrom.configMapKeyRef] : row.valueFrom?.secretKeyRef ? ['Secret', row.valueFrom.secretKeyRef] : ['', null]
      if (!link) { env[row.name] = String(row.value ?? ''); continue }
      const value = from(kind, link)?.data?.[link.key]
      if (value === undefined) return bad('CreateContainerConfigError', from(kind, link) ? `couldn't find key ${link.key} in ${kind} ${ns}/${link.name}` : `${kind.toLowerCase()} "${link.name}" not found`)
      env[row.name] = kind === 'Secret' ? open64(String(value)) : String(value)
    }
    const lacks = missingEnv(image.base, { ...image.env, ...env })
    if (lacks) return bad('CrashLoopBackOff', lacks)
    const words = [...(box.command ?? []), ...(box.args ?? [])].map(String)
    if (image.port ? false : !/sleep|while|tail/.test(words.join(' '))) return owner ? bad('CrashLoopBackOff', 'The program of this container ends at once, and a deployment starts it again.\n') : bad('Completed', '')
    return pod
  }
  return Object.entries(kube.objects).flatMap(([key, o]) => {
    const ns = o.metadata.namespace ?? 'default'
    if (o.kind === 'Pod') return [state(o.metadata.name, ns, o.metadata.labels ?? {}, o.spec)]
    if (o.kind !== 'Deployment') return []
    return (kube.pods[key]?.ids ?? []).map(id => state(`${o.metadata.name}-${kube.pods[key].hash}-${id}`, ns, o.spec.template.metadata?.labels ?? {}, o.spec.template.spec, o.metadata.name))
  }).sort((a, b) => (a.name < b.name ? -1 : 1))
}
export const open64 = (text: string) => { try { return new TextDecoder().decode(Uint8Array.from(atob(text), ch => ch.charCodeAt(0))) } catch { return '' } }
export const close64 = (text: string) => btoa(String.fromCharCode(...new TextEncoder().encode(text)))
export const endpoints = (host: Host, service: Manifest) => {
  const want = Object.entries(service.spec?.selector ?? {})
  return want.length ? podsOf(host).filter(p => p.ready && p.ns === (service.metadata.namespace ?? 'default') && want.every(([k, v]) => p.labels[k] === String(v))) : []
}
export const serviceIp = (service: Manifest) => `10.96.${parseInt(hash(keyOf(service)).slice(0, 2), 16) % 250}.${parseInt(hash(keyOf(service)).slice(2, 4), 16) % 250 + 2}`
/** What a service answers on one of its ports: undefined page means that something other than a web server is there. */
export const serviceAnswer = (host: Host, service: Manifest, port: any, url = '/'): { up: boolean; page?: string | null } => {
  const row = (service.spec?.ports ?? []).find((p: any) => p === port || p.port === port)
  const pod = row && endpoints(host, service).find(p => p.image?.port === Number(row.targetPort ?? row.port))
  return pod ? { up: true, page: pageOf(pod.image!.web, pod.image!.files, url) } : { up: false }
}

/** Who listens on a port of this machine besides its own services: published containers and NodePorts. */
export const behindPort = (host: Host, port: number, url = '/'): { page?: string | null } | null => {
  const box = Object.values(host.docker?.containers ?? {}).find(k => k.running && k.ports[port])
  if (box) return host.docker!.images[box.image]?.port === box.ports[port] ? { page: pageOf(host.docker!.images[box.image].web, filesOf(host, box), url) } : null
  for (const o of Object.values(host.kube?.objects ?? {})) {
    const row = o.kind === 'Service' && (o.spec?.ports ?? []).find((p: any) => p.nodePort === port)
    if (row) { const answer = serviceAnswer(host, o, row, url); return answer.up ? { page: answer.page } : null }
  }
  return null
}
