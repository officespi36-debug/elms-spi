import { runNetwork, NETWORK } from './linuxNet'
import { placeOn, Stopped, type Io, type Session } from './session'
import { allowed, baseOf, canEnter, childrenOf, inGroup, madeFile, parentOf, resolvePath, type FileNode, type Host } from './world'

export const linuxPrompt = (s: Session) => {
  const { user, cwd } = s.place
  const home = s.host.users[user]?.home ?? '/'
  return `\x1b[32m${user}@${s.host.hostname}\x1b[0m:\x1b[34m${cwd === home ? '~' : cwd.startsWith(`${home}/`) ? `~${cwd.slice(home.length)}` : cwd}\x1b[0m${user === 'root' ? '#' : '$'} `
}

// ---- What one command gets
export interface Cmd {
  s: Session
  host: Host
  io: Io
  user: string
  args: string[]
  input: string | null
  out(text: string): void
  /** Writes "name: text" as an error and returns 1. */
  fail(text: string, code?: number): number
  /** For the bigger tools: a full path, a new folder (with those above it), and a file. They check the rights. */
  path(name: string): string
  make(path: string, above?: boolean): void
  write(path: string, text: string): void
}
type Run = (c: Cmd) => number | void | Promise<number | void>
class ShellError extends Error {}
/** "exit 1" inside a script. */
class Leave extends Error { constructor(public code: number) { super() } }

const abs = (c: Cmd, path: string) => resolvePath(c.s.place.cwd, c.host.users[c.user]?.home ?? '/', path)
const flagsOf = (args: string[], withValue = '') => {
  const flags: Record<string, string | true> = {}
  const rest: string[] = []
  for (let i = 0; i < args.length; i++) {
    const a = args[i]
    if (a === '--') { rest.push(...args.slice(i + 1)); break }
    if (a.startsWith('--')) { const [k, v] = a.slice(2).split(/=(.*)/s); flags[k] = v ?? true } else if (/^-[a-zA-Z]/.test(a)) {
      for (let j = 1; j < a.length; j++) {
        if (withValue.includes(a[j])) { flags[a[j]] = a.slice(j + 1) || (args[++i] ?? ''); break }
        flags[a[j]] = true
      }
    } else rest.push(a)
  }
  return { flags, rest }
}
const HERE = '/dev/heredoc'
const makeDir = (c: Cmd, path: string, above = true) => {
  const need: string[] = []
  for (let p = path; !c.host.files[p]; p = parentOf(p)) need.unshift(p)
  if (need.length > 1 && !above) throw new ShellError(`${path}: No such file or directory`)
  for (const p of need) { mayChange(c, p, `cannot create directory '${p}'`); c.host.files[p] = newNode(c, p, { d: 1 }) }
}
const read = (c: Cmd, name: string): string => {
  if (name === HERE) return c.s.here
  const path = abs(c, name)
  const node = c.host.files[path]
  if (!canEnter(c.host, c.user, path)) throw new ShellError(`${name}: Permission denied`)
  const made = madeFile(c.host, path)
  if (made !== null) return made
  if (!node) throw new ShellError(`${name}: No such file or directory`)
  if (node.d) throw new ShellError(`${name}: Is a directory`)
  if (!allowed(c.host, c.user, path, 4)) throw new ShellError(`${name}: Permission denied`)
  return node.c ?? ''
}
const mayChange = (c: Cmd, path: string, name: string) => {
  const dir = parentOf(path)
  if (!canEnter(c.host, c.user, path)) throw new ShellError(`${name}: Permission denied`)
  if (!c.host.files[dir]?.d) throw new ShellError(`${name}: No such file or directory`)
  if (!allowed(c.host, c.user, dir, 2)) throw new ShellError(`${name}: Permission denied`)
  // In a folder such as /tmp only the owner may take a file away.
  const node = c.host.files[path]
  if (node && c.host.files[dir].m & 0o1000 && c.user !== 'root' && node.o !== c.user && c.host.files[dir].o !== c.user) throw new ShellError(`${name}: Operation not permitted`)
}
const newNode = (c: Cmd, path: string, more: Partial<FileNode> = {}): FileNode => {
  const dir = c.host.files[parentOf(path)]
  return { m: more.d ? 0o755 | (dir.m & 0o2000) : 0o644, o: c.user, g: dir.m & 0o2000 ? dir.g : c.user, ...more }
}
export const writeFile = (c: Cmd, name: string, text: string, append = false) => {
  const path = abs(c, name)
  if (path === '/dev/null') return
  const node = c.host.files[path]
  if (madeFile(c.host, path) !== null) throw new ShellError(`${name}: ${c.user === 'root' ? 'use the account or hostname commands to change this file' : 'Permission denied'}`)
  if (node?.d) throw new ShellError(`${name}: Is a directory`)
  if (node) {
    if (!canEnter(c.host, c.user, path) || !allowed(c.host, c.user, path, 2)) throw new ShellError(`${name}: Permission denied`)
    node.c = append ? (node.c ?? '') + text : text
  } else {
    mayChange(c, path, name)
    c.host.files[path] = newNode(c, path, { c: text })
  }
  if ((c.host.files[path].c ?? '').length > 60000) { c.host.files[path].c = c.host.files[path].c!.slice(0, 60000); throw new ShellError(`${name}: No space left on device`) }
}
export const modeText = (node: FileNode) => {
  const bits = [6, 3, 0].map(s => ((node.m >> s) & 7)).map(b => `${b & 4 ? 'r' : '-'}${b & 2 ? 'w' : '-'}${b & 1 ? 'x' : '-'}`).join('').split('')
  if (node.m & 0o4000) bits[2] = bits[2] === 'x' ? 's' : 'S'
  if (node.m & 0o2000) bits[5] = bits[5] === 'x' ? 's' : 'S'
  if (node.m & 0o1000) bits[8] = bits[8] === 'x' ? 't' : 'T'
  return (node.d ? 'd' : '-') + bits.join('')
}
const subtree = (c: Cmd, path: string) => Object.keys(c.host.files).filter(p => p === path || p.startsWith(path === '/' ? '/' : `${path}/`)).sort()
/** Text from the files named, or from the pipe. */
const textOf = (c: Cmd, names: string[]) => (names.length ? names.map(n => read(c, n)).join('') : c.input ?? '')
const linesOf = (text: string) => (text === '' ? [] : text.replace(/\n$/, '').split('\n'))
const needRoot = (c: Cmd) => { if (c.user !== 'root') throw new ShellError('Permission denied. Only root can do this.') }
const each = (c: Cmd, names: string[], work: (name: string, path: string) => void) => {
  let code = 0
  for (const name of names) try { work(name, abs(c, name)) } catch (error) { if (!(error instanceof ShellError)) throw error; code = c.fail(error.message) }
  return code
}
const nextId = (c: Cmd) => Math.max(999, ...Object.values(c.host.users).map(u => u.uid), ...Object.values(c.host.groups).map(g => g.gid)) + 1
const day = (text: string) => { const d = new Date(`${text}T00:00:00Z`); return /^\d{4}-\d\d-\d\d$/.test(text) && !Number.isNaN(+d) && d.toISOString().startsWith(text) }
const listOf = (value: string | true | undefined) => (typeof value === 'string' ? value.split(',').filter(Boolean) : [])
const PACKAGES: Record<string, { port: number; files: Record<string, string> } | null> = {
  nginx: { port: 80, files: { '/var/www/html/index.html': '<h1>Welcome to nginx!</h1>\n', '/etc/nginx/nginx.conf': 'server {\n  listen 80;\n  root /var/www/html;\n}\n' } },
  tree: null, curl: null,
}

const chmodBits = (now: number, spec: string, dir: boolean): number | null => {
  if (/^[0-7]{3,4}$/.test(spec)) return parseInt(spec, 8)
  let mode = now
  for (const part of spec.split(',')) {
    const m = part.match(/^([ugoa]*)([+\-=])([rwxXst]*)$/)
    if (!m) return null
    const who = !m[1] || m[1].includes('a') ? 'ugo' : m[1]
    for (const w of who) {
      const shift = { u: 6, g: 3, o: 0 }[w as 'u']!
      let bits = 0
      for (const p of m[3]) bits |= p === 'r' ? 4 : p === 'w' ? 2 : p === 'x' || (p === 'X' && (dir || now & 0o111)) ? 1 : 0
      const special = m[3].includes('s') ? (w === 'u' ? 0o4000 : w === 'g' ? 0o2000 : 0) : 0
      if (m[2] === '=') mode &= ~(7 << shift)
      mode = m[2] === '-' ? mode & ~(bits << shift) & ~special : mode | (bits << shift) | special
    }
    if (m[3].includes('t')) mode = m[2] === '-' ? mode & ~0o1000 : mode | 0o1000
  }
  return mode
}

/** The bigger tools are fetched when they are used for the first time. */
const tool = async <T>(load: () => Promise<T>): Promise<T> => {
  try { return await load() } catch { throw new ShellError('this tool could not be loaded. Check the internet connection and try again.') }
}
const truth = (c: Cmd, args: string[]): boolean | null => {
  if (args[0] === '!') { const it = truth(c, args.slice(1)); return it === null ? null : !it }
  const [a, op, b] = args
  if (args.length === 1) return a !== ''
  if (args.length === 2) {
    const node = c.host.files[abs(c, op)]
    const rows: Record<string, boolean> = { '-e': !!node, '-f': !!node && !node.d, '-d': !!node?.d, '-s': !!node && (!!node.d || !!node.c), '-x': !!node && allowed(c.host, c.user, abs(c, op), 1), '-r': !!node && allowed(c.host, c.user, abs(c, op), 4), '-w': !!node && allowed(c.host, c.user, abs(c, op), 2), '-z': op === '', '-n': op !== '' }
    return Object.hasOwn(rows, a) ? rows[a] : null
  }
  if (args.length !== 3) return args.length ? null : false
  const [x, y] = [Number(a), Number(b)]
  const rows: Record<string, boolean> = { '=': a === b, '==': a === b, '!=': a !== b, '-eq': x === y, '-ne': x !== y, '-gt': x > y, '-ge': x >= y, '-lt': x < y, '-le': x <= y }
  return Object.hasOwn(rows, op) ? rows[op] : null
}

const HELP: [string, string][] = [
  ['Files', 'pwd ls cd mkdir rmdir touch cp mv rm cat tree find stat'],
  ['Text', 'echo head tail wc grep sort uniq cut tr sed tee nano'],
  ['Permissions', 'chmod chown chgrp sudo su'],
  ['Users', 'whoami id groups useradd usermod userdel passwd groupadd groupdel chage'],
  ['System', 'hostname hostnamectl uname date history env export apt systemctl crontab bash clear exit'],
  ['Network', 'ip ifconfig route arp ping traceroute nslookup dig ss netstat curl ssh ssh-keygen ssh-copy-id ufw'],
  ['Developer', 'git gh docker kubectl terraform (each has its own help, such as: git help)'],
]
const USAGE: Record<string, string> = {
  ls: 'ls [-l -a -d -R] [PATH]', cd: 'cd FOLDER', mkdir: 'mkdir [-p] FOLDER', cp: 'cp [-r] FROM TO', mv: 'mv FROM TO', rm: 'rm [-r -f] PATH',
  grep: 'grep [-i -v -n -c -r] "TEXT" FILE', chmod: 'chmod 750 FILE   or   chmod u+x FILE', chown: 'chown [-R] USER:GROUP PATH',
  useradd: 'useradd [-m] [-s SHELL] [-e YYYY-MM-DD] [-G GROUP] NAME', usermod: 'usermod [-aG GROUP] [-s SHELL] [-e YYYY-MM-DD] [-L | -U] NAME', chage: 'chage -l NAME   or   chage -E YYYY-MM-DD NAME',
  find: 'find PATH [-name "*.txt"] [-type f|d]', crontab: 'crontab -l | -e | -r | FILE', systemctl: 'systemctl start|stop|restart|enable|disable|status SERVICE',
  ip: 'ip addr | ip addr add 10.0.0.5/24 dev eth0 | ip link set eth0 up | ip route | ip route add default via 10.0.0.1', ping: 'ping -c 4 ADDRESS', ssh: 'ssh USER@ADDRESS', ufw: 'ufw allow PORT | ufw enable | ufw status',
  git: 'git help', docker: 'docker help', kubectl: 'kubectl help', terraform: 'terraform help', gh: 'gh run list | gh run view NUMBER --log', test: 'test -f FILE   or   [ -f FILE ]',
  cut: "cut -d ',' -f 1 FILE", sort: 'sort [-r -n -u] FILE', head: 'head -n 5 FILE', tail: 'tail -n 5 FILE', nano: 'nano FILE', tr: 'tr FROM TO', sed: "sed [-i] 's/OLD/NEW/g' FILE",
}

const COMMANDS: Record<string, Run> = {
  help: c => { HELP.forEach(([name, list]) => c.out(`${name.padEnd(12)} ${list}\n`)); c.out('\nman COMMAND shows how a command is written.\n') },
  man: c => {
    if (!c.args[0]) return c.fail('What manual page do you want?')
    if (!Object.hasOwn(COMMANDS, c.args[0]) && !NETWORK.includes(c.args[0])) return c.fail(`No manual entry for ${c.args[0]}`, 16)
    c.out(`${USAGE[c.args[0]] ?? c.args[0]}\n`)
  },
  test: c => { const code = truth(c, c.args); return code === null ? c.fail('usage: test -f FILE   or   test "$A" = "$B"', 2) : code ? 0 : 1 },
  '[': c => { if (c.args.at(-1) !== ']') return c.fail("missing ']'", 2); const code = truth(c, c.args.slice(0, -1)); return code === null ? c.fail('usage: [ -f FILE ]', 2) : code ? 0 : 1 },
  set: c => { if (/e/.test(c.args[0] ?? '')) c.args[0][0] === '-' ? c.s.place.vars['-e'] = '1' : delete c.s.place.vars['-e'] },
  sleep: c => c.io.wait(Math.min(3000, (parseFloat(c.args[0]) || 0) * 1000)),
  git: async c => (await tool(() => import('./git'))).git(c, async (world, url, branch) => (await tool(() => import('./ci'))).pipeline(world, url, branch)),
  gh: async c => {
    const { repoRoot, repoAt } = await tool(() => import('./git'))
    const root = repoRoot(c.host, c.s.place.cwd)
    return (await tool(() => import('./ci'))).gh(c, root === null ? null : c.s.world.remotes?.[repoAt(c.host, root).remotes.origin] ?? null)
  },
  docker: async c => (await tool(() => import('./docker'))).docker(c),
  'docker-compose': async c => (await tool(() => import('./docker'))).docker({ ...c, args: ['compose', ...c.args] }),
  kubectl: async c => (await tool(() => import('./kubectl'))).kubectl(c),
  k: async c => (await tool(() => import('./kubectl'))).kubectl(c),
  terraform: async c => (await tool(() => import('./terraform'))).terraform(c),
  true: () => 0,
  false: () => 1,
  pwd: c => c.out(`${c.s.place.cwd}\n`),
  whoami: c => c.out(`${c.user}\n`),
  clear: c => c.io.clear(),
  history: c => c.s.history.forEach((row, i) => c.out(`${String(i + 1).padStart(5)}  ${row}\n`)),
  date: c => {
    const now = new Date()
    const two = (n: number) => String(n).padStart(2, '0')
    const map: Record<string, string> = { F: `${now.getFullYear()}-${two(now.getMonth() + 1)}-${two(now.getDate())}`, T: `${two(now.getHours())}:${two(now.getMinutes())}:${two(now.getSeconds())}`, Y: String(now.getFullYear()), m: two(now.getMonth() + 1), d: two(now.getDate()), H: two(now.getHours()), M: two(now.getMinutes()), S: two(now.getSeconds()) }
    c.out(`${c.args[0]?.startsWith('+') ? c.args[0].slice(1).replace(/%([A-Za-z])/g, (all, k) => map[k] ?? all) : now.toString().replace(/ \(.*/, '')}\n`)
  },
  uname: c => c.out(c.args[0] === '-a' ? `Linux ${c.host.hostname} (SPILMS simulator)\n` : 'Linux\n'),
  env: c => Object.entries({ USER: c.user, HOME: c.host.users[c.user].home, PWD: c.s.place.cwd, ...c.s.place.vars }).forEach(([k, v]) => c.out(`${k}=${v}\n`)),
  export: c => c.args.forEach(a => { const [k, v] = a.split(/=(.*)/s); if (v !== undefined) c.s.place.vars[k] = v }),
  hostname: c => {
    if (c.args[0] === '-I') return c.out(`${Object.values(c.host.ifaces).flatMap(i => i.ip ?? []).join(' ')}\n`)
    if (!c.args[0]) return c.out(`${c.host.hostname}\n`)
    needRoot(c)
    c.host.hostname = c.args[0]
  },
  hostnamectl: c => {
    if (c.args[0] !== 'set-hostname' && c.args[0] !== 'hostname') return c.out(` Static hostname: ${c.host.hostname}\n`)
    needRoot(c)
    if (!/^[a-z0-9][a-z0-9-]*$/i.test(c.args[1] ?? '')) return c.fail('Invalid hostname')
    c.host.hostname = c.args[1]
  },
  echo: c => {
    const plain = c.args[0] === '-n'
    const coded = c.args[0] === '-e'
    const text = c.args.slice(plain || coded ? 1 : 0).join(' ')
    c.out((coded ? text.replace(/\\n/g, '\n').replace(/\\t/g, '\t') : text) + (plain ? '' : '\n'))
  },
  cd: c => {
    const path = abs(c, c.args[0] ?? '~')
    const node = c.host.files[path]
    if (!node) return c.fail(`${c.args[0]}: No such file or directory`)
    if (!node.d) return c.fail(`${c.args[0]}: Not a directory`)
    if (!canEnter(c.host, c.user, path) || !allowed(c.host, c.user, path, 1)) return c.fail(`${c.args[0]}: Permission denied`)
    c.s.place.cwd = path
  },
  ls: c => {
    const { flags, rest } = flagsOf(c.args)
    const row = (path: string, name = baseOf(path)) => {
      const node = c.host.files[path]
      const shown = node.d ? `\x1b[34m${name}\x1b[0m` : node.m & 0o111 ? `\x1b[32m${name}\x1b[0m` : name
      if (!flags.l) return shown
      const size = node.d ? 4096 : new TextEncoder().encode(madeFile(c.host, path) ?? node.c ?? '').length
      return `${modeText(node)} ${node.o.padEnd(8)} ${node.g.padEnd(8)} ${String(size).padStart(6)} ${shown}`
    }
    const print = (rows: string[]) => rows.length && c.out(`${rows.join(flags.l || flags['1'] || c.s.piped ? '\n' : '  ')}\n`)
    const show = (name: string, path: string) => {
      const node = c.host.files[path]
      if (!canEnter(c.host, c.user, path)) throw new ShellError(`cannot access '${name}': Permission denied`)
      if (!node) throw new ShellError(`cannot access '${name}': No such file or directory`)
      if (!node.d || flags.d) return print([row(path, name)])
      if (!allowed(c.host, c.user, path, 4)) throw new ShellError(`cannot open directory '${name}': Permission denied`)
      if (rest.length > 1 || flags.R) c.out(`${name}:\n`)
      const kids = childrenOf(c.host, path).filter(p => flags.a || !baseOf(p).startsWith('.'))
      print([...(flags.a ? [row(path, '.'), row(parentOf(path), '..')] : []), ...kids.map(p => row(p))])
      if (flags.R) kids.filter(p => c.host.files[p].d).forEach(p => show(`${name}/${baseOf(p)}`, p))
    }
    return each(c, rest.length ? rest : ['.'], show)
  },
  tree: c => {
    const walk = (path: string, lead: string) => childrenOf(c.host, path).filter(p => !baseOf(p).startsWith('.')).forEach((p, i, all) => {
      const last = i === all.length - 1
      c.out(`${lead}${last ? '└── ' : '├── '}${baseOf(p)}\n`)
      if (c.host.files[p].d && allowed(c.host, c.user, p, 4)) walk(p, `${lead}${last ? '    ' : '│   '}`)
    })
    const path = abs(c, c.args[0] ?? '.')
    if (!c.host.files[path]?.d || !canEnter(c.host, c.user, path) || !allowed(c.host, c.user, path, 4)) return c.fail(`${c.args[0]}: error opening dir`)
    c.out(`${c.args[0] ?? '.'}\n`)
    walk(path, '')
  },
  mkdir: c => {
    const { flags, rest } = flagsOf(c.args, 'm')
    if (!rest.length) return c.fail('missing operand')
    return each(c, rest, (name, path) => {
      const make = (p: string) => { mayChange(c, p, `cannot create directory '${name}'`); c.host.files[p] = newNode(c, p, { d: 1 }) }
      if (c.host.files[path]) { if (flags.p && c.host.files[path].d) return; throw new ShellError(`cannot create directory '${name}': File exists`) }
      if (flags.p) {
        const need: string[] = []
        for (let p = path; !c.host.files[p]; p = parentOf(p)) need.unshift(p)
        need.forEach(make)
      } else make(path)
      const made = c.host.files[path] as FileNode
      if (typeof flags.m === 'string') made.m = chmodBits(0o755, flags.m, true) ?? 0o755
    })
  },
  rmdir: c => each(c, c.args, (name, path) => {
    if (!c.host.files[path]?.d) throw new ShellError(`failed to remove '${name}': No such directory`)
    if (childrenOf(c.host, path).length) throw new ShellError(`failed to remove '${name}': Directory not empty`)
    mayChange(c, path, name)
    delete c.host.files[path]
  }),
  touch: c => (c.args.length ? each(c, c.args, (name, path) => { if (!c.host.files[path]) { mayChange(c, path, `cannot touch '${name}'`); c.host.files[path] = newNode(c, path, { c: '' }) } }) : c.fail('missing file operand')),
  rm: c => {
    const { flags, rest } = flagsOf(c.args)
    if (!rest.length && !flags.f) return c.fail('missing operand')
    return each(c, rest, (name, path) => {
      const node = c.host.files[path]
      if (!node) { if (flags.f) return; throw new ShellError(`cannot remove '${name}': No such file or directory`) }
      if (node.d && !flags.r && !flags.R) throw new ShellError(`cannot remove '${name}': Is a directory`)
      if (path === '/' || ['/etc', '/home', '/usr', '/var', '/bin'].includes(path)) throw new ShellError(`refusing to remove '${name}'`)
      mayChange(c, path, `cannot remove '${name}'`)
      subtree(c, path).forEach(p => delete c.host.files[p])
    })
  },
  cp: c => copy(c, false),
  mv: c => copy(c, true),
  cat: c => (c.args.length ? each(c, c.args.filter(a => a !== '-n'), name => c.out(c.args.includes('-n') ? linesOf(read(c, name)).map((l, i) => `${String(i + 1).padStart(6)}  ${l}\n`).join('') : read(c, name))) : c.out(c.input ?? '')),
  head: c => { const { n, rest } = count(c.args); c.out(linesOf(textOf(c, rest)).slice(0, n).map(l => `${l}\n`).join('')) },
  tail: c => { const { n, rest } = count(c.args); c.out(linesOf(textOf(c, rest)).slice(-n).map(l => `${l}\n`).join('')) },
  wc: c => {
    const { flags, rest } = flagsOf(c.args)
    const text = textOf(c, rest)
    const all = { l: (text.match(/\n/g) ?? []).length, w: text.split(/\s+/).filter(Boolean).length, c: new TextEncoder().encode(text).length }
    const keys = (['l', 'w', 'c'] as const).filter(k => flags[k])
    c.out(`${(keys.length ? keys : ['l', 'w', 'c'] as const).map(k => all[k]).join(' ')}${rest.length ? ` ${rest.join(' ')}` : ''}\n`)
  },
  grep: c => {
    const { flags, rest } = flagsOf(c.args, 'e')
    const pattern = typeof flags.e === 'string' ? flags.e : rest.shift()
    if (pattern === undefined) return c.fail('usage: grep [OPTION]... PATTERNS [FILE]...', 2)
    let test: RegExp
    try { test = new RegExp(flags.F ? pattern.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') : flags.w ? `\\b(?:${pattern})\\b` : pattern, flags.i ? 'i' : '') } catch { return c.fail('Invalid regular expression', 2) }
    const names = flags.r || flags.R ? (rest.length ? rest : ['.']).flatMap(n => subtree(c, abs(c, n)).filter(p => !c.host.files[p].d).map(p => (n === '.' ? p.slice(c.s.place.cwd.length + 1) : p))) : rest
    let hits = 0
    const search = (text: string, label: string) => {
      const rows = linesOf(text).map((l, i) => [i + 1, l] as const).filter(([, l]) => test.test(l) !== !!flags.v)
      hits += rows.length
      if (flags.q) return
      if (flags.l) return rows.length ? c.out(`${label.slice(0, -1)}\n`) : undefined
      if (flags.c) return c.out(`${label}${rows.length}\n`)
      rows.forEach(([no, l]) => c.out(`${label}${flags.n ? `${no}:` : ''}${l}\n`))
    }
    const code = names.length ? each(c, names, name => search(read(c, name), names.length > 1 || flags.r || flags.l ? `${name}:` : '')) : (search(c.input ?? '', ''), 0)
    return code ? 2 : hits ? 0 : 1
  },
  sort: c => {
    const { flags, rest } = flagsOf(c.args, 'kt')
    const key = (l: string) => (flags.k ? l.split(typeof flags.t === 'string' ? flags.t : /\s+/)[parseInt(String(flags.k)) - 1] ?? '' : l)
    let rows = linesOf(textOf(c, rest)).sort((a, b) => (flags.n ? (parseFloat(key(a)) || 0) - (parseFloat(key(b)) || 0) : 0) || (key(a) < key(b) ? -1 : key(a) > key(b) ? 1 : 0))
    if (flags.u) rows = [...new Set(rows)]
    if (flags.r) rows.reverse()
    c.out(rows.map(l => `${l}\n`).join(''))
  },
  uniq: c => {
    const { flags, rest } = flagsOf(c.args)
    const rows: [string, number][] = []
    for (const l of linesOf(textOf(c, rest))) rows.at(-1)?.[0] === l ? rows.at(-1)![1]++ : rows.push([l, 1])
    c.out(rows.filter(r => !flags.d || r[1] > 1).map(([l, n]) => (flags.c ? `${String(n).padStart(7)} ${l}\n` : `${l}\n`)).join(''))
  },
  cut: c => {
    const { flags, rest } = flagsOf(c.args, 'dfc')
    if (typeof flags.f !== 'string' && typeof flags.c !== 'string') return c.fail('you must specify a list of bytes, characters, or fields')
    const pick = <T>(all: T[]) => String(flags.f ?? flags.c).split(',').flatMap(p => { const [a, b] = p.includes('-') ? p.split('-') : [p, p]; return all.slice((Number(a) || 1) - 1, b === '' ? undefined : Number(b)) })
    const mark = typeof flags.d === 'string' ? flags.d : '\t'
    c.out(linesOf(textOf(c, rest)).map(l => `${flags.c ? pick([...l]).join('') : l.includes(mark) ? pick(l.split(mark)).join(mark) : l}\n`).join(''))
  },
  tr: c => {
    const set = (t: string) => [...t.replace(/([a-zA-Z0-9])-([a-zA-Z0-9])/g, (_, a, b) => Array.from({ length: Math.max(0, b.charCodeAt(0) - a.charCodeAt(0) + 1) }, (__, i) => String.fromCharCode(a.charCodeAt(0) + i)).join('')).replace(/\\n/g, '\n')]
    const remove = c.args[0] === '-d'
    const from = set(c.args[remove ? 1 : 0] ?? '')
    const to = set(c.args[1] ?? '')
    if (!from.length || (!remove && !to.length)) return c.fail('missing operand')
    c.out([...(c.input ?? '')].map(ch => { const i = from.indexOf(ch); return i < 0 ? ch : remove ? '' : to[Math.min(i, to.length - 1)] }).join(''))
  },
  sed: c => {
    const { flags, rest } = flagsOf(c.args)
    const m = rest.shift()?.match(/^s([/|#])(.*?)\1(.*?)\1([gi]*)$/)
    if (!m) return c.fail("the simulator knows only: sed 's/OLD/NEW/g'")
    let test: RegExp
    try { test = new RegExp(m[2], m[4]) } catch { return c.fail('invalid expression') }
    const change = (text: string) => text.split('\n').map(l => l.replace(test, m[3].replace(/\$/g, '$$$$').replace(/&/g, '$$&'))).join('\n')
    if (flags.i) return each(c, rest, name => writeFile(c, name, change(read(c, name))))
    c.out(change(textOf(c, rest)))
  },
  tee: c => {
    const append = c.args[0] === '-a'
    const code = each(c, c.args.slice(append ? 1 : 0), name => writeFile(c, name, c.input ?? '', append))
    c.out(c.input ?? '')
    return code
  },
  find: c => {
    const start = c.args[0] && !c.args[0].startsWith('-') ? c.args[0] : '.'
    const value = (flag: string) => { const at = c.args.indexOf(flag); return at < 0 ? null : c.args[at + 1] ?? '' }
    const root = abs(c, start)
    if (!c.host.files[root]) return c.fail(`'${start}': No such file or directory`)
    const name = value('-name') ?? value('-iname')
    const test = name === null ? null : globTest(name, c.args.includes('-iname'))
    const type = value('-type')
    let code = 0
    for (const p of subtree(c, root)) {
      if (!canEnter(c.host, c.user, p)) { code = 1; continue }
      const node = c.host.files[p]
      if ((test && !test.test(baseOf(p))) || (type && (type === 'd') !== !!node.d)) continue
      c.out(`${p === root ? start : `${start.replace(/\/$/, '')}${p.slice(root === '/' ? 0 : root.length)}`}\n`)
    }
    return code
  },
  stat: c => each(c, c.args, (name, path) => {
    const node = c.host.files[path]
    if (!node) throw new ShellError(`cannot stat '${name}': No such file or directory`)
    c.out(`  File: ${name}\n  Type: ${node.d ? 'directory' : 'regular file'}\nAccess: (${(node.m & 0o7777).toString(8).padStart(4, '0')}/${modeText(node)})  Uid: ${node.o}  Gid: ${node.g}\n`)
  }),
  chmod: c => {
    const { flags, rest } = flagsOf(c.args.map(a => (/^-[rwxst]+$/.test(a) ? `a${a}` : a)))
    const spec = rest.shift()
    if (!spec || !rest.length) return c.fail('missing operand')
    return each(c, rest, (name, path) => {
      if (!c.host.files[path]) throw new ShellError(`cannot access '${name}': No such file or directory`)
      for (const p of flags.R ? subtree(c, path) : [path]) {
        const node = c.host.files[p]
        if (c.user !== 'root' && node.o !== c.user) throw new ShellError(`changing permissions of '${name}': Operation not permitted`)
        const mode = chmodBits(node.m, spec, !!node.d)
        if (mode === null) throw new ShellError(`invalid mode: '${spec}'`)
        node.m = mode
      }
    })
  },
  chown: c => owner(c, false),
  chgrp: c => owner(c, true),
  id: c => {
    const name = c.args[0] ?? c.user
    const u = c.host.users[name]
    if (!u) return c.fail(`'${name}': no such user`)
    const all = Object.entries(c.host.groups).filter(([g]) => inGroup(c.host, name, g))
    c.out(`uid=${u.uid}(${name}) gid=${c.host.groups[name]?.gid ?? u.uid}(${name}) groups=${all.map(([g, row]) => `${row.gid}(${g})`).join(',')}\n`)
  },
  groups: c => {
    const name = c.args[0] ?? c.user
    if (!c.host.users[name]) return c.fail(`'${name}': no such user`)
    c.out(`${c.args[0] ? `${name} : ` : ''}${Object.keys(c.host.groups).filter(g => inGroup(c.host, name, g)).join(' ')}\n`)
  },
  useradd: c => {
    needRoot(c)
    const { flags, rest } = flagsOf(c.args, 'seudGgc')
    const name = rest[0]
    const expires = flags.e ?? flags.expiredate
    const shell = flags.s ?? flags.shell
    if (!name) return c.fail('usage: useradd [options] LOGIN', 2)
    if (!/^[a-z_][a-z0-9_-]*$/.test(name)) return c.fail(`invalid user name '${name}'`, 3)
    if (c.host.users[name]) return c.fail(`user '${name}' already exists`, 9)
    if (typeof expires === 'string' && !day(expires)) return c.fail(`invalid date '${expires}'`, 3)
    const more = [...listOf(flags.G ?? flags.groups)]
    const lost = more.find(g => !c.host.groups[g])
    if (lost) return c.fail(`group '${lost}' does not exist`, 6)
    if (c.host.groups[name]) return c.fail(`group ${name} exists`, 9)
    const uid = typeof flags.u === 'string' ? Number(flags.u) : nextId(c)
    if (!Number.isInteger(uid) || Object.values(c.host.users).some(u => u.uid === uid)) return c.fail(`UID ${String(flags.u)} is not unique or not valid`, 4)
    const home = typeof flags.d === 'string' ? flags.d : `/home/${name}`
    c.host.users[name] = { uid, home, shell: typeof shell === 'string' ? shell : '/bin/sh', ...(typeof expires === 'string' ? { expires } : {}) }
    c.host.groups[name] = { gid: uid, members: [] }
    more.forEach(g => c.host.groups[g].members.push(name))
    if ((flags.m || flags['create-home']) && c.host.files[parentOf(home)]) c.host.files[home] = { d: 1, m: 0o750, o: name, g: name }
  },
  usermod: c => {
    needRoot(c)
    const { flags, rest } = flagsOf(c.args, 'seGd')
    const u = c.host.users[rest[0] ?? '']
    if (!u) return c.fail(`user '${rest[0] ?? ''}' does not exist`, 6)
    const expires = flags.e ?? flags.expiredate
    if (typeof expires === 'string') { if (expires && !day(expires)) return c.fail(`invalid date '${expires}'`, 3); expires ? u.expires = expires : delete u.expires }
    if (flags.s) u.shell = String(flags.s)
    if (flags.d) u.home = String(flags.d)
    if (flags.L) u.locked = true
    if (flags.U) delete u.locked
    if (flags.G) {
      const want = listOf(flags.G)
      const lost = want.find(g => !c.host.groups[g])
      if (lost) return c.fail(`group '${lost}' does not exist`, 6)
      if (!flags.a) Object.values(c.host.groups).forEach(g => { g.members = g.members.filter(m => m !== rest[0]) })
      want.forEach(g => { if (!c.host.groups[g].members.includes(rest[0])) c.host.groups[g].members.push(rest[0]) })
    }
  },
  userdel: c => {
    needRoot(c)
    const { flags, rest } = flagsOf(c.args)
    const u = c.host.users[rest[0] ?? '']
    if (!u) return c.fail(`user '${rest[0] ?? ''}' does not exist`, 6)
    if (u.uid === 0 || c.s.places.some(p => p.user === rest[0])) return c.fail(`user ${rest[0]} is currently used`, 8)
    if (flags.r) subtree(c, u.home).forEach(p => delete c.host.files[p])
    delete c.host.users[rest[0]]
    delete c.host.groups[rest[0]]
    Object.values(c.host.groups).forEach(g => { g.members = g.members.filter(m => m !== rest[0]) })
  },
  groupadd: c => {
    needRoot(c)
    const { flags, rest } = flagsOf(c.args, 'g')
    if (!/^[a-z_][a-z0-9_-]*$/.test(rest[0] ?? '')) return c.fail(`'${rest[0] ?? ''}' is not a valid group name`, 3)
    if (c.host.groups[rest[0]]) return c.fail(`group '${rest[0]}' already exists`, 9)
    c.host.groups[rest[0]] = { gid: Number(flags.g) || nextId(c), members: [] }
  },
  groupdel: c => {
    needRoot(c)
    if (!c.host.groups[c.args[0]]) return c.fail(`group '${c.args[0]}' does not exist`, 6)
    if (c.host.users[c.args[0]]) return c.fail(`cannot remove the primary group of user '${c.args[0]}'`, 8)
    delete c.host.groups[c.args[0]]
  },
  passwd: async c => {
    const name = c.args[0] ?? c.user
    if (name !== c.user) needRoot(c)
    if (!c.host.users[name]) return c.fail(`user '${name}' does not exist`)
    const one = await c.io.ask('New password: ', true)
    const two = await c.io.ask('Retype new password: ', true)
    if (!one || one !== two) return c.fail(one ? 'Sorry, passwords do not match.' : 'No password supplied', 10)
    c.host.users[name].pass = one
    c.out('passwd: password updated successfully\n')
  },
  chage: c => {
    const { flags, rest } = flagsOf(c.args, 'E')
    const u = c.host.users[rest[0] ?? '']
    if (!u) return c.fail(`user '${rest[0] ?? ''}' does not exist`)
    if (typeof flags.E === 'string') {
      needRoot(c)
      if (flags.E !== '-1' && !day(flags.E)) return c.fail(`invalid date '${flags.E}'`, 2)
      flags.E === '-1' ? delete u.expires : u.expires = flags.E
      return
    }
    if (!flags.l) return c.fail('the simulator knows only -l and -E')
    if (rest[0] !== c.user) needRoot(c)
    c.out(`Account expires : ${u.expires ?? 'never'}\n`)
  },
  apt: c => {
    needRoot(c)
    const names = c.args.filter(a => !a.startsWith('-'))
    const what = names.shift()
    if (what === 'update') return c.out('Reading package lists... Done\n')
    if (what === 'list') return c.out(`${Object.keys(PACKAGES).join('\n')}\n`)
    if (what !== 'install') return c.fail('the simulator knows only: apt update, apt list, apt install NAME')
    for (const name of names) {
      const pack = Object.hasOwn(PACKAGES, name) ? PACKAGES[name] : undefined
      if (pack === undefined) return c.fail(`Unable to locate package ${name} (this simulator has: ${Object.keys(PACKAGES).join(', ')})`, 100)
      if (!pack || c.host.services[name]) { c.out(`${name} is already installed.\n`); continue }
      c.host.services[name] = { active: false, enabled: false, port: pack.port }
      for (const [path, text] of Object.entries(pack.files)) {
        const need: string[] = []
        for (let p = parentOf(path); !c.host.files[p]; p = parentOf(p)) need.unshift(p)
        need.forEach(p => { c.host.files[p] = { d: 1, m: 0o755, o: 'root', g: 'root' } })
        c.host.files[path] ??= { c: text, m: 0o644, o: 'root', g: 'root' }
      }
      c.out(`Setting up ${name} ...\n`)
    }
  },
  systemctl: c => {
    const names = c.args.filter(a => !a.startsWith('-'))
    const [what, raw = ''] = names
    const name = raw.replace(/\.service$/, '').replace(/^sshd$/, 'ssh')
    const service = c.host.services[name]
    if (!['start', 'stop', 'restart', 'reload', 'enable', 'disable', 'status', 'is-active', 'is-enabled'].includes(what)) return c.fail(`Unknown command verb ${what ?? ''}`)
    if (!service) return c.fail(what === 'status' || what === 'is-active' ? `Unit ${raw}.service could not be found.` : `Failed to ${what} ${raw}.service: Unit ${raw}.service not found.`, 5)
    if (what === 'is-active') { c.out(service.active ? 'active\n' : 'inactive\n'); return service.active ? 0 : 3 }
    if (what === 'is-enabled') { c.out(service.enabled ? 'enabled\n' : 'disabled\n'); return service.enabled ? 0 : 1 }
    if (what === 'status') {
      c.out(`${service.active ? '\x1b[32m●\x1b[0m' : '○'} ${name}.service\n     Loaded: loaded (${service.enabled ? 'enabled' : 'disabled'})\n     Active: ${service.active ? '\x1b[32mactive (running)\x1b[0m' : 'inactive (dead)'}\n`)
      return service.active ? 0 : 3
    }
    needRoot(c)
    if (what === 'stop') service.active = false
    if (what === 'start' || what === 'restart' || what === 'reload') service.active = true
    if (what === 'enable' || what === 'disable') { service.enabled = what === 'enable'; if (c.args.includes('--now')) service.active = service.enabled }
  },
  crontab: c => {
    const { flags, rest } = flagsOf(c.args, 'u')
    const who = typeof flags.u === 'string' ? flags.u : c.user
    if (who !== c.user) needRoot(c)
    const save = (text: string): string | null => {
      const bad = linesOf(text).findIndex(l => l.trim() && !l.trim().startsWith('#') && !cronLine(l))
      if (bad >= 0) return `"crontab":${bad + 1}: bad minute, hour, day, month or week day`
      c.host.cron[who] = text && !text.endsWith('\n') ? `${text}\n` : text
      return null
    }
    if (flags.l) return c.host.cron[who] ? c.out(c.host.cron[who]) : c.fail(`no crontab for ${who}`)
    if (flags.r) { delete c.host.cron[who]; return }
    if (flags.e) return c.io.edit(`crontab (${who})`, c.host.cron[who] ?? '# minute hour day month weekday command\n', save)
    if (!rest[0]) return c.fail('usage: crontab -l | -e | -r | FILE')
    const problem = save(rest[0] === '-' ? c.input ?? '' : read(c, rest[0]))
    if (problem) return c.fail(problem)
  },
  nano: c => {
    if (!c.args[0]) return c.fail('write a file name, for example: nano notes.txt')
    const path = abs(c, c.args[0])
    const node = c.host.files[path]
    if (!node) mayChange(c, path, c.args[0])
    const text = node ? read(c, c.args[0]) : ''
    c.io.edit(path, text, next => { try { writeFile(c, path, next); return null } catch (error) { return error instanceof ShellError ? error.message : String(error) } })
  },
}
COMMANDS.vi = COMMANDS.vim = COMMANDS.edit = COMMANDS.nano
COMMANDS['apt-get'] = COMMANDS.apt
COMMANDS.egrep = COMMANDS.grep

const cronLine = (line: string) => {
  const parts = line.trim().split(/\s+/)
  if (/^@(hourly|daily|weekly|monthly|reboot)$/.test(parts[0])) return parts.length > 1
  const max = [59, 23, 31, 12, 7]
  return parts.length > 5 && max.every((top, i) => parts[i].split(',').every(p => { const m = p.match(/^(\*|(\d+)(?:-(\d+))?)(?:\/(\d+))?$/); return m && [m[2], m[3]].every(n => n === undefined || Number(n) <= top) && m[4] !== '0' }))
}
const count = (args: string[]) => {
  const { flags, rest } = flagsOf(args.map(a => (/^-\d+$/.test(a) ? `-n${a.slice(1)}` : a)), 'n')
  return { n: typeof flags.n === 'string' ? Math.abs(parseInt(flags.n)) || 0 : 10, rest }
}
const owner = (c: Cmd, groupOnly: boolean) => {
  const { flags, rest } = flagsOf(c.args)
  const spec = rest.shift()
  if (!spec || !rest.length) return c.fail('missing operand')
  const [user, group] = groupOnly ? ['', spec] : spec.split(':')
  if (user && !c.host.users[user]) return c.fail(`invalid user: '${spec}'`)
  if (group && !c.host.groups[group]) return c.fail(`invalid group: '${group}'`)
  return each(c, rest, (name, path) => {
    if (!c.host.files[path]) throw new ShellError(`cannot access '${name}': No such file or directory`)
    for (const p of flags.R ? subtree(c, path) : [path]) {
      const node = c.host.files[p]
      if (c.user !== 'root' && (user || node.o !== c.user || !inGroup(c.host, c.user, group))) throw new ShellError(`changing owner of '${name}': Operation not permitted`)
      if (user) node.o = user
      if (group) node.g = group
    }
  })
}
const copy = (c: Cmd, move: boolean) => {
  const { flags, rest } = flagsOf(c.args)
  if (rest.length < 2) return c.fail(rest.length ? `missing destination file operand after '${rest[0]}'` : 'missing file operand')
  const target = rest.pop()!
  const to = abs(c, target)
  const into = !!c.host.files[to]?.d
  if (rest.length > 1 && !into) return c.fail(`target '${target}' is not a directory`)
  return each(c, rest, (name, from) => {
    const node = c.host.files[from]
    if (!node) throw new ShellError(`cannot stat '${name}': No such file or directory`)
    if (node.d && !move && !flags.r && !flags.R && !flags.a) throw new ShellError(`-r not specified; omitting directory '${name}'`)
    const end = into ? `${to === '/' ? '' : to}/${baseOf(from)}` : to
    if (end === from) throw new ShellError(`'${name}' and '${target}' are the same file`)
    if (end.startsWith(`${from}/`)) throw new ShellError(`cannot ${move ? 'move' : 'copy'} '${name}' into itself`)
    if (c.host.files[end]?.d && !node.d) throw new ShellError(`cannot overwrite directory '${end}'`)
    if (move) mayChange(c, from, `cannot move '${name}'`)
    mayChange(c, end, `cannot create '${target}'`)
    if (!move && !node.d) read(c, name)
    for (const p of subtree(c, from)) {
      const path = end + p.slice(from.length)
      const row = c.host.files[p]
      if (move) { delete c.host.files[p]; c.host.files[path] = row } else if (c.host.files[path] && !row.d) c.host.files[path].c = madeFile(c.host, p) ?? row.c
      else c.host.files[path] = { ...newNode(c, path, row.d ? { d: 1 } : { c: madeFile(c.host, p) ?? row.c }), m: row.m }
    }
  })
}

// ---- Reading a line the way a shell does
interface Piece { text: string; quote: '' | '"' | "'" }
type Token = { op: string } | { word: Piece[] }
const OPS = ['&&', '||', '>>', '2>&1', '2>', '&>', '|', ';', '>', '<', '&']
const lex = (line: string): Token[] => {
  const tokens: Token[] = []
  let word: Piece[] | null = null
  const add = (text: string, quote: Piece['quote']) => {
    word ??= []
    const last = word.at(-1)
    if (last && last.quote === quote) last.text += text
    else word.push({ text, quote })
  }
  const end = () => { if (word) tokens.push({ word }); word = null }
  for (let i = 0; i < line.length;) {
    const ch = line[i]
    if (ch === "'" || ch === '"') {
      let j = i + 1
      let text = ''
      while (j < line.length && line[j] !== ch) {
        if (ch === '"' && line[j] === '\\' && '"\\$`'.includes(line[j + 1])) { add(text, '"'); add(line[j + 1], "'"); text = ''; j += 2; continue }
        text += line[j++]
      }
      if (j >= line.length) throw new ShellError(`syntax error: the quote ${ch} is not closed`)
      add(text, ch)
      i = j + 1
    } else if (ch === '\\') { add(line[i + 1] ?? '', "'"); i += 2 } else if (ch === '$' && line[i + 1] === '(') {
      let depth = 0
      let j = i + 1
      do { if (line[j] === '(') depth++; if (line[j] === ')') depth--; j++ } while (depth && j < line.length)
      if (depth) throw new ShellError('syntax error: $( is not closed')
      add(line.slice(i, j), '')
      i = j
    } else if (/\s/.test(ch)) { end(); i++ } else if (ch === '#' && !word) break
    else {
      const op = OPS.find(o => line.startsWith(o, i) && (o[0] !== '2' || !word))
      if (op) { end(); tokens.push({ op }); i += op.length } else { add(ch, ''); i++ }
    }
  }
  end()
  return tokens
}
const globTest = (glob: string, anyCase = false) => new RegExp(`^${glob.replace(/[.+^${}()|\\]/g, '\\$&').replace(/\*/g, '.*').replace(/\?/g, '.')}$`, anyCase ? 'i' : '')

const substitute = async (s: Session, text: string, io: Io, args: string[]): Promise<string> => {
  let result = ''
  for (let i = 0; i < text.length;) {
    if (text[i] !== '$') { result += text[i++]; continue }
    if (text[i + 1] === '(') {
      let depth = 0
      let j = i + 1
      do { if (text[j] === '(') depth++; if (text[j] === ')') depth--; j++ } while (depth && j < text.length)
      let inner = ''
      await execute(s, text.slice(i + 2, j - 1), { ...io, write: (t, error) => (error ? io.write(t, true) : inner += t) }, args, true)
      result += inner.replace(/\n+$/, '')
      i = j
      continue
    }
    const m = text.slice(i).match(/^\$(?:\{(\w+)\}|(\w+)|([?#@]))/)
    if (!m) { result += text[i++]; continue }
    const name = m[1] ?? m[2] ?? m[3]
    const { user, cwd, vars } = s.place
    result += /^\d$/.test(name) ? args[Number(name)] ?? '' : name === '#' ? String(Math.max(0, args.length - 1)) : name === '@' ? args.slice(1).join(' ') : ({ USER: user, HOME: s.host.users[user]?.home, PWD: cwd, HOSTNAME: s.host.hostname, '?': String(s.code), __proto__: null } as unknown as Record<string, string>)[name] ?? vars[name] ?? ''
    i += m[0].length
  }
  return result
}
const expand = async (s: Session, word: Piece[], io: Io, args: string[]): Promise<string[]> => {
  let text = ''
  let glob = false
  for (const [i, piece] of word.entries()) {
    let value = piece.quote === "'" ? piece.text : await substitute(s, piece.text, io, args)
    if (!piece.quote) {
      if (i === 0 && (value === '~' || value.startsWith('~/'))) value = (s.host.users[s.place.user]?.home ?? '') + value.slice(1)
      glob ||= /[*?]/.test(piece.text)
    }
    text += value
  }
  if (glob) {
    const cut = text.lastIndexOf('/')
    const dir = cut < 0 ? s.place.cwd : resolvePath(s.place.cwd, '/', text.slice(0, cut) || '/')
    const test = globTest(text.slice(cut + 1))
    const found = childrenOf(s.host, dir).map(baseOf).filter(n => test.test(n) && (!n.startsWith('.') || text.slice(cut + 1).startsWith('.')))
    if (found.length) return found.map(n => text.slice(0, cut + 1) + n)
  }
  return [text]
}

const KNOWN_ELSEWHERE = ['top', 'htop', 'ps', 'kill', 'df', 'du', 'free', 'mount', 'tar', 'gzip', 'awk', 'less', 'more', 'python', 'python3', 'pip', 'yum', 'dnf', 'tcpdump', 'nmap', 'wget', 'scp', 'lsblk', 'journalctl', 'iptables', 'xargs', 'for', 'if', 'while', 'case']

const one = async (s: Session, words: string[], input: string | null, io: Io, user = s.place.user): Promise<number> => {
  const [name, ...args] = words
  if (!name) return 0
  const c: Cmd = {
    s, host: s.host, io, user, args, input,
    out: text => { io.write(text) },
    fail: (text, code = 1) => { io.write(`${name}: ${text}\n`, true); return code },
    path: name => abs(c, name), make: (path, above) => makeDir(c, path, above), write: (path, text) => writeFile(c, path, text),
  }
  try {
    if (name === 'sudo') {
      if (!args.length) return c.fail('usage: sudo COMMAND')
      if (user !== 'root' && !inGroup(s.host, user, 'sudo')) return c.fail(`${user} is not in the sudoers file.`)
      if (args[0] === '-i' || args[0] === '-s' || (args[0] === 'su' && !args.slice(1).some(a => a !== '-'))) { s.places.push(placeOn(s.world, s.place.host, 'root')); return 0 }
      if (args[0] === '-u') return s.host.users[args[1] ?? ''] ? await one(s, args.slice(2), input, io, args[1]) : c.fail(`unknown user ${args[1] ?? ''}`)
      if (args[0] === 'cd') return c.fail('cd: command not found')
      return await one(s, args, input, io, 'root')
    }
    if (name === 'exit' || name === 'logout') {
      if (s.depth) throw new Leave(Number(args[0]) || 0)
      if (s.places.length > 1) s.places.pop()
      else io.write('This is the first shell of the terminal; it stays open.\n')
      return 0
    }
    if (name === 'su') {
      const to = args.find(a => a !== '-') ?? 'root'
      const who = s.host.users[to]
      if (!who) return c.fail(`user ${to} does not exist`)
      if (/nologin|false/.test(who.shell)) return c.fail('This account is currently not available.')
      if (user !== 'root' && (!who.pass || await io.ask('Password: ', true) !== who.pass)) return c.fail('Authentication failure')
      const place = placeOn(s.world, s.place.host, to)
      if (!args.includes('-') || !s.host.files[place.cwd]) place.cwd = args.includes('-') ? '/' : s.place.cwd
      s.places.push(place)
      return 0
    }
    if (['bash', 'sh', 'source', '.'].includes(name) || name.includes('/')) {
      const file = name.includes('/') ? name : args[0]
      if (!file) return 0
      const path = abs(c, file)
      if (name.includes('/')) {
        if (path.startsWith('/bin/') || path.startsWith('/usr/')) return await one(s, [baseOf(path), ...args], input, io, user)
        if (!s.host.files[path]) return c.fail('No such file or directory', 127)
        if (s.host.files[path].d) return c.fail('Is a directory', 126)
        if (!canEnter(s.host, user, path) || !allowed(s.host, user, path, 1)) return c.fail('Permission denied', 126)
      }
      const text = read(c, file)
      if (++s.depth > 8) { s.depth = 0; return c.fail('scripts are calling each other without end') }
      // A script works in its own shell: its folder changes and variables end with it.
      const own = !['source', '.'].includes(name)
      const depth = s.places.length
      if (own) s.places.push({ ...s.place, user, vars: Object.assign(Object.create(null), s.place.vars) })
      let code = 0
      try {
        for (const line of linesOf(text)) if (line.trim() && !line.trim().startsWith('#')) {
          code = await execute(s, line, io, [file, ...(name.includes('/') ? args : args.slice(1))], true)
          if (code && s.place.vars['-e']) break
        }
      } catch (error) {
        if (!(error instanceof Leave)) throw error
        code = error.code
      } finally { if (own) s.places.length = depth; s.depth = Math.max(0, s.depth - 1) }
      return code
    }
    if (Object.hasOwn(COMMANDS, name)) return (await COMMANDS[name](c)) || 0
    if (NETWORK.includes(name)) return (await runNetwork(name, c)) || 0
    if (KNOWN_ELSEWHERE.includes(name)) { io.write(`${name}: a real Linux command, but this simulator does not have it. Type help to see what it has.\n`, true); return 127 }
    io.write(`${name}: command not found\n`, true)
    return 127
  } catch (error) {
    if (!(error instanceof ShellError)) throw error
    return c.fail(error.message)
  }
}

interface Step { words: Piece[][]; into?: { file: Piece[]; append: boolean }; from?: Piece[]; quiet?: boolean; join?: boolean }
const execute = async (s: Session, line: string, io: Io, args: string[] = [], inside = false): Promise<number> => {
  let tokens: Token[]
  try { tokens = lex(line) } catch (error) { if (!(error instanceof ShellError)) throw error; io.write(`bash: ${error.message}\n`, true); return s.code = 2 }
  let when = ''
  for (let i = 0; i < tokens.length;) {
    const steps: Step[] = [{ words: [] }]
    let next = ''
    for (; i < tokens.length; i++) {
      const token = tokens[i]
      const step = steps[steps.length - 1]
      if ('word' in token) { step.words.push(token.word); continue }
      if (token.op === '|') { steps.push({ words: [] }); continue }
      if (token.op === '2>&1') { step.join = true; continue }
      if (['>', '>>', '<', '2>', '&>'].includes(token.op)) {
        const file = tokens[i + 1]
        if (!file || !('word' in file)) { io.write("bash: syntax error near unexpected token `newline'\n", true); return s.code = 2 }
        if (token.op === '<') step.from = file.word
        else if (token.op === '2>') step.quiet = true
        else { step.into = { file: file.word, append: token.op === '>>' }; step.join ||= token.op === '&>' }
        i++
        continue
      }
      next = token.op
      i++
      break
    }
    if (steps.some(step => !step.words.length && !step.into) && (steps.length > 1 || next === '&&' || next === '||' || next === '|')) { io.write('bash: syntax error near unexpected token\n', true); return s.code = 2 }
    if (!(when === '&&' && s.code) && !(when === '||' && !s.code)) {
      let input: string | null = null
      for (const [n, step] of steps.entries()) {
        const words = (await Promise.all(step.words.map(w => expand(s, w, io, args)))).flat()
        const here: Cmd = { s, host: s.host, io, user: s.place.user, args: [], input: null, out: () => {}, fail: t => { io.write(`bash: ${t}\n`, true); return 1 }, path: name => name, make: () => {}, write: () => {} }
        const last = n === steps.length - 1
        let text = ''
        const keep = !last || !!step.into
        try {
          if (step.from) input = read(here, (await expand(s, step.from, io, args))[0])
          const file = step.into ? (await expand(s, step.into.file, io, args))[0] : ''
          if (step.into) writeFile(here, file, '', true)
          const stepIo: Io = { ...io, write: (t, error) => (error && !step.join ? step.quiet || io.write(t, true) : keep ? text += t : io.write(t)) }
          const set = words.length === 1 && step.words[0][0]?.quote === '' ? words[0].match(/^([A-Za-z_]\w*)=(.*)$/s) : null
          s.piped = keep || inside
          if (set) { s.place.vars[set[1]] = set[2]; s.code = 0 } else s.code = await one(s, words, input, stepIo)
          // eslint-disable-next-line no-control-regex
          if (keep) text = text.replace(/\x1b\[\d*m/g, '')
          if (step.into) { here.host = s.host; writeFile(here, file, text, step.into.append); text = '' }
        } catch (error) {
          if (!(error instanceof ShellError)) throw error
          s.code = here.fail(error.message)
          text = ''
        }
        input = text
      }
    }
    when = next
    if (next === ';' || next === '&') when = ''
  }
  return s.code
}

export const runLinux = async (s: Session, line: string, io: Io): Promise<boolean> => {
  const depth = s.places.length
  s.depth = 0
  try {
    // "cat > file <<EOF": the lines up to EOF are what the command reads.
    const [first, ...rest] = line.split('\n')
    const mark = first.match(/<<\s*(['"]?)([A-Za-z_]\w*)\1/)
    if (!mark) return (await execute(s, line, io)) === 0
    const rows: string[] = []
    for (;;) {
      const row = rest.length ? rest.shift()! : await io.ask('> ')
      if (row.trim() === mark[2]) break
      rows.push(row)
    }
    const text = rows.map(row => `${row}\n`).join('')
    s.here = mark[1] ? text : await substitute(s, text, io, [])
    return (await execute(s, first.replace(mark[0], `< ${HERE}`), io)) === 0
  } catch (error) {
    // Ctrl+C inside a script leaves the script's own shell.
    if (error instanceof Stopped) s.places.length = Math.min(s.places.length, depth)
    throw error
  }
}

export const linuxNames = () => [...Object.keys(COMMANDS), ...NETWORK, 'sudo', 'su', 'exit', 'bash'].sort()
