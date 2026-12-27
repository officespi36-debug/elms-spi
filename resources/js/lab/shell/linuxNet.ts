import { behindPort, serviceAnswer, serviceIp } from './boxes'
import { askDns, broadcast, inNet, isIp, linked, lookup, maskOf, network, path, portState, reach, routesOf } from './net'
import { placeOn, Stopped } from './session'
import { parentOf } from './world'
import type { Cmd } from './linux'

export const NETWORK = ['ip', 'ifconfig', 'route', 'arp', 'ping', 'traceroute', 'nslookup', 'dig', 'host', 'ss', 'netstat', 'curl', 'ssh', 'ssh-keygen', 'ssh-copy-id', 'ufw']

const root = (c: Cmd) => (c.user === 'root' ? 0 : c.fail('Operation not permitted (this needs root: use sudo)', 2))
const cards = (c: Cmd) => Object.entries(c.host.ifaces)
const cidr = (text = ''): [string, number] | null => { const m = text.match(/^([\d.]+)\/(\d+)$/); return m && isIp(m[1]) && Number(m[2]) <= 32 ? [m[1], Number(m[2])] : null }
/** Machines of the same network that answer: what a real card would have learned. */
const seen = (c: Cmd) => Object.entries(c.s.world.hosts).flatMap(([name, h]) => (name === c.s.place.host ? [] : Object.values(h.ifaces).flatMap(i => {
  const dev = i.ip && cards(c).find(([, mine]) => mine.ip && inNet(i.ip!, mine.ip, mine.len!))?.[0]
  return dev && c.s.world.log.some(r => r.h === c.s.place.host && r.c.includes(i.ip!)) && reach(c.s.world, c.s.place.host, i.ip!).ok ? [{ ip: i.ip!, mac: i.mac, dev }] : []
})))

const ip = (c: Cmd): number | void => {
  const args = c.args.filter(a => !/^-(4|br|c|brief|color)$/.test(a))
  const brief = c.args.some(a => /^-br/.test(a))
  const what = args.shift() ?? ''
  const is = (full: string, word = what) => word !== '' && full.startsWith(word)
  if (is('address') || is('link')) {
    const link = !is('address')
    const verb = args.shift() ?? 'show'
    if (verb === 'show' || verb === 'list' || verb === 's' || verb === 'ls') {
      const only = args[args[0] === 'dev' ? 1 : 0]
      if (only && !c.host.ifaces[only] && only !== 'lo') return c.fail(`Device "${only}" does not exist.`)
      if (!only || only === 'lo') c.out(brief ? `lo               UNKNOWN        ${link ? '' : '127.0.0.1/8'}\n` : `1: lo: <LOOPBACK,UP,LOWER_UP> state UNKNOWN\n${link ? '' : '    inet 127.0.0.1/8 scope host lo\n'}`)
      cards(c).forEach(([name, i], at) => {
        if (only && only !== name) return
        const live = linked(c.s.world, c.s.place.host, name)
        const state = live ? 'UP' : 'DOWN'
        if (brief) return c.out(`${name.padEnd(16)} ${state.padEnd(14)} ${link ? i.mac : i.ip ? `${i.ip}/${i.len}` : ''}\n`)
        c.out(`${at + 2}: ${name}: <BROADCAST,MULTICAST${i.up ? live ? ',UP,LOWER_UP' : ',NO-CARRIER,UP' : ''}> state ${state}\n    link/ether ${i.mac} brd ff:ff:ff:ff:ff:ff\n`)
        if (!link && i.ip) c.out(`    inet ${i.ip}/${i.len} brd ${broadcast(i.ip, i.len!)} scope global ${name}\n`)
      })
      return
    }
    if (root(c)) return 2
    if (link) {
      const words = args.filter(a => a !== 'dev')
      const card = c.host.ifaces[words[0]]
      if (verb !== 'set' || !card) return c.fail(card ? 'usage: ip link set eth0 up' : `Cannot find device "${words[0] ?? ''}"`)
      if (words[1] !== 'up' && words[1] !== 'down') return c.fail('usage: ip link set eth0 up|down')
      card.up = words[1] === 'up'
      return
    }
    const dev = args[args.indexOf('dev') + 1]
    const card = args.includes('dev') ? c.host.ifaces[dev] : undefined
    const address = cidr(args[0])
    if (verb === 'flush') { const to = c.host.ifaces[dev ?? args[0]] ?? c.host.ifaces[args[0]]; if (!to) return c.fail('usage: ip addr flush dev eth0'); delete to.ip; delete to.len; return }
    if (!address) return c.fail(`Error: any valid prefix is expected rather than "${args[0] ?? ''}". Write it like 192.168.1.10/24`)
    if (!card) return c.fail(`Cannot find device "${args.includes('dev') ? dev ?? '' : ''}". Add: dev eth0`)
    if (is('address') && 'add'.startsWith(verb) && verb.length > 1) {
      if (card.ip === address[0]) return c.fail('RTNETLINK answers: File exists', 2)
      if (card.ip) return c.fail(`${dev} already has ${card.ip}/${card.len}. This simulator keeps one address per card: delete the old one first.`, 2)
      card.ip = address[0]
      card.len = address[1]
      return
    }
    if ('delete'.startsWith(verb)) {
      if (card.ip !== address[0]) return c.fail('RTNETLINK answers: Cannot assign requested address', 2)
      delete card.ip
      delete card.len
      return
    }
    return c.fail('usage: ip addr add|del ADDRESS/PREFIX dev eth0')
  }
  if (is('route')) {
    const verb = args.shift() ?? 'show'
    if (verb === 'show' || verb === 'list') {
      for (const r of [...routesOf(c.s.world, c.s.place.host)].reverse()) c.out(r.via ? `${r.len ? `${r.net}/${r.len}` : 'default'} via ${r.via} dev ${r.dev}\n` : `${r.net}/${r.len} dev ${r.dev} scope link src ${c.host.ifaces[r.dev].ip}\n`)
      return
    }
    if (root(c)) return 2
    const to = args[0] === 'default' ? ['0.0.0.0', 0] as [string, number] : cidr(args[0]) ?? (isIp(args[0] ?? '') ? [args[0], 32] as [string, number] : null)
    const via = args[args.indexOf('via') + 1]
    if (!to) return c.fail(`Error: inet prefix is expected rather than "${args[0] ?? ''}".`)
    if (network(to[0], to[1]) !== to[0]) return c.fail('Error: Invalid prefix for given prefix length.')
    const at = c.host.routes.findIndex(r => r.net === to[0] && r.len === to[1] && (!args.includes('via') || r.via === via))
    if (verb.startsWith('del')) { if (at < 0) return c.fail('RTNETLINK answers: No such process', 2); c.host.routes.splice(at, 1); return }
    if (!['add', 'replace', 'change'].includes(verb)) return c.fail('usage: ip route add NETWORK/PREFIX via GATEWAY')
    if (!args.includes('via') || !isIp(via ?? '')) return c.fail('usage: ip route add NETWORK/PREFIX via GATEWAY')
    if (!routesOf(c.s.world, c.s.place.host).some(r => !r.via && inNet(via, r.net, r.len))) return c.fail('Error: Nexthop has invalid gateway. (Is the card up, and is the gateway in the same network?)', 2)
    const same = c.host.routes.findIndex(r => r.net === to[0] && r.len === to[1])
    if (same >= 0 && verb === 'add') return c.fail('RTNETLINK answers: File exists', 2)
    if (same >= 0) c.host.routes.splice(same, 1)
    c.host.routes.push({ net: to[0], len: to[1], via })
    return
  }
  if (is('neighbour') || is('neighbor')) return seen(c).forEach(n => c.out(`${n.ip} dev ${n.dev} lladdr ${n.mac} REACHABLE\n`))
  return c.fail('usage: ip addr | ip link | ip route | ip neigh', 1)
}

const ping = async (c: Cmd): Promise<number> => {
  const at = c.args.indexOf('-c')
  const count = at >= 0 ? Math.min(20, Math.max(1, Number(c.args[at + 1]) || 1)) : 20
  const name = c.args.find((a, i) => !a.startsWith('-') && !/^-[cWi]$/.test(c.args[i - 1] ?? ''))
  if (!name) return c.fail('usage: ping -c 4 ADDRESS', 2)
  const to = lookup(c.s.world, c.s.place.host, name)
  if (!to) return c.fail(`${name}: Name or service not known`, 2)
  const way = reach(c.s.world, c.s.place.host, to)
  if (way.why === 'no-route' && way.host === c.s.place.host) return c.fail('connect: Network is unreachable', 2)
  c.out(`PING ${name} (${to}) 56(84) bytes of data.\n`)
  const ms = (0.2 + 0.4 * way.hops.length).toFixed(1)
  let sent = 0
  const sum = () => {
    const text = `\n--- ${name} ping statistics ---\n${sent} packets transmitted, ${way.ok ? sent : 0} received, ${way.ok ? 0 : 100}% packet loss\n`
    way.ok ? c.out(text) : c.io.write(text, true)
    return way.ok ? 0 : 1
  }
  try {
    for (; sent < count;) {
      await c.io.wait(sent ? 450 : 120)
      sent++
      if (way.ok) c.out(`64 bytes from ${to}: icmp_seq=${sent} ttl=${65 - way.hops.length} time=${ms} ms\n`)
      else if (way.why === 'no-route') c.out(`From ${way.hops.at(-1)} icmp_seq=${sent} Destination Net Unreachable\n`)
      else if (way.host === c.s.place.host) c.out(`From ${way.from} icmp_seq=${sent} Destination Host Unreachable\n`)
    }
  } catch (error) {
    if (!(error instanceof Stopped)) throw error
    c.io.write('^C')
  }
  return sum()
}

const connect = (c: Cmd, to: string, port: number) => ({
  open: '', closed: 'Connection refused', blocked: 'Connection timed out', away: reach(c.s.world, c.s.place.host, to).why === 'no-route' ? 'No route to host' : 'Connection timed out',
})[portState(c.s.world, c.s.place.host, to, port)]
const target = (text = '', me = '') => { const [user, name] = text.includes('@') ? text.split('@') : [me, text]; return { user, name } }
const homeOf = (c: Cmd) => c.host.users[c.user].home
const put = (host: Cmd['host'], file: string, text: string, who: string, m: number) => {
  const dir = parentOf(file)
  host.files[dir] ??= { d: 1, m: 0o700, o: who, g: who }
  host.files[file] = { c: text, m, o: who, g: who }
}

const SSH: Record<string, (c: Cmd) => Promise<number | void>> = {
  ssh: async c => {
    const port = c.args.indexOf('-p')
    const { user, name } = target(c.args.find((a, i) => !a.startsWith('-') && !(port >= 0 && i === port + 1)), c.user)
    if (!name) return c.fail('usage: ssh USER@ADDRESS', 255)
    const to = lookup(c.s.world, c.s.place.host, name)
    if (!to) return c.fail(`Could not resolve hostname ${name}: Name or service not known`, 255)
    const problem = connect(c, to, 22)
    if (problem) { await c.io.wait(problem.includes('timed') ? 900 : 100); return c.fail(`connect to host ${name} port 22: ${problem}`, 255) }
    const id = reach(c.s.world, c.s.place.host, to).host
    const host = c.s.world.hosts[id]
    const account = host.users[user]
    const key = Object.entries(c.host.files).find(([p, f]) => p.startsWith(`${homeOf(c)}/.ssh/`) && p.endsWith('.pub') && f.c)?.[1].c?.trim()
    const known = !!key && (host.files[`${account?.home}/.ssh/authorized_keys`]?.c ?? '').split('\n').includes(key)
    if (!known) {
      const pass = await c.io.ask(`${user}@${name}'s password: `, true)
      if (!account?.pass || pass !== account.pass || account.locked) return c.fail(`${user}@${name}: Permission denied (publickey,password).`, 255)
    }
    if (account!.expires && new Date(account!.expires) < new Date()) return c.fail('Your account has expired; please contact your system administrator', 255)
    if (/nologin|false/.test(account!.shell)) { c.out('This account is currently not available.\n'); return 1 }
    c.s.world.log.push({ h: c.s.place.host, u: c.user, c: `#ssh ${known ? 'key' : 'password'} ${user}@${id}`, ok: true })
    const place = placeOn(c.s.world, id, user)
    if (!host.files[place.cwd]) place.cwd = '/'
    c.out(`Welcome to ${host.hostname}. Type exit to come back.\n`)
    c.s.places.push(place)
  },
  'ssh-keygen': async c => {
    const type = c.args[c.args.indexOf('-t') + 1]
    const kind = c.args.includes('-t') ? type : 'ed25519'
    if (!['rsa', 'ed25519', 'ecdsa'].includes(kind)) return c.fail(`unknown key type ${kind}`)
    const file = `${homeOf(c)}/.ssh/id_${kind}`
    const asked = c.args.includes('-N') || c.args.includes('-q')
    if (!asked) {
      await c.io.ask(`Enter file in which to save the key (${file}): `)
      await c.io.ask('Enter passphrase (empty for no passphrase): ', true)
    }
    if (c.host.files[file] && !(await c.io.ask(`${file} already exists.\nOverwrite (y/n)? `)).toLowerCase().startsWith('y')) return 1
    put(c.host, file, 'A private key would be here. This simulator does not make real keys.\n', c.user, 0o600)
    put(c.host, `${file}.pub`, `ssh-${kind} SIMULATED-KEY-${c.host.hostname}-${c.user} ${c.user}@${c.host.hostname}\n`, c.user, 0o644)
    c.out(`Your identification has been saved in ${file}\nYour public key has been saved in ${file}.pub\n`)
  },
  'ssh-copy-id': async c => {
    const { user, name } = target(c.args.find((a, i) => !a.startsWith('-') && c.args[i - 1] !== '-i'), c.user)
    const key = Object.entries(c.host.files).find(([p]) => p.startsWith(`${homeOf(c)}/.ssh/`) && p.endsWith('.pub'))?.[1].c
    if (!name) return c.fail('usage: ssh-copy-id USER@ADDRESS')
    if (!key) return c.fail('ERROR: No identities found. Make a key first with ssh-keygen')
    const to = lookup(c.s.world, c.s.place.host, name)
    if (!to) return c.fail(`ERROR: Could not resolve hostname ${name}`)
    const problem = connect(c, to, 22)
    if (problem) return c.fail(`ERROR: connect to host ${name} port 22: ${problem}`)
    const host = c.s.world.hosts[reach(c.s.world, c.s.place.host, to).host]
    const account = host.users[user]
    const pass = await c.io.ask(`${user}@${name}'s password: `, true)
    if (!account?.pass || pass !== account.pass || account.locked) return c.fail(`${user}@${name}: Permission denied (publickey,password).`)
    const file = `${account.home}/.ssh/authorized_keys`
    const now = host.files[file]?.c ?? ''
    if (!now.includes(key)) put(host, file, now + key, user, 0o600)
    c.out(`Number of key(s) added: 1\n\nNow try: ssh ${user}@${name}\n`)
  },
}

export const runNetwork = async (name: string, c: Cmd): Promise<number | void> => {
  if (name in SSH) return SSH[name](c)
  if (name === 'ip') return ip(c)
  if (name === 'ping') return ping(c)
  if (name === 'ifconfig') {
    for (const [dev, i] of cards(c)) {
      if (!i.up && !c.args.includes('-a') && c.args[0] !== dev) continue
      if (c.args[0] && !c.args[0].startsWith('-') && c.args[0] !== dev) continue
      c.out(`${dev}: flags=<${i.up ? 'UP,' : ''}BROADCAST${linked(c.s.world, c.s.place.host, dev) ? ',RUNNING' : ''}>\n${i.ip ? `        inet ${i.ip}  netmask ${maskOf(i.len!)}  broadcast ${broadcast(i.ip, i.len!)}\n` : ''}        ether ${i.mac}\n\n`)
    }
    return
  }
  if (name === 'route') {
    c.out(`${'Destination'.padEnd(17)}${'Gateway'.padEnd(17)}${'Genmask'.padEnd(17)}Iface\n`)
    for (const r of [...routesOf(c.s.world, c.s.place.host)].reverse()) c.out(`${r.net.padEnd(17)}${(r.via ?? '0.0.0.0').padEnd(17)}${(r.len ? maskOf(r.len) : '0.0.0.0').padEnd(17)}${r.dev}\n`)
    return
  }
  if (name === 'arp') return seen(c).forEach(n => c.out(`? (${n.ip}) at ${n.mac} [ether] on ${n.dev}\n`))
  if (name === 'traceroute') {
    const goal = c.args.find(a => !a.startsWith('-'))
    if (!goal) return c.fail('usage: traceroute ADDRESS', 2)
    const to = lookup(c.s.world, c.s.place.host, goal)
    if (!to) return c.fail(`${goal}: Name or service not known`, 2)
    const way = path(c.s.world, c.s.place.host, to)
    if (way.why === 'no-route' && way.host === c.s.place.host) return c.fail('connect: Network is unreachable', 2)
    const ok = reach(c.s.world, c.s.place.host, to).ok
    c.out(`traceroute to ${goal} (${to}), 30 hops max\n`)
    for (const [i, hop] of way.hops.entries()) {
      await c.io.wait(250)
      const answers = way.ok && i === way.hops.length - 1 ? ok : reach(c.s.world, c.s.place.host, hop).ok
      c.out(`${String(i + 1).padStart(2)}  ${answers ? `${hop}  ${(0.2 + 0.4 * (i + 1)).toFixed(1)} ms` : '* * *'}\n`)
    }
    if (!ok) { await c.io.wait(300); c.io.write(`${String(way.hops.length + 1).padStart(2)}  * * *\nThe trace stops here: no answer from ${to}.\n`, true); return 1 }
    return
  }
  if (name === 'nslookup' || name === 'dig' || name === 'host') {
    const goal = c.args.find(a => !/^[-+@]/.test(a))
    if (!goal) return c.fail(`usage: ${name} NAME`)
    const answer = askDns(c.s.world, c.s.place.host, goal)
    if (answer.why === 'away') { await c.io.wait(600); return c.fail(answer.server ? `connection timed out; no servers could be reached (${answer.server})` : 'no name server is set in /etc/resolv.conf', 9) }
    if (answer.why) return c.fail(`** server can't find ${goal}: NXDOMAIN`)
    c.out(name === 'dig' ? c.args.includes('+short') ? `${answer.ip}\n` : `;; ANSWER SECTION:\n${goal}.  IN  A  ${answer.ip}\n\n;; SERVER: ${answer.server}#53\n` : name === 'host' ? `${goal} has address ${answer.ip}\n` : `Server:\t\t${answer.server}\nAddress:\t${answer.server}#53\n\nName:\t${goal}\nAddress: ${answer.ip}\n`)
    return
  }
  if (name === 'ss' || name === 'netstat') {
    c.out(`${'State'.padEnd(9)}${'Local Address:Port'.padEnd(22)}Service\n`)
    for (const [service, row] of Object.entries(c.host.services).sort((a, b) => a[1].port - b[1].port)) if (row.active) c.out(`${'LISTEN'.padEnd(9)}${`0.0.0.0:${row.port}`.padEnd(22)}${service}\n`)
    return
  }
  if (name === 'curl') {
    const url = c.args.find(a => !a.startsWith('-'))
    const m = url?.match(/^(?:http:\/\/)?([^/:]+)(?::(\d+))?(\/\S*)?$/)
    if (!m) return c.fail(url?.startsWith('https') ? '(35) this simulator has only http://' : 'usage: curl http://ADDRESS', 2)
    const port = Number(m[2] ?? 80)
    // The address of a Kubernetes service works on the machine of the cluster.
    const inner = Object.values(c.host.kube?.objects ?? {}).find(o => o.kind === 'Service' && serviceIp(o) === m[1])
    if (inner) {
      const answer = serviceAnswer(c.host, inner, port, m[3])
      if (!answer.up) return c.fail(`(7) Failed to connect to ${m[1]} port ${port}: Connection refused`, 7)
      return answer.page === undefined ? c.fail('(52) Empty reply from server', 52) : c.out(answer.page ?? '<h1>404 Not Found</h1>\n')
    }
    const to = lookup(c.s.world, c.s.place.host, m[1])
    if (!to) return c.fail(`(6) Could not resolve host: ${m[1]}`, 6)
    const problem = connect(c, to, port)
    if (problem) { await c.io.wait(problem.includes('timed') ? 900 : 100); return c.fail(`(${problem.includes('refused') ? 7 : 28}) Failed to connect to ${m[1]} port ${port}: ${problem}`, 7) }
    const host = c.s.world.hosts[reach(c.s.world, c.s.place.host, to).host]
    if (port === 22) return c.fail('(1) Received HTTP/0.9 when not allowed', 1)
    const behind = Object.values(host.services).some(s => s.active && s.port === port) ? null : behindPort(host, port, m[3])
    if (behind?.page === undefined && behind) return c.fail('(52) Empty reply from server', 52)
    const page = behind ? behind.page === null ? undefined : { c: behind.page } : host.files[`/var/www/html${!m[3] || m[3] === '/' ? '/index.html' : m[3]}`]
    const head = `HTTP/1.1 ${page ? '200 OK' : '404 Not Found'}\n`
    c.out(c.args.includes('-I') ? head : page ? page.c ?? '' : '<h1>404 Not Found</h1>\n')
    return
  }
  if (name === 'ufw') {
    if (c.user !== 'root') return c.fail('ERROR: You need to be root to run this script')
    const { ufw, services } = c.host
    const [verb, ...rest] = c.args.filter(a => a !== '--force')
    const port = (text = '') => ({ ssh: 22, openssh: 22, http: 80, https: 443, __proto__: null } as unknown as Record<string, number>)[text.toLowerCase()] ?? services[text]?.port ?? (/^\d+(\/tcp)?$/.test(text) && parseInt(text) < 65536 ? parseInt(text) : 0)
    if (verb === 'enable' || verb === 'disable') { ufw.on = verb === 'enable'; c.out(ufw.on ? 'Firewall is active and enabled on system startup\n' : 'Firewall stopped and disabled on system startup\n'); return }
    if (verb === 'status') {
      c.out(`Status: ${ufw.on ? 'active' : 'inactive'}\n`)
      if (ufw.on) c.out(`\n${'To'.padEnd(12)}Action\n${[...ufw.allow.map(p => `${`${p}/tcp`.padEnd(12)}ALLOW`), ...ufw.deny.map(p => `${`${p}/tcp`.padEnd(12)}DENY`)].join('\n')}\n`)
      return
    }
    if (verb === 'default') return c.out('The simulator always denies what comes in unless it is allowed.\n')
    const remove = verb === 'delete'
    const kind = remove ? rest[0] : verb
    const no = port(rest[remove ? 1 : 0])
    if (kind !== 'allow' && kind !== 'deny') return c.fail('ERROR: usage: ufw allow PORT | deny PORT | delete allow PORT | enable | disable | status')
    if (!no) return c.fail(`ERROR: Could not find a profile matching '${rest[remove ? 1 : 0] ?? ''}'`)
    ufw.allow = ufw.allow.filter(p => p !== no)
    ufw.deny = ufw.deny.filter(p => p !== no)
    if (!remove) ufw[kind].push(no)
    c.out(remove ? 'Rule deleted\n' : 'Rule added\n')
  }
}
