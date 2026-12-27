import type { Docker, Kube } from './boxes'
import { newRepo, type Repo } from './repo'

// The machines of a terminal task: plain data, so it can be saved, sent to the server and marked there.
export interface FileNode { d?: 1; c?: string; m: number; o: string; g: string }
export interface Account { uid: number; home: string; shell: string; pass?: string; expires?: string; locked?: boolean }
export interface Iface { ip?: string; len?: number; up: boolean; mac: string; desc?: string; mode?: 'access' | 'trunk'; vlan?: number }
export interface Route { net: string; len: number; via: string }
export interface Service { active: boolean; enabled: boolean; port: number }
export interface Host {
  os: 'linux' | 'win' | 'router' | 'switch'
  hostname: string
  user: string
  files: Record<string, FileNode>
  users: Record<string, Account>
  groups: Record<string, { gid: number; members: string[] }>
  ifaces: Record<string, Iface>
  routes: Route[]
  services: Record<string, Service>
  cron: Record<string, string>
  names?: Record<string, string>
  dns?: string
  ufw: { on: boolean; allow: number[]; deny: number[] }
  vlans: Record<string, string>
  saved?: string
  repos?: Record<string, Repo>
  docker?: Docker
  kube?: Kube
  x: number
  y: number
}
export interface LogRow { h: string; u: string; c: string; ok: boolean }
export interface World { hosts: Record<string, Host>; cables: [string, string][]; log: LogRow[]; remotes?: Record<string, Repo>; pings?: Record<string, boolean> }

type FileSpec = string | { c?: string; d?: 1; m?: string; o?: string; g?: string }
export interface HostSpec {
  os?: Host['os']; hostname?: string; user?: string; x?: number; y?: number; dns?: string; sudo?: boolean
  files?: Record<string, FileSpec>; users?: Record<string, { pass?: string; shell?: string }>; groups?: Record<string, string[]>
  ifaces?: Record<string, { ip?: string; up?: boolean; mode?: 'access' | 'trunk'; vlan?: number }>
  routes?: Record<string, string>; services?: Record<string, Partial<Service> & { port: number }>
  names?: Record<string, string>; vlans?: Record<string, string>
}
/** "remotes" are empty Git servers; "setup" are commands that run before the student arrives. */
export interface WorldSpec { hosts: Record<string, HostSpec>; cables?: [string, string][]; remotes?: string[]; setup?: Array<string | [string, string]> }

export const parentOf = (path: string) => path.slice(0, path.lastIndexOf('/')) || '/'
export const baseOf = (path: string) => path.slice(path.lastIndexOf('/') + 1)

// PHP writes an empty list and an empty map the same way.
const map = <T>(value: unknown): Record<string, T> => (value && !Array.isArray(value) ? value as Record<string, T> : {})

/** Names typed by a student, such as "constructor", must not find what every JavaScript object has. */
export const bare = (world: World): World => {
  Object.setPrototypeOf(world.hosts, null)
  if (world.remotes) Object.setPrototypeOf(world.remotes, null)
  const repo = (r: Repo) => [r.branches, r.commits, r.remotes, r.seen, r.up, r.tags, r.index].forEach(row => Object.setPrototypeOf(row, null))
  Object.values(world.remotes ?? {}).forEach(repo)
  for (const host of Object.values(world.hosts)) for (const map of [host.files, host.users, host.groups, host.ifaces, host.services, host.cron, host.vlans, host.names, host.repos, host.docker?.images, host.docker?.containers, host.docker?.volumes, host.kube?.objects]) if (map) Object.setPrototypeOf(map, null)
  Object.values(world.hosts).forEach(host => Object.values(host.repos ?? {}).forEach(repo))
  return world
}

export const build = (spec: WorldSpec): World => {
  let mac = 0
  const hosts: Record<string, Host> = {}
  for (const [id, row] of Object.entries(spec.hosts)) {
    const os = row.os ?? 'linux'
    const user = row.user ?? 'student'
    const host: Host = {
      os, hostname: row.hostname ?? id, user, files: {}, users: {}, groups: {}, ifaces: {}, routes: [], services: {}, cron: {},
      ufw: { on: false, allow: [], deny: [] }, vlans: { 1: 'default', ...map<string>(row.vlans) }, x: row.x ?? 50, y: row.y ?? 50,
    }
    if (row.dns) host.dns = row.dns
    if (row.names) host.names = map<string>(row.names)
    for (const [name, i] of Object.entries(map<NonNullable<HostSpec['ifaces']>[string]>(row.ifaces))) {
      const [ip, len] = (i.ip ?? '').split('/')
      host.ifaces[name] = { up: i.up ?? true, mac: `02:42:ac:11:00:${(++mac).toString(16).padStart(2, '0')}` }
      if (ip) Object.assign(host.ifaces[name], { ip, len: Number(len) })
      if (os === 'switch') Object.assign(host.ifaces[name], { mode: i.mode ?? 'access', vlan: i.vlan ?? 1 })
    }
    for (const [to, via] of Object.entries(map<string>(row.routes))) {
      const [net, len] = to.split('/')
      host.routes.push({ net, len: Number(len), via })
    }
    if (os === 'linux') {
      const dir = (path: string, m = 0o755, o = 'root', g = o) => { host.files[path] = { d: 1, m, o, g } }
      for (const path of ['/', '/bin', '/etc', '/home', '/opt', '/srv', '/usr', '/var', '/var/log']) dir(path)
      dir('/tmp', 0o1777)
      dir('/root', 0o700)
      const account = (name: string, uid: number, home: string, shell: string, pass?: string) => {
        host.users[name] = { uid, home, shell, ...(pass ? { pass } : {}) }
        host.groups[name] = { gid: uid, members: [] }
      }
      account('root', 0, '/root', '/bin/bash')
      account('daemon', 1, '/usr/sbin', '/usr/sbin/nologin')
      host.groups.sudo = { gid: 27, members: [] }
      const people: Record<string, { pass?: string; shell?: string }> = { [user]: {}, ...map<{ pass?: string; shell?: string }>(row.users) }
      let uid = 1000
      for (const [name, person] of Object.entries(people)) {
        if (host.users[name]) continue
        account(name, uid++, `/home/${name}`, person.shell ?? '/bin/bash', person.pass)
        dir(`/home/${name}`, 0o750, name)
      }
      if (row.sudo !== false && user !== 'root') host.groups.sudo.members.push(user)
      for (const [name, members] of Object.entries(map<string[]>(row.groups))) host.groups[name] = { gid: uid++, members }
      const files: Record<string, FileSpec> = {
        '/etc/hosts': `127.0.0.1 localhost\n127.0.1.1 ${host.hostname}\n`, '/etc/resolv.conf': row.dns ? `nameserver ${row.dns}\n` : '',
        ...map<FileSpec>(row.files),
      }
      for (const [path, value] of Object.entries(files)) {
        const file = typeof value === 'string' ? { c: value } : value
        const mine = path.startsWith(`/home/${user}/`) ? user : 'root'
        const missing: string[] = []
        for (let up = parentOf(path); !host.files[up]; up = parentOf(up)) missing.unshift(up)
        missing.forEach(up => dir(up, 0o755, mine))
        host.files[path] = { ...(file.d ? { d: 1 as const } : { c: file.c ?? '' }), m: file.m ? parseInt(file.m, 8) : file.d ? 0o755 : 0o644, o: file.o ?? mine, g: file.g ?? file.o ?? mine }
      }
      host.services.ssh = { active: true, enabled: true, port: 22 }
    }
    for (const [name, s] of Object.entries(map<Partial<Service> & { port: number }>(row.services))) host.services[name] = { active: s.active ?? true, enabled: s.enabled ?? true, port: s.port }
    hosts[id] = host
  }
  return bare({ hosts, cables: spec.cables ?? [], log: [], ...(spec.remotes?.length ? { remotes: Object.fromEntries(spec.remotes.map(url => [url, newRepo()])) } : {}) })
}

export const inGroup = (host: Host, user: string, group: string) => user === group || !!host.groups[group]?.members.includes(user)
export const allowed = (host: Host, user: string, path: string, need: 4 | 2 | 1): boolean => {
  const node = host.files[path]
  if (!node) return false
  if (user === 'root') return need !== 1 || !!node.d || (node.m & 0o111) > 0
  const shift = node.o === user ? 6 : inGroup(host, user, node.g) ? 3 : 0
  return ((node.m >> shift) & need) === need
}
// Every folder on the way has to be open for the user.
export const canEnter = (host: Host, user: string, path: string) => {
  for (let up = parentOf(path); ; up = parentOf(up)) {
    if (host.files[up] && !allowed(host, user, up, 1)) return false
    if (up === '/') return true
  }
}
export const childrenOf = (host: Host, path: string) => {
  const start = path === '/' ? '/' : `${path}/`
  return Object.keys(host.files).filter(p => p !== '/' && p.startsWith(start) && !p.slice(start.length).includes('/')).sort((a, b) => baseOf(a).localeCompare(baseOf(b)))
}
export const resolvePath = (cwd: string, home: string, path: string) => {
  const full = path === '~' || path.startsWith('~/') ? home + path.slice(1) : path.startsWith('/') ? path : `${cwd}/${path}`
  const parts: string[] = []
  for (const part of full.split('/')) part === '..' ? parts.pop() : part && part !== '.' && parts.push(part)
  return `/${parts.join('/')}`
}
// Files that Linux keeps in step with its accounts.
export const madeFile = (host: Host, path: string): string | null => {
  if (path === '/etc/passwd') return Object.entries(host.users).map(([n, u]) => `${n}:x:${u.uid}:${host.groups[n]?.gid ?? u.uid}::${u.home}:${u.shell}\n`).join('')
  if (path === '/etc/group') return Object.entries(host.groups).map(([n, g]) => `${n}:x:${g.gid}:${g.members.join(',')}\n`).join('')
  if (path === '/etc/hostname') return `${host.hostname}\n`
  return null
}
