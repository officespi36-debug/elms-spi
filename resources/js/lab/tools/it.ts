import { num, round, sum, type L, type Tool } from './types'

// ── A small file system for the terminal simulator ──
type Folder = { [name: string]: Folder | string }
const terminal = () => {
  const root: Folder = { home: { student: { 'notes.txt': 'Linux is case sensitive.\nUse man or help to learn a command.', 'grades.csv': 'name,score\nDara,88\nSophea,93\nVannak,67\nRithy,74', projects: { 'readme.md': '# My project' } } }, etc: { hostname: 'spi-lab' } }
  let here = ['home', 'student']
  const parts = (path: string) => {
    const out = path.startsWith('/') ? [] : [...here]
    for (const part of path.replace(/^~/, '/home/student').split('/')) { if (part === '..') out.pop(); else if (part && part !== '.') out.push(part) }
    return path.startsWith('~') ? path.replace(/^~\/?/, 'home/student/').split('/').filter(Boolean) : out
  }
  const has = (folder: Folder, name: string) => Object.prototype.hasOwnProperty.call(folder, name)
  const at = (list: string[]) => list.reduce<Folder | string | undefined>((node, name) => (node && typeof node === 'object' && has(node, name) ? node[name] : undefined), root)
  const parent = (path: string): [Folder | null, string] => { const list = parts(path), name = list.pop() ?? '', folder = at(list); return [typeof folder === 'object' ? folder : null, name] }
  const text = (cmd: string, path?: string): string => {
    if (!path) throw `${cmd}: missing file name`
    const node = at(parts(path))
    if (node === undefined) throw `${cmd}: ${path}: No such file or directory`
    if (typeof node === 'object') throw `${cmd}: ${path}: Is a directory`
    return node
  }
  const one = (line: string, piped: string | null): string => {
    const words = (line.match(/"[^"]*"|'[^']*'|\S+/g) ?? []).map(word => word.replace(/^(["'])(.*)\1$/, '$2'))
    const cmd = words.shift() ?? '', flags = words.filter(word => /^-\w/.test(word)).join(''), args = words.filter(word => !/^-\w/.test(word))
    const read = (i: number) => (args[i] === undefined && piped !== null ? piped : text(cmd, args[i]))
    switch (cmd) {
      case 'help': return 'pwd  ls [-l]  cd DIR  cat FILE  echo TEXT  mkdir DIR  touch FILE  cp A B  mv A B  rm [-r] NAME\ngrep WORD FILE  wc FILE  head FILE  sort FILE  whoami  date  clear\nUse  > file  to write,  >> file  to add, and  |  to pass output on.'
      case 'pwd': return `/${here.join('/')}`
      case 'whoami': return 'student'
      case 'date': return new Date().toString()
      case 'echo': return args.join(' ')
      case 'cat': return read(0)
      case 'head': return read(0).split('\n').slice(0, 10).join('\n')
      case 'sort': return read(0).split('\n').sort().join('\n')
      case 'wc': { const body = read(0); return `${body ? body.split('\n').length : 0} lines, ${body.split(/\s+/).filter(Boolean).length} words, ${body.length} characters` }
      case 'grep': { if (!args[0]) throw 'grep: missing word'; const word = flags.includes('i') ? args[0].toLowerCase() : args[0]; return read(1).split('\n').filter(row => (flags.includes('i') ? row.toLowerCase() : row).includes(word)).join('\n') }
      case 'ls': {
        const node = at(args[0] ? parts(args[0]) : here)
        if (node === undefined) throw `ls: ${args[0]}: No such file or directory`
        if (typeof node === 'string') return args[0]
        return Object.keys(node).sort().map(name => (flags.includes('l') ? `${typeof node[name] === 'object' ? 'd' : '-'}  ${String(typeof node[name] === 'string' ? (node[name] as string).length : 0).padStart(5)}  ${name}` : typeof node[name] === 'object' ? `${name}/` : name)).join(flags.includes('l') ? '\n' : '  ')
      }
      case 'cd': { const list = parts(args[0] ?? '~'), node = at(list); if (node === undefined) throw `cd: ${args[0]}: No such file or directory`; if (typeof node === 'string') throw `cd: ${args[0]}: Not a directory`; here = list; return '' }
      case 'mkdir': case 'touch': { if (!args[0]) throw `${cmd}: missing name`; const [folder, name] = parent(args[0]); if (!folder || !name) throw `${cmd}: ${args[0]}: No such file or directory`; if (has(folder, name)) { if (cmd === 'mkdir') throw `mkdir: ${args[0]}: File exists`; return '' } folder[name] = cmd === 'mkdir' ? {} : ''; return '' }
      case 'rm': { if (!args[0]) throw 'rm: missing name'; const [folder, name] = parent(args[0]); if (!folder || !has(folder, name)) throw `rm: ${args[0]}: No such file or directory`; if (typeof folder[name] === 'object' && !flags.includes('r')) throw `rm: ${args[0]}: Is a directory (use rm -r)`; delete folder[name]; return '' }
      case 'cp': case 'mv': {
        if (!args[1]) throw `${cmd}: two names are needed`
        const [from, name] = parent(args[0])
        if (!from || !has(from, name)) throw `${cmd}: ${args[0]}: No such file or directory`
        if (cmd === 'cp' && typeof from[name] === 'object') throw 'cp: folders are not copied here'
        const target = at(parts(args[1]))
        const [into, as] = typeof target === 'object' ? [target, name] as const : parent(args[1])
        if (!into || !as) throw `${cmd}: ${args[1]}: No such file or directory`
        // A folder cannot be moved into itself.
        if (typeof from[name] === 'object' && `/${parts(args[1]).join('/')}/`.startsWith(`/${parts(args[0]).join('/')}/`)) throw 'mv: cannot move a folder into itself'
        if (into === from && as === name) return ''
        into[as] = from[name]
        if (cmd === 'mv') delete from[name]
        return ''
      }
      default: throw `${cmd}: command not found. Type help.`
    }
  }
  return (line: string) => {
    try {
      const [, body, sign, file] = line.match(/^(.*?)(?:\s*(>>?)\s*(\S+))?$/) ?? []
      const out = body.split('|').reduce<string | null>((piped, part) => one(part.trim(), piped), null) ?? ''
      if (!sign) return out
      const [folder, name] = parent(file)
      if (!folder || !name) throw `${file}: No such file or directory`
      if (typeof folder[name] === 'object') throw `${file}: Is a directory`
      folder[name] = sign === '>>' && has(folder, name) && folder[name] ? `${folder[name]}\n${out}` : out
      return ''
    } catch (error) { return String(error) }
  }
}

// ── Git with one file per change ──
const git = () => {
  type Commit = { id: string; text: string; from: string[]; files: Record<string, string> }
  const commits: Record<string, Commit> = {}
  const branches: Record<string, string | null> = {}
  let now = 'main', made = false, files: Record<string, string> = { 'index.html': '<h1>Hello</h1>' }, staged: Record<string, string> = {}, merging: string | null = null, count = 0
  const head = () => (branches[now] ? commits[branches[now]!] : null)
  const save = (text: string, from: string[]) => { const id = (0xa1b2c3 + ++count * 0x1357).toString(16); commits[id] = { id, text, from, files: { ...head()?.files, ...staged } }; branches[now] = id; staged = {}; return id }
  const history = (id: string | null): Commit[] => { const seen: Commit[] = [], todo = id ? [id] : []; while (todo.length) { const item = commits[todo.shift()!]; if (!seen.includes(item)) { seen.push(item); todo.push(...item.from) } } return seen }
  const dirty = () => Object.keys(files).filter(name => files[name] !== (staged[name] ?? head()?.files[name]))
  return (line: string) => {
    const edit = line.match(/^edit\s+(\S+)\s+(.+)$/)
    if (edit) { files[edit[1]] = edit[2]; return '' }
    if (line === 'ls') return Object.keys(files).sort().join('  ')
    if (line.startsWith('cat ')) return files[line.slice(4).trim()] ?? 'No such file'
    if (line === 'help') return 'edit FILE TEXT   cat FILE   ls\ngit init | status | add FILE | add . | commit -m "text" | log | branch [NAME] | switch NAME | merge NAME'
    const [cmd, sub, ...rest] = line.split(/\s+/)
    if (cmd !== 'git') return `${cmd}: command not found. Type help.`
    if (sub === 'init') { made = true; branches.main ??= null; return 'Initialized empty Git repository' }
    if (!made) return 'fatal: not a git repository. Run git init first.'
    switch (sub) {
      case 'status': return [`On branch ${now}`, merging ? 'You are merging. Fix the conflict, then add and commit.' : '', ...Object.keys(staged).map(name => `  staged:   ${name}`), ...dirty().map(name => `  changed:  ${name}`), !Object.keys(staged).length && !dirty().length ? 'nothing to commit, working tree clean' : ''].filter(Boolean).join('\n')
      case 'add': {
        const names = rest[0] === '.' ? dirty() : rest
        if (!names.length) return rest.length ? '' : 'Nothing specified, nothing added.'
        for (const name of names) { if (files[name] === undefined) return `fatal: ${name} did not match any files`; if (files[name].includes('<<<<<<<')) return `${name} still has conflict marks. Edit it first.` }
        names.forEach(name => { staged[name] = files[name] })
        return ''
      }
      case 'commit': {
        const text = line.match(/-m\s+["'](.+)["']/)?.[1]
        if (!text) return 'Use: git commit -m "what changed"'
        if (!Object.keys(staged).length) return 'nothing added to commit (use git add)'
        const from = [branches[now], merging].filter(Boolean) as string[]
        merging = null
        return `[${now} ${save(text, from)}] ${text}`
      }
      case 'log': return history(branches[now]).map(item => `${item.id}${item.from.length > 1 ? ' (merge)' : ''}  ${item.text}`).join('\n') || 'No commits yet'
      case 'branch': {
        if (!rest[0]) return Object.keys(branches).map(name => `${name === now ? '*' : ' '} ${name}`).join('\n')
        if (!head()) return 'fatal: make a first commit before a branch'
        if (branches[rest[0]] !== undefined) return `fatal: a branch named ${rest[0]} already exists`
        branches[rest[0]] = branches[now]
        return ''
      }
      case 'switch': case 'checkout': {
        const name = rest[rest.length - 1], fresh = rest[0] === '-c' || rest[0] === '-b'
        if (!name || (branches[name] === undefined && !fresh)) return `fatal: invalid branch: ${name ?? ''}`
        if (fresh && (!head() || branches[name] !== undefined)) return head() ? `fatal: a branch named ${name} already exists` : 'fatal: make a first commit before a branch'
        if (merging || Object.keys(staged).length || dirty().length) return 'error: commit your changes before you switch branches'
        if (fresh) branches[name] = branches[now]
        now = name
        files = { ...head()?.files }
        return `Switched to branch '${name}'`
      }
      case 'merge': {
        const other = branches[rest[0]], mine = branches[now]
        if (!other || !mine) return `merge: ${rest[0] ?? ''} - not something we can merge`
        if (merging || Object.keys(staged).length || dirty().length) return 'error: commit your changes before you merge'
        const ours = history(mine), theirs = history(other)
        if (ours.some(item => item.id === other)) return 'Already up to date.'
        if (theirs.some(item => item.id === mine)) { branches[now] = other; files = { ...commits[other].files }; return 'Fast-forward' }
        const base = ours.find(item => theirs.includes(item))?.files ?? {}, a = commits[mine].files, b = commits[other].files, fights: string[] = []
        for (const name of new Set([...Object.keys(a), ...Object.keys(b)])) {
          if (a[name] === b[name] || b[name] === base[name] || b[name] === undefined) continue
          if (a[name] === base[name] || a[name] === undefined) { files[name] = b[name]; staged[name] = b[name]; continue }
          files[name] = `<<<<<<< ${now}\n${a[name]}\n=======\n${b[name]}\n>>>>>>> ${rest[0]}`
          fights.push(name)
        }
        if (fights.length) { merging = other; return `CONFLICT in ${fights.join(', ')}\nEdit the file, then git add and git commit.` }
        return `Merge made: ${save(`Merge branch '${rest[0]}'`, [mine, other])}`
      }
      default: return `git: '${sub ?? ''}' is not available here. Type help.`
    }
  }
}

// ── A mock REST server ──
const api = () => {
  let next = 4
  const students: Record<string, unknown>[] = [{ id: 1, name: 'Dara', major: 'IT' }, { id: 2, name: 'Sophea', major: 'ENG' }, { id: 3, name: 'Vannak', major: 'TUM' }]
  const reply = (code: number, name: string, body?: unknown) => `HTTP/1.1 ${code} ${name}${body === undefined ? '' : `\nContent-Type: application/json\n\n${JSON.stringify(body, null, 2)}`}`
  return (line: string) => {
    if (line === 'help') return 'GET /students   GET /students?major=IT   GET /students/1\nPOST /students {"name":"Srey","major":"AG"}\nPUT /students/1 {"name":"Dara","major":"SW"}   DELETE /students/3'
    const [, verb = '', path = '', raw = ''] = line.match(/^(\S+)\s+(\S+)\s*([\s\S]*)$/) ?? []
    const method = verb.toUpperCase()
    if (!['GET', 'POST', 'PUT', 'DELETE'].includes(method)) return 'Start with GET, POST, PUT or DELETE. Type help.'
    const [route, query = ''] = path.split('?'), [, area, id] = route.split('/')
    if (area !== 'students') return reply(404, 'Not Found', { message: `No route ${route}` })
    const index = students.findIndex(row => String(row.id) === id)
    let body: any = null
    if (method === 'POST' || method === 'PUT') {
      try { body = JSON.parse(raw) } catch { return reply(400, 'Bad Request', { message: 'The body is not valid JSON' }) }
      const errors = ['name', 'major'].filter(key => typeof body?.[key] !== 'string' || !body[key].trim())
      if (errors.length) return reply(422, 'Unprocessable Content', { errors: Object.fromEntries(errors.map(key => [key, 'is required'])) })
      body = { name: body.name, major: body.major }
    }
    if (!id) {
      if (method === 'GET') { const wanted = [...new URLSearchParams(query)]; return reply(200, 'OK', students.filter(row => wanted.every(([key, value]) => String(row[key]) === value))) }
      if (method === 'POST') { const made = { id: next++, ...body }; students.push(made); return reply(201, 'Created', made) }
      return reply(405, 'Method Not Allowed', { message: 'Add an id: /students/1' })
    }
    if (index < 0) return reply(404, 'Not Found', { message: `Student ${id} does not exist` })
    if (method === 'GET') return reply(200, 'OK', students[index])
    if (method === 'PUT') { students[index] = { id: students[index].id, ...body }; return reply(200, 'OK', students[index]) }
    if (method === 'DELETE') { students.splice(index, 1); return reply(204, 'No Content') }
    return reply(405, 'Method Not Allowed')
  }
}

// ── Two networks joined by a router ──
const network = () => {
  const hosts: Record<string, { ip: string; mask: number; gate: string }> = { pc1: { ip: '192.168.1.10', mask: 24, gate: '192.168.1.1' }, pc2: { ip: '192.168.1.20', mask: 24, gate: '192.168.1.1' }, server: { ip: '10.0.0.5', mask: 24, gate: '10.0.0.1' }, pc3: { ip: '10.0.0.30', mask: 24, gate: '10.0.0.254' } }
  const names: Record<string, string> = { 'www.spi.lab': '10.0.0.5' }, router = ['192.168.1.1', '10.0.0.1']
  const valid = (ip = '') => /^(\d{1,3}\.){3}\d{1,3}$/.test(ip) && ip.split('.').every(part => Number(part) < 256)
  const number = (ip: string) => ip.split('.').reduce((total, part) => total * 256 + Number(part), 0)
  const same = (a: string, b: string, mask: number) => Math.floor(number(a) / 2 ** (32 - mask)) === Math.floor(number(b) / 2 ** (32 - mask))
  const dotted = (value: number) => [24, 16, 8, 0].map(shift => Math.floor(value / 2 ** shift) % 256).join('.')
  // The way a packet takes from one device, or the reason why it cannot go.
  const way = (from: string, ip: string): { hops: string[]; stop?: string } => {
    const host = hosts[from]
    if (host.ip === ip) return { hops: [ip] }
    const there = Object.values(hosts).filter(item => item.ip === ip).length + (router.includes(ip) ? 1 : 0)
    if (same(host.ip, ip, host.mask)) return there === 1 ? { hops: [ip] } : { hops: [], stop: there ? 'two devices use this address' : 'no device has this address' }
    if (!router.includes(host.gate) || !same(host.ip, host.gate, host.mask)) return { hops: [], stop: `${from} cannot reach its gateway ${host.gate}` }
    if (router.includes(ip)) return { hops: [ip] }
    const side = router.find(port => same(port, ip, 24))
    if (!side) return { hops: [host.gate], stop: 'the router has no route to this network' }
    return there === 1 ? { hops: [host.gate, ip] } : { hops: [host.gate], stop: 'no device has this address' }
  }
  return (line: string) => {
    const [cmd, a = '', b = '', c = '', d = ''] = line.trim().split(/\s+/)
    if (cmd === 'help') return 'show\nping FROM TO          ping pc1 server\ntrace FROM TO         trace pc1 www.spi.lab\nset PC IP MASK GATEWAY  set pc3 10.0.0.30 24 10.0.0.1\ndns NAME [IP]         dns www.spi.lab\nsubnet IP MASK        subnet 192.168.1.10 26'
    if (cmd === 'show') return [...Object.entries(hosts).map(([name, item]) => `${name.padEnd(7)} ${item.ip}/${item.mask}  gateway ${item.gate}`), `router  ${router.join('/24, ')}/24`, ...Object.entries(names).map(([name, ip]) => `dns     ${name} → ${ip}`)].join('\n')
    if (cmd === 'subnet') {
      const mask = Number(b)
      if (!valid(a) || !Number.isInteger(mask) || mask < 1 || mask > 30) return 'Use: subnet 192.168.1.10 26  (mask 1–30)'
      const size = 2 ** (32 - mask), first = Math.floor(number(a) / size) * size
      return `Network    ${dotted(first)}/${mask}\nMask       ${dotted(2 ** 32 - size)}\nHosts      ${dotted(first + 1)} – ${dotted(first + size - 2)}  (${size - 2})\nBroadcast  ${dotted(first + size - 1)}`
    }
    if (cmd === 'dns') { if (b) { if (!valid(b)) return `${b} is not an IP address`; names[a] = b; return `${a} → ${b}` } return names[a] ? `${a} → ${names[a]}` : `${a}: name not found` }
    if (cmd === 'set') { if (!hosts[a]) return `No device ${a}`; const mask = Number(c); if (!valid(b) || !valid(d) || !Number.isInteger(mask) || mask < 1 || mask > 30) return 'Use: set pc3 10.0.0.30 24 10.0.0.1'; hosts[a] = { ip: b, mask, gate: d }; return `${a} ${b}/${mask} gateway ${d}` }
    if (cmd === 'ping' || cmd === 'trace') {
      if (!hosts[a]) return `No device ${a}. Type show.`
      const ip = hosts[b]?.ip ?? names[b] ?? b
      if (!valid(ip)) return `${b}: name not found`
      const go = way(a, ip), owner = Object.keys(hosts).find(name => hosts[name].ip === ip)
      const back = go.stop || !owner ? null : way(owner, hosts[a].ip)
      if (cmd === 'trace') return [...go.hops.map((hop, i) => `${i + 1}  ${hop}`), go.stop ? `✗ ${go.stop}` : back?.stop ? `✗ the answer is lost: ${back.stop}` : '✓ arrived'].join('\n')
      return go.stop ? `Request to ${ip} failed: ${go.stop}` : back?.stop ? `Request timed out: the answer is lost, ${back.stop}` : `Reply from ${ip}: ok, ${go.hops.length} hop${go.hops.length > 1 ? 's' : ''}`
    }
    return `${cmd}: unknown command. Type help.`
  }
}

// ── A delivery pipeline ──
const pipeline = () => {
  let version = 1, live = 1, bug = false, built = 0, tested = 0, healthy = true
  const broken = new Set<number>(), past = [1], logs = ['v1 started']
  return (line: string) => {
    switch (line.trim()) {
      case 'help': return 'status  change  bug  fix  build  test  deploy  health  logs  rollback'
      case 'status': return `source v${version}${bug ? ' (has a bug)' : ''} · built ${built ? `v${built}` : '—'} · tested ${tested ? `v${tested}` : '—'} · live v${live}`
      case 'change': version++; return `Source is now v${version}`
      case 'bug': version++; bug = true; return `Source is now v${version}, with a bug on the payment page`
      case 'fix': if (!bug) return 'There is no bug to fix'; version++; bug = false; return `Source is now v${version}, bug fixed`
      case 'build': built = version; if (bug) broken.add(version); logs.push(`v${version} built`); return `✓ install\n✓ compile\n✓ image spi-app:v${version}`
      case 'test': if (built !== version) return `✗ v${version} is not built yet`; if (broken.has(built)) { logs.push(`v${built} tests failed`); return '✓ login\n✗ payment: expected 200, got 500\n1 of 2 tests failed' } tested = built; return '✓ login\n✓ payment\nAll tests passed'
      case 'deploy': if (!built) return '✗ Nothing is built'; if (built === live) return `v${live} is already live`; live = built; past.push(live); healthy = !broken.has(live); logs.push(`v${live} deployed${tested === live ? '' : ' WITHOUT passing tests'}`, healthy ? `v${live} healthy` : `v${live} ERROR 500 /payment`); return `v${live} is live${tested === live ? '' : '\n! This version did not pass the tests'}`
      case 'health': return healthy ? `v${live}: 200 OK` : `v${live}: 500 error on /payment`
      case 'logs': return logs.slice(-12).join('\n')
      case 'rollback': { if (past.length < 2) return 'There is no earlier version'; past.pop(); live = past[past.length - 1]; healthy = !broken.has(live); logs.push(`rolled back to v${live}`); return `v${live} is live again` }
      default: return `${line}: unknown command. Type help.`
    }
  }
}

const light = (hex: string) => { const [r, g, b] = [1, 3, 5].map(i => { const c = parseInt(hex.slice(i, i + 2), 16) / 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4 }); return 0.2126 * r + 0.7152 * g + 0.0722 * b }
const contrast = (a: string, b: string) => { const [x, y] = [light(a), light(b)].sort((m, n) => n - m); return (x + 0.05) / (y + 0.05) }

interface Job { name: string; arrive: number; burst: number }
const schedule = (jobs: Job[], method: string, quantum: number) => {
  const left = jobs.map(job => job.burst), end = jobs.map(() => 0), line: string[] = [], queue: number[] = [], seen = new Set<number>()
  let time = 0
  const arrive = () => jobs.forEach((job, i) => { if (!seen.has(i) && job.arrive <= time) { seen.add(i); queue.push(i) } })
  while (left.some(Boolean) && time < 2000) {
    arrive()
    if (!queue.length) { time = Math.min(...jobs.filter((_, i) => !seen.has(i)).map(job => job.arrive)); line.push('·'); continue }
    if (method === 'sjf') queue.sort((a, b) => left[a] - left[b] || a - b)
    const job = queue.shift()!, run = method === 'rr' ? Math.min(quantum, left[job]) : left[job]
    time += run
    left[job] -= run
    line.push(`${jobs[job].name}(${run})`)
    arrive()
    if (left[job]) queue.push(job); else end[job] = time
  }
  return { line, wait: jobs.map((job, i) => end[i] - job.arrive - job.burst), turn: jobs.map((job, i) => end[i] - job.arrive) }
}

// Two groups of points that overlap; the same numbers every time.
const points = (() => { let seed = 7; const next = () => (seed = seed * 16807 % 2147483647) / 2147483647; const bell = () => (next() + next() + next() + next() - 2) * 1.7; return Array.from({ length: 200 }, (_, i) => ({ x: (i % 2 ? 6 : 4) + bell(), y: (i % 2 ? 6.2 : 4) + bell(), kind: i % 2, odd: next() })) })()

export const it: Record<string, Tool> = {
  'LAB-02': { kind: 'web' },
  'LAB-08': { kind: 'algorithm' },
  'LAB-03': {
    kind: 'shell', prompt: '$', create: terminal, samples: ['help', 'ls -l', 'cat grades.csv | grep Dara', 'pwd'],
    about: ['ប្រព័ន្ធឯកសារក្លែងធ្វើក្នុង browser។ វាមិនមែនជា Linux ពិតទេ ហើយមិនអាចប៉ះឯកសារពិតបានទេ។', 'A simulated file system in your browser. It is not a real Linux and cannot touch real files.'],
    tasks: [['បង្កើតថតឈ្មោះ report ហើយចូលទៅក្នុងនោះ។', 'Make a folder called report and go into it.'], ['សរសេរ "Hello" ចូលឯកសារ a.txt ដោយប្រើ echo និង >។', 'Write "Hello" into a.txt with echo and >.'], ['ចម្លង grades.csv ចូលថត report។', 'Copy grades.csv into the report folder.'], ['រាប់ជួរនៃ grades.csv ដោយ wc។', 'Count the lines of grades.csv with wc.'], ['តម្រៀបឈ្មោះ ហើយរក «Sophea» ដោយប្រើ |។', 'Sort the names and find “Sophea” with |.']],
  },
  'LAB-09': {
    kind: 'shell', prompt: '>', create: api, samples: ['help', 'GET /students', 'POST /students {"name":"Srey","major":"AG"}', 'GET /students/99'],
    about: ['Server ក្លែងធ្វើក្នុង browser។ គ្មានសំណើណាមួយចេញទៅអ៊ីនធឺណិតទេ។', 'A mock server inside your browser. No request goes to the internet.'],
    tasks: [['យកបញ្ជីនិស្សិតទាំងអស់ រួចយកតែ major IT។', 'Get all students, then only the major IT.'], ['បង្កើតនិស្សិតថ្មី ហើយមើល status code។', 'Create a student and read the status code.'], ['ផ្ញើ POST ដោយគ្មាន major។ តើទទួលបាន code អ្វី?', 'Send a POST without major. Which code do you get?'], ['ផ្ញើ JSON ខុស។ តើ 400 និង 422 ខុសគ្នាដូចម្តេច?', 'Send broken JSON. What is the difference between 400 and 422?'], ['លុបនិស្សិតម្នាក់ រួចសាក GET គាត់ម្តងទៀត។', 'Delete a student, then try to GET them again.']],
  },
  'LAB-10': {
    kind: 'shell', prompt: '$', create: git, samples: ['help', 'git init', 'git status', 'git add .', 'git commit -m "First version"', 'git log'],
    about: ['Git ក្លែងធ្វើដែលមានពាក្យបញ្ជាសំខាន់ៗ។ គ្មានអ្វីត្រូវបានផ្ញើទៅ GitHub ទេ។', 'A simulated Git with the main commands. Nothing is sent to GitHub.'],
    tasks: [['បង្កើត repository ហើយ commit លើកដំបូង។', 'Make a repository and a first commit.'], ['បង្កើត branch ឈ្មោះ menu ហើយប្តូរទៅវា៖ git switch -c menu', 'Make a branch called menu and go to it: git switch -c menu'], ['កែឯកសារ៖ edit index.html <h1>Menu</h1> រួច commit។', 'Change a file: edit index.html <h1>Menu</h1>, then commit.'], ['ត្រឡប់ទៅ main កែជួរដដែលខុសពីមុន commit រួច merge menu។', 'Go back to main, change the same file differently, commit, then merge menu.'], ['ដោះស្រាយ conflict ដោយ edit, git add និង git commit។', 'Solve the conflict with edit, git add and git commit.']],
  },
  'LAB-11': {
    kind: 'shell', prompt: 'net>', create: network, samples: ['help', 'show', 'ping pc1 server', 'trace pc1 www.spi.lab', 'subnet 192.168.1.10 26'],
    about: ['បណ្តាញនិម្មិត៖ LAN ពីរភ្ជាប់ដោយ router មួយ។ គ្មានទិន្នន័យចេញទៅបណ្តាញពិតទេ។', 'A virtual network: two LANs joined by one router. Nothing leaves for a real network.'],
    tasks: [['ping pc2 និង server ពី pc1។ ហេតុអ្វីចំនួន hop ខុសគ្នា?', 'Ping pc2 and server from pc1. Why is the number of hops different?'], ['ping pc3 ពី pc1។ រកមូលហេតុដែលមិនដំណើរការ។', 'Ping pc3 from pc1. Find out why it fails.'], ['ជួសជុល pc3 ដោយពាក្យបញ្ជា set។', 'Repair pc3 with the set command.'], ['បន្ថែមឈ្មោះ DNS ថ្មី ហើយ trace ទៅវា។', 'Add a DNS name and trace to it.'], ['ប្រើ subnet ដើម្បីរកចំនួន host ក្នុង /26 និង /28។', 'Use subnet to find the number of hosts in /26 and /28.']],
  },
  'LAB-17': {
    kind: 'shell', prompt: 'ops>', create: pipeline, samples: ['help', 'status', 'change', 'build', 'test', 'deploy', 'health', 'rollback'],
    about: ['ខ្សែសង្វាក់ក្លែងធ្វើ។ វាមិន deploy អ្វីពិតទេ។', 'A simulated pipeline. Nothing is really deployed.'],
    tasks: [['ធ្វើ change, build, test និង deploy។', 'Run change, build, test and deploy.'], ['ដាក់ bug ហើយមើលថា test រកឃើញវាឬទេ។', 'Add a bug and see whether test finds it.'], ['deploy កំណែខូចដោយរំលង test រួចមើល health និង logs។', 'Deploy the broken version without test, then read health and logs.'], ['ធ្វើ rollback រួច fix ហើយ deploy ម្តងទៀតឱ្យត្រឹមត្រូវ។', 'Roll back, then fix it and deploy the right way.']],
  },
  'LAB-12': {
    kind: 'quiz',
    items: [
      { q: ['កំណត់ហេតុ៖\n10:01 login failed admin 203.0.113.9\n10:01 login failed admin 203.0.113.9\n10:02 login failed admin 203.0.113.9 (×200)\n10:05 login OK admin 203.0.113.9\nតើកើតអ្វីឡើង?', 'Log:\n10:01 login failed admin 203.0.113.9\n10:01 login failed admin 203.0.113.9\n10:02 login failed admin 203.0.113.9 (×200)\n10:05 login OK admin 203.0.113.9\nWhat happened?'], a: [
        { t: ['មានគេទាយពាក្យសម្ងាត់ ហើយទំនងជាចូលបាន', 'Someone guessed the password and probably got in'], ok: true, why: ['ការបរាជ័យរាប់រយដង រួចជោគជ័យពី IP ដដែល គឺ brute force។', 'Hundreds of failures and then a success from the same address is a brute-force attack.'] },
        { t: ['អ្នកគ្រប់គ្រងភ្លេចពាក្យសម្ងាត់', 'The administrator forgot the password'], why: ['មនុស្សមិនសាក 200 ដងក្នុង 4 នាទីទេ។', 'A person does not try 200 times in four minutes.'] }, { t: ['គ្មានអ្វីគួរឱ្យបារម្ភ', 'Nothing to worry about'], why: ['ការចូលបានជោគជ័យគឺបន្ទាន់។', 'The successful login makes this urgent.'] }] },
      { q: ['តើធ្វើអ្វីមុនគេចំពោះគណនីនោះ?', 'What do you do first with that account?'], a: [
        { t: ['បិទ session និងប្តូរពាក្យសម្ងាត់ រក្សាកំណត់ហេតុ ហើយរាយការណ៍', 'End its sessions, change the password, keep the logs and report it'], ok: true, why: ['បញ្ឈប់ការចូល ហើយរក្សាភស្តុតាង។', 'It stops the access and keeps the evidence.'] }, { t: ['លុបកំណត់ហេតុ', 'Delete the logs'], why: ['អ្នកបាត់បង់ភស្តុតាង។', 'You lose the evidence.'] }, { t: ['វាយប្រហារ IP នោះវិញ', 'Attack that address back'], why: ['ខុសច្បាប់ ហើយអាចប៉ះពាល់អ្នកគ្មានកំហុស។', 'It is illegal and may hit an innocent person.'] }] },
      { q: ['ពាក្យសម្ងាត់មួយណាល្អជាងគេ?', 'Which password is best?'], a: [
        { t: 'P@ssw0rd1', why: ['ការប្តូរអក្សរបែបនេះស្ថិតក្នុងបញ្ជីរបស់អ្នកវាយប្រហាររួចហើយ។', 'Such letter swaps are already in every attacker’s list.'] }, { t: 'river-lamp-goat-violin-42', ok: true, why: ['វែង និងចៃដន្យ។ ប្រើ password manager និង 2FA បន្ថែម។', 'Long and random. Add a password manager and two-factor login.'] }, { t: 'Dara2005', why: ['ឈ្មោះ និងឆ្នាំកំណើតងាយទាយ។', 'A name and a birth year are easy to guess.'] }] },
      { q: ['អ៊ីមែល៖ «គណនីអ្នកនឹងបិទក្នុង 1 ម៉ោង។ ចុច http://spi-login.example.net»', 'Email: “Your account closes in one hour. Click http://spi-login.example.net”'], a: [
        { t: ['កុំចុច។ បើកគេហទំព័រដោយខ្លួនឯង ហើយរាយការណ៍', 'Do not click. Open the site yourself and report it'], ok: true, why: ['ការបន្ទាន់ និងអាសយដ្ឋានចម្លែកជាសញ្ញា phishing។', 'Urgency and a strange address are signs of phishing.'] }, { t: ['ចុចលឿនៗ', 'Click quickly'], why: ['នេះជាអ្វីដែលអ្នកបោកចង់បាន។', 'This is what the attacker wants.'] }, { t: ['ផ្ញើពាក្យសម្ងាត់តបវិញ', 'Reply with the password'], why: ['គ្មានស្ថាប័នណាសុំពាក្យសម្ងាត់តាមអ៊ីមែលទេ។', 'No real institution asks for a password by email.'] }] },
      { q: ['ការកំណត់ server មួយណាត្រូវកែមុនគេ?', 'Which server setting must be fixed first?'], a: [
        { t: 'HTTPS: on', why: ['នេះត្រឹមត្រូវហើយ។', 'This one is right.'] }, { t: ['Database បើកដល់អ៊ីនធឺណិត ដោយគ្មានពាក្យសម្ងាត់', 'Database open to the internet without a password'], ok: true, why: ['នរណាក៏អាចអាន និងលុបទិន្នន័យបាន។', 'Anyone could read and delete the data.'] }, { t: 'Automatic updates: on', why: ['នេះជួយការពារ។', 'This helps to protect it.'] }] },
    ],
    reflect: ['សរសេររឿងបីដែលអ្នកនឹងកែលើគណនី ឬឧបករណ៍ផ្ទាល់ខ្លួនថ្ងៃនេះ។', 'Name three things you will change on your own accounts or devices today.'],
  },
  'LAB-13': {
    kind: 'code',
    about: ['Python ដំណើរការក្នុង browser ក្នុងប្រអប់ដាច់ដោយឡែក។ ទិន្នន័យខាងលើជាទិន្នន័យបង្កើត។', 'Python runs in an isolated box in your browser. The data above is made up.'],
    cells: [
      { l: ['ទិន្នន័យ', 'Data'], code: 'import pandas as pd\n\ndata = pd.DataFrame({\n    "name": ["Dara", "Sophea", "Vannak", "Srey", "Rithy", "Dara"],\n    "major": ["IT", "IT", "TUM", "ENG", "AG", "IT"],\n    "score": [88, 93, None, 95, 74, 88],\n})\nprint(data)' },
      { l: ['សម្អាតទិន្នន័យ', 'Clean the data'], code: '# Remove the repeated row and fill the missing score with the average\nclean = data.drop_duplicates().copy()\nclean["score"] = clean["score"].fillna(clean["score"].mean())\nprint(clean)' },
      { l: ['វិភាគ', 'Analyse'], code: 'print(clean["score"].describe().round(2))\nprint()\nprint(clean.groupby("major")["score"].mean().round(2))\n\n# A simple text chart\nfor _, row in clean.iterrows():\n    print(f\'{row["name"]:8}\', "#" * int(row["score"] // 5))' },
    ],
  },
  'LAB-15': {
    kind: 'code',
    about: ['កម្មវិធីខាងលើមានកំហុសពីរ។ អានតេស្តដែលបរាជ័យ ហើយកែ function រហូតដល់តេស្តទាំងអស់ជាប់។', 'The program has two mistakes. Read the failing tests and repair the function until every test passes.'],
    cells: [
      { l: ['កម្មវិធី', 'Program'], code: 'def grade(score):\n    """90 and more: A, 80: B, 65: C, 50: D, less: F. Outside 0-100 is an error."""\n    if score > 90:\n        return "A"\n    if score >= 80:\n        return "B"\n    if score >= 65:\n        return "C"\n    if score >= 50:\n        return "D"\n    return "F"' },
      { l: ['តេស្ត', 'Tests'], code: 'import sys\nimport unittest\n\nclass GradeTest(unittest.TestCase):\n    def test_limits(self):\n        for score, letter in [(100, "A"), (90, "A"), (89, "B"), (65, "C"), (50, "D"), (49, "F")]:\n            with self.subTest(score=score):\n                self.assertEqual(grade(score), letter)\n\n    def test_impossible_scores(self):\n        for score in (-1, 101):\n            with self.subTest(score=score):\n                self.assertRaises(ValueError, grade, score)\n\nsuite = unittest.defaultTestLoader.loadTestsFromTestCase(GradeTest)\nunittest.TextTestRunner(stream=sys.stdout, verbosity=2).run(suite)' },
    ],
  },
  'LAB-14': {
    kind: 'model',
    about: ['ម៉ូឌែល k-nearest neighbours ពិត លើ 200 ចំណុចបង្កើត៖ ចំណុចថ្មីទទួលក្រុមតាមអ្នកជិតខាងភាគច្រើន។ ភាពត្រឹមត្រូវវាស់លើទិន្នន័យតេស្តដែលម៉ូឌែលមិនធ្លាប់ឃើញ។', 'A real k-nearest-neighbours model on 200 made-up points: a new point gets the group of most of its neighbours. Accuracy is measured on test data the model has not seen.'],
    inputs: [{ id: 'k', l: ['ចំនួនអ្នកជិតខាង k', 'Neighbours k'], value: 5, min: 1, max: 61, step: 2 }, { id: 'train', l: ['ទិន្នន័យសម្រាប់រៀន', 'Data used for training'], unit: '%', value: 70, min: 10, max: 90, step: 5 }, { id: 'noise', l: ['ស្លាកខុសក្នុងទិន្នន័យរៀន', 'Wrong labels in the training data'], unit: '%', value: 0, min: 0, max: 45, step: 5 }],
    run: v => {
      const cut = Math.round(points.length * v.train / 100), test = points.slice(cut)
      const train = points.slice(0, cut).map(point => ({ ...point, kind: point.odd < v.noise / 100 ? 1 - point.kind : point.kind }))
      const guess = (point: typeof points[number], k: number) => { const near = train.map(item => ({ far: (item.x - point.x) ** 2 + (item.y - point.y) ** 2, kind: item.kind })).sort((a, b) => a.far - b.far).slice(0, k); return sum(near, item => item.kind) * 2 > near.length ? 1 : 0 }
      const score = (list: typeof points, k: number) => list.filter(point => guess(point, k) === point.kind).length / list.length * 100
      const k = Math.min(v.k, cut), made = test.map(point => [point.kind, guess(point, k)]), count = (a: number, b: number) => made.filter(([real, said]) => real === a && said === b).length
      const ks = [1, 3, 5, 9, 15, 25, 41, 61].filter(n => n <= cut)
      return {
        rows: [{ l: ['ត្រឹមត្រូវលើទិន្នន័យតេស្ត', 'Correct on test data'], v: `${round(score(test, k))}%` }, { l: ['ត្រឹមត្រូវលើទិន្នន័យរៀន', 'Correct on training data'], v: `${round(score(train, k))}%` }, { l: ['A ទាយជា A / B', 'A predicted as A / B'], v: `${count(0, 0)} / ${count(0, 1)}` }, { l: ['B ទាយជា A / B', 'B predicted as A / B'], v: `${count(1, 0)} / ${count(1, 1)}` }],
        chart: { x: ks, xl: 'k', yl: ['ត្រឹមត្រូវលើតេស្ត %', 'Correct on test %'], lines: [{ l: ['តេស្ត', 'Test'], y: ks.map(n => score(test, n)) }, { l: ['រៀន', 'Training'], y: ks.map(n => score(train, n)) }] },
        note: ['ពេល k = 1 ម៉ូឌែលចាំទិន្នន័យរៀនបាន 100% តែមិនមានន័យថាល្អលើទិន្នន័យថ្មីទេ (overfitting)។', 'With k = 1 the model remembers its training data perfectly, which does not mean it is good on new data (overfitting).'],
      }
    },
  },
  'LAB-16': {
    kind: 'sheet',
    fields: [{ id: 'goal', l: ['អ្នកប្រើ និងគោលបំណង', 'User and goal'] }, { id: 'size', l: ['ទំហំអក្សរ (px)', 'Text size (px)'], type: 'number', value: 16, min: 8 }, { id: 'text', l: ['ពណ៌អក្សរ', 'Text colour'], type: 'color', value: '#6b7280' }, { id: 'back', l: ['ពណ៌ផ្ទៃ', 'Background'], type: 'color', value: '#ffffff' }, { id: 'button', l: ['ពណ៌ប៊ូតុង', 'Button colour'], type: 'color', value: '#60a5fa' }, { id: 'label', l: ['ពណ៌អក្សរប៊ូតុង', 'Button text'], type: 'color', value: '#ffffff' }],
    tables: [{ id: 'screen', l: ['ផ្ទាំងអេក្រង់ (wireframe ជាពាក្យ)', 'Screens (a wireframe in words)'], cols: [{ id: 'name', l: ['ផ្ទាំង', 'Screen'] }, { id: 'parts', l: ['មានអ្វីខ្លះ ពីលើចុះក្រោម', 'What is on it, top to bottom'] }, { id: 'next', l: ['ចុចហើយទៅណា', 'Where a tap leads'] }], rows: [{ name: 'Home', parts: 'Logo, search, course list', next: 'Course' }, { name: 'Course', parts: 'Title, progress, Continue button', next: '' }] }],
    checks: [['ប៊ូតុងយ៉ាងតិច 44×44 px។', 'Buttons are at least 44×44 px.'], ['គ្រប់ប្រអប់បញ្ចូលមានឈ្មោះ។', 'Every input has a label.'], ['អាចប្រើដោយក្តារចុចតែម្យ៉ាង។', 'It can be used with the keyboard alone.'], ['មានសារពេលទទេ កំពុងផ្ទុក និងមានកំហុស។', 'There is a message for empty, loading and error.']],
    total: s => {
      const text = contrast(s.f.text, s.f.back), button = contrast(s.f.label, s.f.button)
      return { rows: [{ l: ['កម្រិតពណ៌អក្សរ (យ៉ាងតិច 4.5)', 'Text contrast (at least 4.5)'], v: `${text.toFixed(2)} : 1`, tone: text >= 4.5 ? 'ok' : 'bad' }, { l: ['កម្រិតពណ៌ប៊ូតុង (យ៉ាងតិច 4.5)', 'Button contrast (at least 4.5)'], v: `${button.toFixed(2)} : 1`, tone: button >= 4.5 ? 'ok' : 'bad' }, { l: ['ទំហំអក្សរ (ណែនាំ 16)', 'Text size (16 advised)'], v: `${s.f.size}px`, tone: num(s.f.size) >= 16 ? 'ok' : 'bad' }, { l: ['ផ្ទាំងដែលគ្មានផ្លូវបន្ត', 'Screens that lead nowhere'], v: s.t.screen.filter((row: any) => row.name && !row.next).length }], note: ['4.5 : 1 គឺជាកម្រិត WCAG AA សម្រាប់អក្សរធម្មតា។', '4.5 : 1 is the WCAG AA level for normal text.'] }
    },
  },
  'LAB-18': {
    kind: 'sheet',
    brief: ['OS៖ ប្រៀបធៀបរបៀបដែល CPU ជ្រើស process។ IoT៖ បើកស្នប់ពេលសំណើមទាប ហើយបិទពេលខ្ពស់ ដោយមានគម្លាតកុំឱ្យបើកបិទញឹកញាប់។ ទិន្នន័យទាំងអស់ជានិម្មិត។', 'OS: compare how a CPU chooses its next process. IoT: a pump switches on when moisture is low and off when it is high, with a gap so it does not switch all the time. All data is virtual.'],
    fields: [{ id: 'method', l: ['របៀបរៀបចំ CPU', 'CPU scheduling'], value: 'fcfs', options: [['fcfs', ['មកមុនបានមុន (FCFS)', 'First come, first served']], ['sjf', ['ខ្លីជាងគេមុន (SJF)', 'Shortest job first']], ['rr', ['វេនគ្នា (Round Robin)', 'Round Robin']]] }, { id: 'quantum', l: ['ពេលក្នុងមួយវេន', 'Time per turn'], type: 'number', value: 2, min: 1 }, { id: 'on', l: ['បើកស្នប់ពេលសំណើមក្រោម %', 'Pump on below %'], type: 'number', value: 35, min: 0 }, { id: 'off', l: ['បិទស្នប់ពេលសំណើមលើ %', 'Pump off above %'], type: 'number', value: 50, min: 0 }],
    tables: [{ id: 'job', l: ['Process', 'Processes'], cols: [{ id: 'name', l: ['ឈ្មោះ', 'Name'] }, { id: 'arrive', l: ['មកដល់', 'Arrives'], type: 'number' }, { id: 'burst', l: ['ពេលត្រូវការ', 'Time needed'], type: 'number', min: 1 }], rows: [{ name: 'P1', arrive: 0, burst: 8 }, { name: 'P2', arrive: 1, burst: 4 }, { name: 'P3', arrive: 2, burst: 2 }] }, { id: 'read', l: ['ឧបករណ៍វាស់សំណើម', 'Moisture sensor'], cols: [{ id: 'time', l: ['ម៉ោង', 'Time'] }, { id: 'value', l: ['សំណើម %', 'Moisture %'], type: 'number' }], rows: [60, 48, 36, 33, 41, 49, 52, 45].map((value, i) => ({ time: `${String(6 + i * 2).padStart(2, '0')}:00`, value })) }],
    total: s => {
      const jobs = s.t.job.map((row: any) => ({ name: row.name || '?', arrive: Math.min(500, Math.max(0, Math.round(num(row.arrive)))), burst: Math.min(100, Math.max(1, Math.round(num(row.burst)))) }))
      const plan = schedule(jobs, s.f.method, Math.max(1, Math.round(num(s.f.quantum)))), mean = (list: number[]) => (list.length ? round(sum(list, n => n) / list.length, 2) : 0)
      let pump = false, turns = 0
      const states = s.t.read.map((row: any) => { const next = num(row.value) < num(s.f.on) ? true : num(row.value) > num(s.f.off) ? false : pump; if (next !== pump) turns++; pump = next; return `${row.time} ${pump ? 'ON' : 'off'}` })
      return { rows: [{ l: ['លំដាប់ CPU', 'CPU order'], v: plan.line.join(' ') || '—' }, { l: ['រង់ចាំមធ្យម', 'Average wait'], v: mean(plan.wait) }, { l: ['ពេលសរុបមធ្យម', 'Average turnaround'], v: mean(plan.turn) }, { l: ['ស្នប់', 'Pump'], v: states.join(' · ') }, { l: ['ចំនួនដងបើក/បិទ', 'Times switched'], v: turns, tone: num(s.f.on) < num(s.f.off) ? 'ok' : 'bad' }] as { l: L; v: string | number; tone?: 'ok' | 'bad' }[] }
    },
  },
}
