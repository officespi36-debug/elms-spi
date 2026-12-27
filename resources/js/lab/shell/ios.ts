import { inNet, isIp, lenOf, linked, lookup, maskOf, network, path, reach, routesOf } from './net'
import type { Io, Session } from './session'
import type { Host } from './world'

export type IosMode = 'user' | 'exec' | 'config' | 'if' | 'vlan'
const TAIL: Record<IosMode, string> = { user: '>', exec: '#', config: '(config)#', if: '(config-if)#', vlan: '(config-vlan)#' }
export const iosPrompt = (s: Session) => `${s.host.hostname}${TAIL[s.place.mode]}`

const FULL: Record<string, string> = { g: 'GigabitEthernet', f: 'FastEthernet' }
export const iosPort = (host: Host, text: string) => {
  const m = text.replace(/\s/g, '').match(/^([a-z]+)([\d/]+)$/i)
  const full = m && Object.values(FULL).find(name => name.toLowerCase().startsWith(m[1].toLowerCase()))
  return full && host.ifaces[full + m[2]] ? full + m[2] : null
}

export const runningConfig = (host: Host) => {
  const lines = [`hostname ${host.hostname}`, '!']
  for (const [id, name] of Object.entries(host.vlans)) if (id !== '1') lines.push(`vlan ${id}`, ` name ${name}`, '!')
  for (const [name, i] of Object.entries(host.ifaces)) {
    lines.push(`interface ${name}`)
    if (i.desc) lines.push(` description ${i.desc}`)
    if (host.os === 'router') lines.push(i.ip ? ` ip address ${i.ip} ${maskOf(i.len!)}` : ' no ip address')
    else if (i.mode === 'trunk') lines.push(' switchport mode trunk')
    else if (i.vlan !== 1) lines.push(` switchport access vlan ${i.vlan}`, ' switchport mode access')
    if (!i.up) lines.push(' shutdown')
    lines.push('!')
  }
  for (const r of host.routes) lines.push(`ip route ${r.net} ${r.len ? maskOf(r.len) : '0.0.0.0'} ${r.via}`)
  return [...lines, 'end'].join('\n')
}

interface Rule { in: IosMode[]; on?: Host['os']; say: string; about: string; run: (s: Session, a: string[], io: Io) => string | void | Promise<string | void> }
const EXEC: IosMode[] = ['user', 'exec']
const IN: IosMode[] = ['config', 'if', 'vlan']
const go = (s: Session, mode: IosMode, port = '') => { s.place.mode = mode; s.place.port = port }
const card = (s: Session) => s.host.ifaces[s.place.port]
const BAD = "% Invalid input detected at '^' marker."
const target = (a: string[]): [string, number] | null => { const len = lenOf(a[1]); return isIp(a[0]) && len >= 0 && network(a[0], len) === a[0] ? [a[0], len] : null }
const openInterface = (s: Session, a: string[]) => { const port = iosPort(s.host, a.join('')); if (!port) return BAD; go(s, 'if', port) }

const RULES: Rule[] = [
  { in: ['user'], say: 'enable', about: 'Turn on privileged commands', run: s => go(s, 'exec') },
  { in: ['exec'], say: 'disable', about: 'Go back to user mode', run: s => go(s, 'user') },
  { in: ['exec'], say: 'configure terminal', about: 'Enter configuration mode', run: (s, _, io) => { io.write('Enter configuration commands, one per line.  End with CNTL/Z.\n'); go(s, 'config') } },
  { in: EXEC, say: 'show ip interface brief', about: 'Interfaces, addresses and status', on: 'router', run: (s, _, io) => {
    io.write(`${'Interface'.padEnd(23)}${'IP-Address'.padEnd(16)}OK? Method ${'Status'.padEnd(22)}Protocol\n`)
    for (const [name, i] of Object.entries(s.host.ifaces)) io.write(`${name.padEnd(23)}${(i.ip ?? 'unassigned').padEnd(16)}YES ${i.ip ? 'manual' : 'unset '} ${(i.up ? linked(s.world, s.place.host, name) ? 'up' : 'down' : 'administratively down').padEnd(22)}${linked(s.world, s.place.host, name) ? 'up' : 'down'}\n`)
  } },
  { in: EXEC, say: 'show ip route', about: 'The routing table', on: 'router', run: (s, _, io) => {
    io.write('Codes: C - connected, S - static, * - candidate default\n\n')
    for (const r of routesOf(s.world, s.place.host)) io.write(r.via ? `S${r.len ? ' ' : '*'}   ${r.net}/${r.len} [1/0] via ${r.via}\n` : `C    ${r.net}/${r.len} is directly connected, ${r.dev}\n`)
  } },
  { in: ['exec'], say: 'show running-config', about: 'The settings in use now', run: (s, _, io) => io.write(`Building configuration...\n\n${runningConfig(s.host)}\n`) },
  { in: ['exec'], say: 'show startup-config', about: 'The settings that survive a restart', run: (s, _, io) => (s.host.saved ? io.write(`${s.host.saved}\n`) : 'startup-config is not present') },
  { in: EXEC, say: 'show vlan brief', about: 'VLANs and their ports', on: 'switch', run: (s, _, io) => {
    io.write(`VLAN ${'Name'.padEnd(20)} Status    Ports\n---- ${'-'.repeat(20)} --------- ----------------\n`)
    for (const [id, name] of Object.entries(s.host.vlans)) io.write(`${id.padEnd(4)} ${name.padEnd(20)} active    ${Object.entries(s.host.ifaces).filter(([, i]) => i.mode !== 'trunk' && String(i.vlan) === id).map(([n]) => n.replace('FastEthernet', 'Fa').replace('GigabitEthernet', 'Gi')).join(', ')}\n`)
  } },
  { in: EXEC, say: 'show interfaces trunk', about: 'Ports that carry every VLAN', on: 'switch', run: (s, _, io) => {
    io.write(`${'Port'.padEnd(22)}Mode   Status\n`)
    for (const [name, i] of Object.entries(s.host.ifaces)) if (i.mode === 'trunk') io.write(`${name.padEnd(22)}on     ${linked(s.world, s.place.host, name) ? 'trunking' : 'not-connected'}\n`)
  } },
  { in: ['exec'], say: 'copy running-config startup-config', about: 'Save the settings', run: (s, _, io) => { s.host.saved = runningConfig(s.host); io.write('Building configuration...\n[OK]\n') } },
  { in: ['exec'], say: 'write memory', about: 'Save the settings', run: (s, _, io) => { s.host.saved = runningConfig(s.host); io.write('Building configuration...\n[OK]\n') } },
  { in: EXEC, on: 'router', say: 'ping <address>', about: 'Is the other machine answering?', run: async (s, a, io) => {
    const ip = lookup(s.world, s.place.host, a[0])
    if (!ip) return '% Unrecognized host or address.'
    const way = reach(s.world, s.place.host, ip)
    io.write(`Sending 5, 100-byte ICMP Echos to ${ip}, timeout is 2 seconds:\n`)
    for (let i = 0; i < 5; i++) { await io.wait(200); io.write(way.ok ? '!' : '.') }
    const sum = `Success rate is ${way.ok ? 100 : 0} percent (${way.ok ? 5 : 0}/5)`
    io.write('\n')
    if (!way.ok) return sum
    io.write(`${sum}\n`)
  } },
  { in: EXEC, on: 'router', say: 'traceroute <address>', about: 'The routers on the way', run: async (s, a, io) => {
    if (!isIp(a[0])) return '% Unrecognized host or address.'
    const way = path(s.world, s.place.host, a[0])
    for (const [i, hop] of way.hops.entries()) { await io.wait(200); io.write(`  ${i + 1} ${reach(s.world, s.place.host, hop).ok ? hop : '* * *'}\n`) }
    if (!reach(s.world, s.place.host, a[0]).ok) return `  ${way.hops.length + 1}  *  *  *`
  } },
  { in: IN, say: 'hostname <name>', about: 'Name this device', run: (s, a) => { if (!/^[a-z][\w-]*$/i.test(a[0])) return '% Hostname must start with a letter'; s.host.hostname = a[0] } },
  { in: IN, say: 'interface <port>', about: 'Choose an interface, such as g0/0', run: openInterface },
  { in: IN, say: 'interface <type> <number>', about: 'Choose an interface', run: openInterface },
  { in: IN, on: 'router', say: 'ip route <network> <mask> <next-hop>', about: 'Add a static route', run: (s, a) => {
    const to = target(a)
    if (!to || !isIp(a[2])) return to || lenOf(a[1]) < 0 || !isIp(a[0]) ? BAD : '%Inconsistent address and mask'
    if (!s.host.routes.some(r => r.net === to[0] && r.len === to[1] && r.via === a[2])) s.host.routes.push({ net: to[0], len: to[1], via: a[2] })
  } },
  { in: IN, on: 'router', say: 'no ip route <network> <mask> <next-hop>', about: 'Remove a static route', run: (s, a) => {
    const at = s.host.routes.findIndex(r => r.net === a[0] && r.len === lenOf(a[1]) && r.via === a[2])
    if (at < 0) return '%No matching route to delete'
    s.host.routes.splice(at, 1)
  } },
  { in: ['if'], on: 'router', say: 'ip address <address> <mask>', about: 'Set the address', run: (s, a) => {
    const len = lenOf(a[1])
    if (!isIp(a[0]) || len < 1) return BAD
    if (len < 31 && network(a[0], len) === a[0]) return `Bad mask /${len} for address ${a[0]}`
    const clash = Object.entries(s.host.ifaces).find(([name, i]) => name !== s.place.port && i.ip && (inNet(a[0], i.ip, i.len!) || inNet(i.ip, a[0], len)))
    if (clash) return `% ${network(a[0], len)} overlaps with ${clash[0]}`
    Object.assign(card(s), { ip: a[0], len })
  } },
  { in: ['if'], on: 'router', say: 'no ip address', about: 'Remove the address', run: s => { delete card(s).ip; delete card(s).len } },
  { in: ['if'], say: 'no shutdown', about: 'Switch the interface on', run: (s, _, io) => {
    if (card(s).up) return
    card(s).up = true
    io.write(`%LINK-3-UPDOWN: Interface ${s.place.port}, changed state to ${linked(s.world, s.place.host, s.place.port) ? 'up' : 'down'}\n`)
  } },
  { in: ['if'], say: 'shutdown', about: 'Switch the interface off', run: (s, _, io) => { card(s).up = false; io.write(`%LINK-5-CHANGED: Interface ${s.place.port}, changed state to administratively down\n`) } },
  { in: ['if'], say: 'description <text...>', about: 'A note about the interface', run: (s, a) => { card(s).desc = a.join(' ') } },
  { in: ['if'], on: 'switch', say: 'switchport mode access', about: 'One VLAN on this port', run: s => { card(s).mode = 'access' } },
  { in: ['if'], on: 'switch', say: 'switchport mode trunk', about: 'All VLANs on this port', run: s => { card(s).mode = 'trunk' } },
  { in: ['if'], on: 'switch', say: 'switchport access vlan <id>', about: 'Put the port in a VLAN', run: (s, a, io) => {
    const id = Number(a[0])
    if (!(id >= 1 && id <= 4094)) return BAD
    if (!s.host.vlans[id]) { io.write(`% Access VLAN does not exist. Creating vlan ${id}\n`); s.host.vlans[id] = `VLAN${String(id).padStart(4, '0')}` }
    card(s).vlan = id
  } },
  { in: IN, on: 'switch', say: 'vlan <id>', about: 'Create or open a VLAN', run: (s, a) => {
    const id = Number(a[0])
    if (!(id >= 1 && id <= 4094)) return BAD
    s.host.vlans[id] ??= `VLAN${String(id).padStart(4, '0')}`
    go(s, 'vlan', String(id))
  } },
  { in: IN, on: 'switch', say: 'no vlan <id>', about: 'Remove a VLAN', run: (s, a) => { if (a[0] === '1') return '%Default VLAN 1 may not be deleted.'; delete s.host.vlans[a[0]] } },
  { in: ['vlan'], say: 'name <name>', about: 'Name the VLAN', run: (s, a) => { s.host.vlans[s.place.port] = a[0] } },
  { in: [...EXEC, ...IN], say: 'exit', about: 'One step back', run: s => go(s, ({ user: 'user', exec: 'user', config: 'exec', if: 'config', vlan: 'config' } as const)[s.place.mode]) },
  { in: IN, say: 'end', about: 'Back to privileged mode', run: s => go(s, 'exec') },
]

const open = (s: Session, mode: IosMode) => RULES.filter(r => r.in.includes(mode) && (!r.on || r.on === s.host.os))
/** Words may be shortened, as on a real device: "sh ip int br". */
const fits = (rule: Rule, words: string[]): { args: string[]; exact: number } | null => {
  const want = rule.say.split(' ')
  const args: string[] = []
  let exact = 0
  for (const [i, w] of want.entries()) {
    if (w.endsWith('...>')) return words.length > i ? { args: words.slice(i), exact } : null
    if (words[i] === undefined) return null
    if (w.startsWith('<')) args.push(words[i])
    else if (!w.startsWith(words[i].toLowerCase())) return null
    else if (w === words[i].toLowerCase()) exact++
  }
  return words.length === want.length ? { args, exact } : null
}

export const iosWords = (s: Session, typed: string[]) => [...new Set(open(s, s.place.mode).flatMap(r => {
  const want = r.say.split(' ')
  return typed.every((w, i) => want[i] && (want[i].startsWith('<') || want[i].startsWith(w.toLowerCase()))) && want[typed.length] ? [want[typed.length]] : []
}))]

export const runIos = async (s: Session, line: string, io: Io): Promise<boolean> => {
  const fail = (text: string) => { io.write(`${text}\n`, true); return false }
  if (line.endsWith('?')) {
    const typed = line.slice(0, -1).trim().split(/\s+/).filter(Boolean)
    const rows = open(s, s.place.mode).filter(r => typed.every((w, i) => { const x = r.say.split(' ')[i]; return x && (x.startsWith('<') || x.startsWith(w.toLowerCase())) }))
    if (!rows.length) return fail('% Unrecognized command')
    io.write(rows.map(r => `  ${r.say.padEnd(40)}${r.about}\n`).join(''))
    return true
  }
  let words = line.split(/\s+/)
  const back = s.place.mode
  // "do" runs an exec command from inside configuration mode.
  const doing = IN.includes(back) && words[0].toLowerCase() === 'do' && words.length > 1
  if (doing) words = words.slice(1)
  const found = open(s, doing ? 'exec' : back).flatMap(rule => { const m = fits(rule, words); return m ? [{ rule, ...m }] : [] }).sort((a, b) => b.exact - a.exact)
  if (!found.length) {
    const start = iosWords(s, words)
    if (start.length && !doing) return fail('% Incomplete command.')
    const elsewhere = (['exec', 'config', 'if'] as const).find(m => open(s, m).some(r => fits(r, words)))
    return fail(elsewhere ? `${BAD}\n(This command belongs to: ${s.host.hostname}${TAIL[elsewhere]})` : BAD)
  }
  const names = new Set(found.filter(f => f.exact === found[0].exact).map(f => f.rule.say.split(' ')[0]))
  if (names.size > 1) return fail(`% Ambiguous command:  "${words.join(' ')}"`)
  const message = await found[0].rule.run(s, found[0].args, io)
  return message ? fail(message) : true
}
