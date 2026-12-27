import { askDns, lookup, maskOf, lenOf, isIp, linked, reach, path } from './net'
import type { Io, Session } from './session'

const words = (line: string) => [...line.matchAll(/"([^"]*)"|(\S+)/g)].map(m => m[1] ?? m[2])
export const WINDOWS = ['help', 'cls', 'hostname', 'ipconfig', 'ping', 'tracert', 'nslookup', 'netsh', 'exit']

export const runWindows = async (s: Session, line: string, io: Io): Promise<boolean> => {
  const { world, host, place } = s
  const out = (text: string) => io.write(`${text}\n`)
  const fail = (text: string) => { io.write(`${text}\n`, true); return false }
  const [first, ...args] = words(line)
  const command = first.toLowerCase().replace(/\.exe$/, '')
  const target = args.filter((a, i) => !/^[-/]/.test(a) && !/^[-/][nwh]$/i.test(args[i - 1] ?? ''))[0]
  const gate = host.routes.find(r => r.len === 0)?.via ?? ''

  if (command === 'cls') { io.clear(); return true }
  if (command === 'exit') return true
  if (command === 'hostname') { out(host.hostname); return true }
  if (command === 'help') {
    out('ipconfig              address, mask and gateway\nipconfig /all         also MAC address and DNS server\nping ADDRESS          is the other machine answering?\ntracert ADDRESS       the routers on the way\nnslookup NAME         ask the DNS server for an address\nnetsh interface ip set address "Ethernet" static IP MASK GATEWAY\nnetsh interface ip set dns "Ethernet" static IP\nhostname   cls')
    return true
  }
  if (command === 'ipconfig') {
    const all = args[0]?.toLowerCase() === '/all'
    if (args.length && !all) return fail(`Error: unrecognized or incomplete command line: ${args.join(' ')}`)
    out('\nWindows IP Configuration\n')
    if (all) out(`   Host Name . . . . . . . . . . . . : ${host.hostname}\n`)
    for (const [name, card] of Object.entries(host.ifaces)) {
      out(`Ethernet adapter ${name}:\n`)
      if (all) out(`   Physical Address. . . . . . . . . : ${card.mac.toUpperCase().replace(/:/g, '-')}`)
      if (!linked(world, place.host, name)) { out('   Media State . . . . . . . . . . . : Media disconnected'); continue }
      out(`   IPv4 Address. . . . . . . . . . . : ${card.ip ?? ''}\n   Subnet Mask . . . . . . . . . . . : ${card.ip ? maskOf(card.len!) : ''}\n   Default Gateway . . . . . . . . . : ${gate}`)
      if (all) out(`   DNS Servers . . . . . . . . . . . : ${host.dns ?? ''}`)
    }
    return true
  }
  if (command === 'ping' || command === 'tracert') {
    if (!target) return fail(`Usage: ${command} target_name`)
    const ip = lookup(world, place.host, target)
    if (!ip) return fail(command === 'ping' ? `Ping request could not find host ${target}. Please check the name and try again.` : `Unable to resolve target system name ${target}.`)
    if (command === 'tracert') {
      out(`\nTracing route to ${target} [${ip}] over a maximum of 30 hops\n`)
      const way = path(world, place.host, ip)
      const ok = reach(world, place.host, ip).ok
      for (const [i, hop] of way.hops.entries()) {
        await io.wait(250)
        const answers = i === way.hops.length - 1 && way.ok ? ok : reach(world, place.host, hop).ok
        out(`${String(i + 1).padStart(3)}  ${answers ? '  <1 ms    <1 ms    <1 ms  ' + hop : '   *        *        *     Request timed out.'}`)
      }
      if (!ok) { await io.wait(300); return fail(`${String(way.hops.length + 1).padStart(3)}     *        *        *     Request timed out.\n\nThe trace stops here.`) }
      out('\nTrace complete.')
      return true
    }
    out(`\nPinging ${target}${target === ip ? '' : ` [${ip}]`} with 32 bytes of data:`)
    const way = reach(world, place.host, ip)
    const count = Math.min(10, Number(args[args.findIndex(a => /^[-/]n$/i.test(a)) + 1 || -1]) || 4)
    for (let i = 0; i < count; i++) {
      await io.wait(400)
      out(way.ok ? `Reply from ${ip}: bytes=32 time<1ms TTL=${128 - way.hops.length + 1}` : way.why === 'no-route' ? 'PING: transmit failed. General failure.' : 'Request timed out.')
    }
    const got = way.ok ? count : 0
    const sum = `\nPing statistics for ${ip}:\n    Packets: Sent = ${count}, Received = ${got}, Lost = ${count - got} (${way.ok ? 0 : 100}% loss)`
    if (!way.ok) return fail(sum)
    out(sum)
    return true
  }
  if (command === 'nslookup') {
    if (!target) return fail('Usage: nslookup NAME')
    const answer = askDns(world, place.host, target)
    if (answer.why === 'away') return fail(`DNS request timed out.\n*** Can't find a DNS server at ${answer.server || '(none set)'}`)
    out(`Server:   UnKnown\nAddress:  ${answer.server}\n`)
    if (!answer.ip) return fail(`*** UnKnown can't find ${target}: Non-existent domain`)
    out(`Name:     ${target}\nAddress:  ${answer.ip}`)
    return true
  }
  if (command === 'netsh') {
    const m = args.join(' ').match(/^int\w* ip(?:v4)? (?:set|add) (address|dns|dnsservers) (?:name=)?(.+?) (?:source=)?static (\S+)(?: (\S+))?(?: (\S+))?$/i)
    const card = m && Object.entries(host.ifaces).find(([name]) => name.toLowerCase() === m[2].toLowerCase())?.[1]
    if (!m) return fail('The syntax supplied for this command is not valid. Check help for the correct syntax.')
    if (!card) return fail('The filename, directory name, or volume label syntax is incorrect.')
    if (!isIp(m[3])) return fail(`Invalid address parameter (${m[3]}).`)
    if (m[1].toLowerCase() !== 'address') { host.dns = m[3]; return true }
    const len = lenOf(m[4] ?? '255.255.255.0')
    if (len < 1 || (m[5] && !isIp(m[5]))) return fail('Invalid mask or gateway parameter.')
    Object.assign(card, { ip: m[3], len })
    host.routes = m[5] ? [{ net: '0.0.0.0', len: 0, via: m[5] }] : []
    return true
  }
  return fail(`'${first}' is not recognized as an internal or external command,\noperable program or batch file.`)
}
