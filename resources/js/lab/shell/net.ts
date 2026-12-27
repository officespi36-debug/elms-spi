import { behindPort } from './boxes'
import type { Host, World } from './world'

export const toNumber = (ip: string) => ip.split('.').reduce((sum, part) => sum * 256 + Number(part), 0)
export const toIp = (n: number) => [24, 16, 8, 0].map(s => Math.floor(n / 2 ** s) % 256).join('.')
export const isIp = (text: string) => /^\d{1,3}(\.\d{1,3}){3}$/.test(text) && text.split('.').every(p => Number(p) < 256)
export const network = (ip: string, len: number) => toIp(Math.floor(toNumber(ip) / 2 ** (32 - len)) * 2 ** (32 - len))
export const broadcast = (ip: string, len: number) => toIp(toNumber(network(ip, len)) + 2 ** (32 - len) - 1)
export const maskOf = (len: number) => toIp(2 ** 32 - 2 ** (32 - len))
export const lenOf = (mask: string) => { const len = isIp(mask) ? Array.from({ length: 33 }, (_, i) => i).find(i => (i ? maskOf(i) : '0.0.0.0') === mask) : undefined; return len ?? -1 }
export const inNet = (ip: string, net: string, len: number) => network(ip, len) === network(net, len)

const other = (world: World, port: string) => {
  const cable = world.cables.find(row => row.includes(port))
  return cable ? (cable[0] === port ? cable[1] : cable[0]) : null
}
const split = (port: string): [string, string] => { const at = port.indexOf(':'); return [port.slice(0, at), port.slice(at + 1)] }
const portOf = (world: World, port: string) => { const [host, name] = split(port); return world.hosts[host]?.ifaces[name] }

/** The cable is in and both ends are switched on. */
export const linked = (world: World, host: string, iface: string) => {
  const far = other(world, `${host}:${iface}`)
  return !!world.hosts[host].ifaces[iface]?.up && !!far && !!portOf(world, far)?.up
}

/** The card that answers for an address in the same local network, going through switches and their VLANs. */
const neighbour = (world: World, host: string, iface: string, ip: string): [string, string] | null => {
  const seen = new Set<string>()
  const queue: [string, number | null][] = [[`${host}:${iface}`, null]]
  while (queue.length) {
    const [from, tag] = queue.shift()!
    const [h, i] = split(from)
    const to = other(world, from)
    if (!to || !linked(world, h, i)) continue
    const [name, port] = split(to)
    const node = world.hosts[name]
    const card = node.ifaces[port]
    if (node.os !== 'switch') {
      if (card.ip === ip && (tag === null || tag === 1)) return [name, port]
      continue
    }
    const vlan = card.mode === 'trunk' ? tag ?? 1 : card.vlan ?? 1
    if ((card.mode !== 'trunk' && tag !== null && tag !== 1) || !node.vlans[vlan] || seen.has(`${to}|${vlan}`)) continue
    seen.add(`${to}|${vlan}`)
    for (const [out, row] of Object.entries(node.ifaces)) {
      if (out === port || !row.up) continue
      if (row.mode === 'trunk') queue.push([`${name}:${out}`, vlan])
      else if ((row.vlan ?? 1) === vlan) queue.push([`${name}:${out}`, null])
    }
  }
  return null
}

export interface RouteRow { net: string; len: number; via: string | null; dev: string }
export const routesOf = (world: World, name: string): RouteRow[] => {
  const host = world.hosts[name]
  const near: RouteRow[] = Object.entries(host.ifaces).filter(([dev, i]) => i.ip && linked(world, name, dev)).map(([dev, i]) => ({ net: network(i.ip!, i.len!), len: i.len!, via: null, dev }))
  const far = host.routes.flatMap(row => {
    const dev = near.find(n => inNet(row.via, n.net, n.len))?.dev
    return dev ? [{ net: row.net, len: row.len, via: row.via, dev }] : []
  })
  return [...near, ...far].sort((a, b) => b.len - a.len)
}

export interface Path { ok: boolean; hops: string[]; why: '' | 'no-route' | 'no-answer'; host: string; from: string }
export const path = (world: World, src: string, dst: string): Path => {
  const hops: string[] = []
  let at = src
  let from = ''
  for (let ttl = 0; ttl < 16; ttl++) {
    if (dst.startsWith('127.') || Object.values(world.hosts[at].ifaces).some(i => i.ip === dst && i.up)) return { ok: true, hops: hops.length ? hops : [dst], why: '', host: at, from: from || dst }
    if (at !== src && world.hosts[at].os !== 'router') break
    const route = routesOf(world, at).find(row => inNet(dst, row.net, row.len))
    if (!route) return { ok: false, hops, why: 'no-route', host: at, from }
    from ||= world.hosts[at].ifaces[route.dev].ip!
    const next = neighbour(world, at, route.dev, route.via ?? dst)
    if (!next) return { ok: false, hops, why: 'no-answer', host: at, from }
    at = next[0]
    hops.push(route.via ?? dst)
  }
  return { ok: false, hops, why: 'no-answer', host: at, from }
}

/** There and back again: an answer needs a way home. */
export const reach = (world: World, src: string, dst: string): Path => {
  const there = path(world, src, dst)
  if (!there.ok || there.host === src) return there
  const back = path(world, there.host, there.from)
  return back.ok ? there : { ...there, ok: false, why: 'no-answer', host: back.host }
}

export const portState = (world: World, src: string, dst: string, port: number): 'open' | 'closed' | 'blocked' | 'away' => {
  const way = reach(world, src, dst)
  if (!way.ok) return 'away'
  const host = world.hosts[way.host]
  if (way.host !== src && host.ufw.on && !host.ufw.allow.includes(port)) return 'blocked'
  return Object.values(host.services).some(s => s.active && s.port === port) || behindPort(host, port) ? 'open' : 'closed'
}

export const nameServer = (host: Host) => (host.os === 'linux' ? (host.files['/etc/resolv.conf']?.c ?? '').match(/^\s*nameserver\s+(\S+)/m)?.[1] : host.dns) ?? ''
export const askDns = (world: World, src: string, name: string): { ip?: string; server: string; why?: 'away' | 'unknown' } => {
  const server = nameServer(world.hosts[src])
  if (!server) return { server, why: 'away' }
  const way = reach(world, src, server)
  const names = way.ok ? world.hosts[way.host].names : undefined
  if (!names) return { server, why: 'away' }
  return names[name.toLowerCase()] ? { server, ip: names[name.toLowerCase()] } : { server, why: 'unknown' }
}
export const lookup = (world: World, src: string, name: string): string | null => {
  if (isIp(name)) return name
  if (name === 'localhost') return '127.0.0.1'
  const host = world.hosts[src]
  if (name === host.hostname) return '127.0.0.1'
  for (const line of (host.files['/etc/hosts']?.c ?? '').split('\n')) {
    const [ip, ...names] = line.replace(/#.*/, '').trim().split(/\s+/)
    if (names.includes(name) && isIp(ip)) return ip
  }
  return askDns(world, src, name).ip ?? null
}

/** Who can reach whom, sent along when a task is checked. */
export const allPings = (world: World) => {
  const result: Record<string, boolean> = {}
  const addresses = Object.values(world.hosts).flatMap(h => Object.values(h.ifaces).flatMap(i => (i.ip ? [i.ip] : [])))
  for (const [name, host] of Object.entries(world.hosts)) if (host.os !== 'switch') for (const ip of addresses) result[`${name}>${ip}`] = reach(world, name, ip).ok
  return result
}
