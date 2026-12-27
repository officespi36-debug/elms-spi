import { hash } from './hash'
import type { Cmd } from './linux'
import { newRepo, type Blob, type Commit, type Repo, type Tree } from './repo'
import { baseOf, parentOf, type Host, type World } from './world'

const same = (a?: Blob, b?: Blob) => (!a || !b ? a === b : a.c === b.c && !!a.x === !!b.x)
const tip = (r: Repo) => r.loose ?? r.branches[r.head]
const treeOf = (r: Repo, id?: string): Tree => (id && r.commits[id]?.tree) || {}
const both = (...trees: Tree[]) => [...new Set(trees.flatMap(t => Object.keys(t)))].sort()
const history = (r: Repo, id?: string) => {
  const list: string[] = []
  const queue = id ? [id] : []
  while (queue.length) { const at = queue.shift()!; if (!list.includes(at) && r.commits[at]) { list.push(at); queue.push(...r.commits[at].from) } }
  return list.sort((a, b) => r.commits[b].at - r.commits[a].at || list.indexOf(a) - list.indexOf(b))
}
const split = (text: string) => (text === '' ? [] : text.replace(/\n$/, '').split('\n'))
const join = (rows: string[]) => (rows.length ? `${rows.join('\n')}\n` : '')

const showDiff = (name: string, a?: Blob, b?: Blob) => {
  const x = split(a?.c ?? '')
  const y = split(b?.c ?? '')
  const len = Array.from({ length: x.length + 1 }, () => new Array<number>(y.length + 1).fill(0))
  for (let i = x.length - 1; i >= 0; i--) for (let j = y.length - 1; j >= 0; j--) len[i][j] = x[i] === y[j] ? len[i + 1][j + 1] + 1 : Math.max(len[i + 1][j], len[i][j + 1])
  const rows: string[] = []
  for (let i = 0, j = 0; i < x.length || j < y.length;) {
    if (i < x.length && j < y.length && x[i] === y[j]) { rows.push(` ${x[i]}`); i++; j++ } else if (i < x.length && (j >= y.length || len[i + 1][j] >= len[i][j + 1])) rows.push(`\x1b[31m-${x[i++]}\x1b[0m`)
    else rows.push(`\x1b[32m+${y[j++]}\x1b[0m`)
  }
  return `diff --git a/${name} b/${name}\n${a ? '' : 'new file\n'}${b ? '' : 'deleted file\n'}--- ${a ? `a/${name}` : '/dev/null'}\n+++ ${b ? `b/${name}` : '/dev/null'}\n@@ -${x.length ? 1 : 0},${x.length} +${y.length ? 1 : 0},${y.length} @@\n${rows.join('\n')}\n`
}
/** Joins two changes of one text, or returns the text with conflict marks. */
const blend = (base: string, ours: string, theirs: string, name: string): { text: string; clash: boolean } => {
  const [b, o, t] = [split(base), split(ours), split(theirs)]
  const span = (now: string[]) => {
    let s = 0
    while (s < b.length && s < now.length && b[s] === now[s]) s++
    let e = 0
    while (e < b.length - s && e < now.length - s && b[b.length - 1 - e] === now[now.length - 1 - e]) e++
    return { from: s, to: b.length - e, rows: now.slice(s, now.length - e) }
  }
  const [p, q] = [span(o), span(t)]
  if (p.to <= q.from && (p.from !== q.from || p.to !== q.to)) return { text: join([...b.slice(0, p.from), ...p.rows, ...b.slice(p.to, q.from), ...q.rows, ...b.slice(q.to)]), clash: false }
  if (q.to <= p.from && (p.from !== q.from || p.to !== q.to)) return { text: join([...b.slice(0, q.from), ...q.rows, ...b.slice(q.to, p.from), ...p.rows, ...b.slice(p.to)]), clash: false }
  const from = Math.min(p.from, q.from)
  const to = Math.max(p.to, q.to)
  const part = (now: string[], s: { from: number; to: number; rows: string[] }) => [...b.slice(from, s.from), ...s.rows, ...b.slice(s.to, to)]
  return { text: join([...b.slice(0, from), '<<<<<<< HEAD', ...part(o, p), '=======', ...part(t, q), `>>>>>>> ${name}`, ...b.slice(to)]), clash: true }
}

class GitError extends Error {}
const idOf = (host: Host, root: string) => host.files[`${root === '/' ? '' : root}/.git/id`]?.c?.trim() ?? ''
export const repoAt = (host: Host, root: string) => host.repos![idOf(host, root)]
export const repoRoot = (host: Host, cwd: string) => {
  for (let at = cwd; ; at = parentOf(at)) {
    if (host.repos?.[idOf(host, at)]) return at
    if (at === '/') return null
  }
}

/** Runs a git command. "pushed" is called after a push, so that a pipeline can start. */
export const git = async (c: Cmd, pushed: (world: World, url: string, branch: string) => Promise<string>): Promise<number> => {
  const { host } = c
  const world = c.s.world
  host.repos ??= {}
  world.remotes ??= {}
  const home = host.users[c.user].home
  const args = [...c.args]
  const verb = args.shift() ?? ''
  const out = (text: string) => c.out(`${text}\n`)
  const flag = (...names: string[]) => names.some(n => { const at = args.indexOf(n); if (at < 0) return false; args.splice(at, 1); return true })
  const value = (...names: string[]) => { for (const n of names) { const at = args.findIndex(a => a === n || a.startsWith(`${n}=`)); if (at >= 0) { const [row] = args.splice(at, 1); return row.includes('=') && row.startsWith('--') ? row.split(/=(.*)/s)[1] : args.splice(at, 1)[0] ?? '' } } return null }
  const setting = (key: string) => {
    const [section, name] = key.split('.')
    let inside = false
    for (const row of (host.files[`${home}/.gitconfig`]?.c ?? '').split('\n')) {
      if (row.startsWith('[')) inside = row === `[${section}]`
      const m = inside && row.match(/^\s*(\w+)\s*=\s*(.*)$/)
      if (m && m[1] === name) return m[2]
    }
    return ''
  }

  const register = (at: string, repo: Repo) => {
    // Forget repositories whose folder is gone.
    for (const [id, old] of Object.entries(host.repos!)) if (idOf(host, old.at) !== id) delete host.repos![id]
    const id = hash(`${at} ${Date.now()} ${Math.random()}`).slice(0, 12)
    repo.at = at
    host.repos![id] = repo
    host.files[`${at}/.git/id`] = { c: `${id}\n`, m: 0o444, o: c.user, g: c.user }
    return repo
  }
  const abs = (path: string) => c.path(path)
  let root = ''
  let r = newRepo()
  const rel = (path: string) => { const full = abs(path); if (full !== root && !full.startsWith(`${root}/`)) throw new GitError(`fatal: ${path}: '${path}' is outside repository at '${root}'`); return full.slice(root.length + 1) }
  const work = (all = false): Tree => {
    const rules = split(host.files[`${root}/.gitignore`]?.c ?? '').map(l => l.trim()).filter(l => l && !l.startsWith('#'))
    const hidden = (path: string) => rules.some(rule => {
      const plain = rule.replace(/^\/|\/$/g, '')
      const test = new RegExp(`^${plain.replace(/[.+^${}()|\\]/g, '\\$&').replace(/\*/g, '[^/]*').replace(/\?/g, '.')}$`)
      const parts = path.split('/')
      return parts.some((part, i) => (test.test(part) || test.test(parts.slice(0, i + 1).join('/'))) && (!rule.endsWith('/') || i < parts.length - 1))
    })
    const tree: Tree = {}
    for (const [path, node] of Object.entries(host.files)) {
      if (node.d || !path.startsWith(`${root}/`) || path.startsWith(`${root}/.git/`)) continue
      const name = path.slice(root.length + 1)
      if (all || r.index[name] || !hidden(name)) tree[name] = { c: node.c ?? '', ...(node.m & 0o100 ? { x: 1 as const } : {}) }
    }
    return tree
  }
  const place = (from: Tree, to: Tree, only?: string[]) => {
    for (const name of only ?? both(from, to)) {
      if (only ? false : same(from[name], to[name])) continue
      const path = `${root}/${name}`
      if (to[name]) {
        const need: string[] = []
        for (let up = parentOf(path); !host.files[up]; up = parentOf(up)) need.unshift(up)
        need.forEach(up => { host.files[up] = { d: 1, m: 0o755, o: c.user, g: c.user } })
        host.files[path] = { c: to[name].c, m: to[name].x ? 0o755 : 0o644, o: c.user, g: c.user }
      } else {
        delete host.files[path]
        for (let up = parentOf(path); up !== root && !Object.keys(host.files).some(p => p.startsWith(`${up}/`)); up = parentOf(up)) delete host.files[up]
      }
    }
  }
  const find = (name: string): string => {
    const m = name.match(/^(.*?)((?:[~^]\d*)*)$/)!
    let id: string | undefined = m[1] === 'HEAD' || m[1] === '' ? tip(r) : r.branches[m[1]] ?? r.tags[m[1]] ?? r.seen[m[1]] ?? (m[1].length >= 4 ? Object.keys(r.commits).find(k => k.startsWith(m[1])) : undefined)
    for (const step of m[2].match(/[~^]\d*/g) ?? []) for (let n = Number(step.slice(1) || 1); n > 0; n--) id = id && r.commits[id]?.from[0]
    if (!id) throw new GitError(`fatal: ambiguous argument '${name}': unknown revision or path not in the working tree.`)
    return id
  }
  const author = () => {
    const [name, email] = [setting('user.name'), setting('user.email')]
    if (!name || !email) throw new GitError('Author identity unknown\n\n*** Please tell me who you are.\n\nRun\n\n  git config --global user.email "you@example.com"\n  git config --global user.name "Your Name"')
    return `${name} <${email}>`
  }
  const commit = (msg: string, tree: Tree, from: string[]) => {
    const last = Math.max(0, ...Object.values(r.commits).map(row => row.at))
    const row: Commit = { msg, who: author(), at: Math.max(Date.now(), last + 1), from, tree: { ...tree } }
    const id = hash(JSON.stringify(row))
    r.commits[id] = row
    if (r.loose) r.loose = id
    else r.branches[r.head] = id
    return id
  }
  const here = () => (r.loose ? `HEAD detached at ${r.loose.slice(0, 7)}` : r.head)
  const moveTo = (id: string | undefined, why: string) => {
    const [now, then, disk] = [treeOf(r, tip(r)), treeOf(r, id), work(true)]
    const risk = both(now, then).filter(n => !same(now[n], then[n]) && (!same(disk[n], now[n]) || !same(r.index[n], now[n])))
    if (risk.length) throw new GitError(`error: Your local changes to the following files would be overwritten by ${why}:\n${risk.map(n => `\t${n}`).join('\n')}\nPlease commit your changes or stash them before you ${why === 'merge' ? 'merge' : 'switch branches'}.\nAborting`)
    place(now, then)
    for (const n of both(now, then)) if (!same(now[n], then[n])) then[n] ? r.index[n] = then[n] : delete r.index[n]
  }
  const merge = (name: string, id: string): number => {
    const mine = tip(r)
    if (!mine) { moveTo(id, 'merge'); r.branches[r.head] = id; return 0 }
    const [ours, theirs] = [history(r, mine), history(r, id)]
    if (ours.includes(id)) { out('Already up to date.'); return 0 }
    const base = theirs.find(k => ours.includes(k))
    if (base === mine) {
      moveTo(id, 'merge')
      if (r.loose) r.loose = id
      else r.branches[r.head] = id
      out(`Updating ${mine.slice(0, 7)}..${id.slice(0, 7)}\nFast-forward`)
      stat(treeOf(r, mine), treeOf(r, id))
      return 0
    }
    if (!base) throw new GitError('fatal: refusing to merge unrelated histories')
    const [b, o, t] = [treeOf(r, base), treeOf(r, mine), treeOf(r, id)]
    const disk = work(true)
    if (both(o, r.index, disk).some(n => o[n] && (!same(disk[n], o[n]) || !same(r.index[n], o[n])))) throw new GitError('error: Your local changes would be overwritten by merge.\nPlease commit your changes or stash them before you merge.\nAborting')
    const result: Tree = {}
    const clash: string[] = []
    for (const n of both(b, o, t)) {
      if (same(o[n], t[n]) || same(b[n], t[n])) { if (o[n]) result[n] = o[n] } else if (same(b[n], o[n])) { if (t[n]) result[n] = t[n] } else if (!o[n] || !t[n]) { result[n] = o[n] ?? t[n]; clash.push(n); out(`CONFLICT (modify/delete): ${n} was deleted on one side and changed on the other.`) } else {
        const mix = blend(b[n]?.c ?? '', o[n].c, t[n].c, name)
        result[n] = { ...o[n], c: mix.text }
        out(`Auto-merging ${n}`)
        if (mix.clash) { clash.push(n); out(`CONFLICT (content): Merge conflict in ${n}`) }
      }
    }
    place(o, result)
    r.index = { ...result }
    if (clash.length) {
      for (const n of clash) o[n] ? r.index[n] = o[n] : delete r.index[n]
      r.conflicts = clash
      r.merging = id
      c.io.write('Automatic merge failed; fix conflicts and then commit the result.\n', true)
      return 1
    }
    commit(`Merge branch '${name}'`, result, [mine, id])
    out("Merge made by the 'ort' strategy.")
    stat(o, result)
    return 0
  }
  const stat = (a: Tree, b: Tree) => {
    const rows = both(a, b).filter(n => !same(a[n], b[n]))
    rows.forEach(n => out(` ${n} | ${a[n] ? b[n] ? 'changed' : 'deleted' : 'new'}`))
    out(` ${rows.length} file${rows.length === 1 ? '' : 's'} changed`)
  }
  const remote = (name: string) => {
    const url = r.remotes[name]
    if (!url) throw new GitError(`fatal: '${name}' does not appear to be a git repository\nfatal: Could not read from remote repository.`)
    const far = world.remotes![url]
    if (!far) throw new GitError(`fatal: repository '${url}' not found`)
    return { url, far }
  }
  const fetch = (name: string) => {
    const { url, far } = remote(name)
    const news = Object.entries(far.branches).filter(([b, id]) => r.seen[`${name}/${b}`] !== id)
    for (const id of Object.values(far.branches)) for (const k of history(far, id)) r.commits[k] ??= far.commits[k]
    if (news.length) out(`From ${url}`)
    for (const [b, id] of news) { out(` ${r.seen[`${name}/${b}`] ? `  ${r.seen[`${name}/${b}`].slice(0, 7)}..${id.slice(0, 7)}` : '* [new branch]     '} ${b} -> ${name}/${b}`); r.seen[`${name}/${b}`] = id }
  }

  const run = async (): Promise<number> => {
    if (!verb || verb === 'help' || verb === '--help') { out('git init | clone URL | status | add FILE | commit -m "TEXT" | log --oneline\ngit diff | restore FILE | reset | revert COMMIT | stash | tag NAME\ngit branch | switch -c NAME | merge NAME\ngit remote add origin URL | push -u origin main | pull | fetch'); return 0 }
    if (verb === '--version' || verb === 'version') { out('git version 2 (SPILMS simulator)'); return 0 }
    if (verb === 'config') {
      flag('--global', '--local')
      if (flag('--list', '-l')) { c.out(['user.name', 'user.email', 'init.defaultBranch'].filter(setting).map(k => `${k}=${setting(k)}\n`).join('')); return 0 }
      const [key, text] = args
      if (!/^\w+\.\w+$/.test(key ?? '')) throw new GitError('usage: git config --global user.name "Your Name"')
      if (text === undefined) { if (!setting(key)) return 1; out(setting(key)); return 0 }
      const [section, name] = key.split('.')
      const rows = split(host.files[`${home}/.gitconfig`]?.c ?? '')
      let at = rows.indexOf(`[${section}]`)
      if (at < 0) at = rows.push(`[${section}]`) - 1
      let end = at + 1
      while (end < rows.length && !rows[end].startsWith('[')) end++
      const old = rows.findIndex((l, i) => i > at && i < end && l.trim().startsWith(`${name} `))
      old < 0 ? rows.splice(end, 0, `\t${name} = ${text}`) : rows[old] = `\t${name} = ${text}`
      host.files[`${home}/.gitconfig`] = { c: join(rows), m: 0o644, o: c.user, g: c.user }
      return 0
    }
    if (verb === 'init') {
      const branch = value('-b', '--initial-branch') ?? (setting('init.defaultBranch') || 'main')
      const at = abs(args[0] ?? '.')
      if (!host.files[at]) c.make(at)
      if (host.repos![idOf(host, at)]) { out(`Reinitialized existing Git repository in ${at}/.git/`); return 0 }
      c.make(`${at}/.git`)
      register(at, { ...newRepo(), head: branch })
      out(`Initialized empty Git repository in ${at}/.git/`)
      return 0
    }
    if (verb === 'clone') {
      const [url, to] = args
      const far = world.remotes![url ?? '']
      if (!far) throw new GitError(url ? `fatal: repository '${url}' not found` : 'fatal: You must specify a repository to clone.')
      const at = abs(to ?? baseOf(url).replace(/\.git$/, ''))
      if (host.files[at]) throw new GitError(`fatal: destination path '${to ?? baseOf(at)}' already exists and is not an empty directory.`)
      c.make(at)
      c.make(`${at}/.git`)
      out(`Cloning into '${baseOf(at)}'...`)
      root = at
      r = register(at, { ...newRepo(), head: far.head, remotes: { origin: url }, commits: { ...far.commits }, seen: Object.fromEntries(Object.entries(far.branches).map(([b, id]) => [`origin/${b}`, id])) })
      if (far.branches[far.head]) { r.branches[far.head] = far.branches[far.head]; r.up[far.head] = `origin/${far.head}`; r.index = { ...treeOf(r, tip(r)) }; place({}, r.index) } else out('warning: You appear to have cloned an empty repository.')
      return 0
    }

    const at = repoRoot(host, c.s.place.cwd)
    if (at === null) throw new GitError('fatal: not a git repository (or any of the parent directories): .git')
    root = at
    r = host.repos![idOf(host, at)]
    // A copied folder is a repository of its own.
    if (r.at !== at && host.files[`${r.at}/.git/id`]?.c === host.files[`${at}/.git/id`].c) r = register(at, JSON.parse(JSON.stringify(r)) as Repo)
    r.at = at
    const now = treeOf(r, tip(r))
    const states = () => {
      const disk = work()
      return {
        disk,
        staged: both(now, r.index).filter(n => !same(now[n], r.index[n]) && !r.conflicts.includes(n)),
        changed: Object.keys(r.index).filter(n => !same(r.index[n], disk[n]) && !r.conflicts.includes(n)).sort(),
        fresh: Object.keys(disk).filter(n => !r.index[n] && !r.conflicts.includes(n)).sort(),
      }
    }
    const pick = (names: string[], from: Tree) => names.flatMap(name => {
      const path = rel(name)
      const hits = Object.keys(from).filter(n => path === '' || n === path || n.startsWith(`${path}/`))
      if (!hits.length && path !== '') throw new GitError(`fatal: pathspec '${name}' did not match any files`)
      return hits
    })

    if (verb === 'status') {
      const { staged, changed, fresh } = states()
      if (flag('-s', '--short', '--porcelain')) {
        for (const n of both(...[staged, changed, fresh].map(l => Object.fromEntries(l.map(k => [k, { c: '' }]))))) out(fresh.includes(n) ? `?? ${n}` : `${staged.includes(n) ? now[n] ? r.index[n] ? 'M' : 'D' : 'A' : ' '}${changed.includes(n) ? 'M' : ' '} ${n}`)
        return 0
      }
      out(r.loose ? here() : `On branch ${r.head}`)
      const up = r.up[r.head]
      if (up && r.seen[up] && tip(r)) {
        const [mine, theirs] = [history(r, tip(r)), history(r, r.seen[up])]
        const [ahead, behind] = [mine.filter(k => !theirs.includes(k)).length, theirs.filter(k => !mine.includes(k)).length]
        out(ahead && behind ? `Your branch and '${up}' have diverged (${ahead} and ${behind} commits).` : ahead ? `Your branch is ahead of '${up}' by ${ahead} commit${ahead > 1 ? 's' : ''}.\n  (use "git push" to publish your local commits)` : behind ? `Your branch is behind '${up}' by ${behind} commit${behind > 1 ? 's' : ''}.\n  (use "git pull" to update your local branch)` : `Your branch is up to date with '${up}'.`)
      }
      if (!tip(r)) out('\nNo commits yet')
      if (r.conflicts.length) out(`\nUnmerged paths:\n  (use "git add <file>..." to mark resolution)\n${r.conflicts.map(n => `\x1b[31m\tboth modified:   ${n}\x1b[0m`).join('\n')}`)
      else if (r.merging) out('\nAll conflicts fixed but you are still merging.\n  (use "git commit" to conclude merge)')
      if (staged.length) out(`\nChanges to be committed:\n  (use "git restore --staged <file>..." to unstage)\n${staged.map(n => `\x1b[32m\t${now[n] ? r.index[n] ? 'modified:   ' : 'deleted:    ' : 'new file:   '}${n}\x1b[0m`).join('\n')}`)
      if (changed.length) out(`\nChanges not staged for commit:\n  (use "git add <file>..." to update what will be committed)\n${changed.map(n => `\x1b[31m\t${host.files[`${root}/${n}`] ? 'modified:   ' : 'deleted:    '}${n}\x1b[0m`).join('\n')}`)
      if (fresh.length) out(`\nUntracked files:\n  (use "git add <file>..." to include in what will be committed)\n${fresh.map(n => `\x1b[31m\t${n}\x1b[0m`).join('\n')}`)
      if (!staged.length && !changed.length && !fresh.length && !r.conflicts.length && !r.merging) out('nothing to commit, working tree clean')
      return 0
    }
    if (verb === 'add') {
      const all = flag('-A', '--all')
      if (!args.length && !all) throw new GitError("Nothing specified, nothing added.\nhint: Maybe you wanted to say 'git add .'?")
      const disk = work()
      for (const n of pick(all ? ['/'].map(() => root) : args, { ...r.index, ...disk })) { disk[n] ? r.index[n] = disk[n] : delete r.index[n]; r.conflicts = r.conflicts.filter(k => k !== n) }
      return 0
    }
    if (verb === 'rm') {
      const keep = flag('--cached')
      flag('-r', '-f')
      for (const n of pick(args, r.index)) { delete r.index[n]; if (!keep) place({}, {}, [n]); out(`rm '${n}'`) }
      return 0
    }
    if (verb === 'commit') {
      const text: string[] = []
      if (args.some(a => /^-a?m$/.test(a)) || args.some(a => a.startsWith('--message'))) {
        if (args.includes('-am')) { args[args.indexOf('-am')] = '-m'; args.push('-a') }
        for (let m = value('-m', '--message'); m !== null; m = value('-m', '--message')) text.push(m)
      }
      const amend = flag('--amend')
      const keep = flag('--no-edit')
      if (flag('-a', '--all')) { const disk = work(); for (const n of Object.keys(r.index)) disk[n] ? r.index[n] = disk[n] : delete r.index[n] }
      if (r.conflicts.length) throw new GitError(`error: Committing is not possible because you have unmerged files.\n${r.conflicts.map(n => `U\t${n}`).join('\n')}\nhint: Fix them up, then use 'git add <file>'.`)
      const last = tip(r)
      if (amend && !last) throw new GitError('fatal: You have nothing to amend.')
      const changed = both(now, r.index).some(n => !same(now[n], r.index[n]))
      if (!changed && !r.merging && !amend) { const { changed: more, fresh } = states(); out(`On branch ${r.head}`); c.io.write(more.length ? 'no changes added to commit (use "git add")\n' : fresh.length ? 'nothing added to commit but untracked files present (use "git add" to track)\n' : 'nothing to commit, working tree clean\n', true); return 1 }
      const msg = text.join('\n\n') || (amend && keep ? r.commits[last!].msg : r.merging ? 'Merge branch' : '')
      if (!msg.trim()) throw new GitError('error: write the message with -m, for example: git commit -m "Add home page"')
      const id = commit(msg, r.index, amend ? r.commits[last!].from : [...(last ? [last] : []), ...(r.merging ? [r.merging] : [])])
      delete r.merging
      const base = treeOf(r, r.commits[id].from[0])
      const count = both(base, r.index).filter(n => !same(base[n], r.index[n])).length
      out(`[${here()}${r.commits[id].from.length ? '' : ' (root-commit)'} ${id.slice(0, 7)}] ${msg.split('\n')[0]}\n ${count} file${count === 1 ? '' : 's'} changed`)
      return 0
    }
    if (verb === 'log' || verb === 'show') {
      const names = (id: string) => [...(tip(r) === id ? [r.loose ? 'HEAD' : `HEAD -> ${r.head}`] : []), ...Object.entries(r.branches).filter(([b, k]) => k === id && (b !== r.head || r.loose)).map(([b]) => b), ...Object.entries(r.tags).filter(([, k]) => k === id).map(([b]) => `tag: ${b}`), ...Object.entries(r.seen).filter(([, k]) => k === id).map(([b]) => b)]
      const long = (id: string) => { const k = r.commits[id]; const l = names(id); out(`\x1b[33mcommit ${id}\x1b[0m${l.length ? ` (${l.join(', ')})` : ''}${k.from.length > 1 ? `\nMerge: ${k.from.map(f => f.slice(0, 7)).join(' ')}` : ''}\nAuthor: ${k.who}\nDate:   ${new Date(k.at).toString().replace(/ GMT.*/, '')}\n\n${k.msg.split('\n').map(l => `    ${l}`).join('\n')}\n`) }
      if (verb === 'show') {
        const id = find(args.find(a => !a.startsWith('-')) ?? 'HEAD')
        long(id)
        const base = treeOf(r, r.commits[id].from[0])
        for (const n of both(base, r.commits[id].tree)) if (!same(base[n], r.commits[id].tree[n])) c.out(showDiff(n, base[n], r.commits[id].tree[n]))
        return 0
      }
      if (!tip(r)) throw new GitError(`fatal: your current branch '${r.head}' does not have any commits yet`)
      const line = flag('--oneline')
      const graph = flag('--graph')
      const all = flag('--all')
      flag('--decorate')
      const short = args.find(a => /^-\d+$/.test(a))
      const n = Number(value('-n') ?? short?.slice(1) ?? 0)
      const which = args.find(a => !a.startsWith('-'))
      const starts = all ? [...Object.values(r.branches), ...Object.values(r.seen), tip(r)!] : [which ? find(which) : tip(r)!]
      let list = [...new Set(starts.flatMap(id => history(r, id)))].sort((a, b) => r.commits[b].at - r.commits[a].at)
      if (n) list = list.slice(0, n)
      const main = new Set<string>()
      for (let id: string | undefined = tip(r); id; id = r.commits[id]?.from[0]) main.add(id)
      for (const id of list) {
        const l = names(id)
        if (line || graph) out(`${graph ? main.has(id) ? r.commits[id].from.length > 1 ? '*   ' : '* ' : '| * ' : ''}\x1b[33m${id.slice(0, 7)}\x1b[0m${l.length ? ` (${l.join(', ')})` : ''} ${r.commits[id].msg.split('\n')[0]}`)
        else long(id)
      }
      return 0
    }
    if (verb === 'diff') {
      const staged = flag('--staged', '--cached')
      const refs = args.filter(a => !a.startsWith('-')).flatMap(a => (a.includes('..') ? a.split(/\.{2,3}/) : [a])).filter(a => { try { find(a); return true } catch { return false } })
      const paths = args.filter(a => !a.startsWith('-') && !a.includes('..') && !refs.includes(a)).map(rel)
      const [a, b] = refs.length > 1 ? [treeOf(r, find(refs[0])), treeOf(r, find(refs[1]))] : staged ? [now, r.index] : [refs.length ? treeOf(r, find(refs[0])) : r.index, work()]
      for (const n of staged || refs.length > 1 ? both(a, b) : Object.keys(a).sort()) if (!same(a[n], b[n]) && (!paths.length || paths.some(p => n === p || n.startsWith(`${p}/`)))) c.out(showDiff(n, a[n], b[n]))
      return 0
    }
    if (verb === 'branch') {
      if (flag('--show-current')) { out(r.loose ? '' : r.head); return 0 }
      const kill = flag('-D') ? 2 : flag('-d', '--delete') ? 1 : 0
      const rename = flag('-m', '-M')
      const all = flag('-a', '--all')
      const far = flag('-r')
      flag('-v', '-vv', '--list')
      if (rename) {
        const [from, to] = args.length > 1 ? args : [r.head, args[0]]
        if (!to) throw new GitError('fatal: branch name required')
        if (r.branches[from]) { r.branches[to] = r.branches[from]; if (to !== from) delete r.branches[from] }
        if (r.up[from] && to !== from) { r.up[to] = r.up[from]; delete r.up[from] }
        if (r.head === from) r.head = to
        return 0
      }
      if (kill) {
        for (const b of args) {
          if (!r.branches[b]) throw new GitError(`error: branch '${b}' not found.`)
          if (b === r.head && !r.loose) throw new GitError(`error: Cannot delete branch '${b}' checked out at '${root}'`)
          if (kill === 1 && !history(r, tip(r)).includes(r.branches[b])) throw new GitError(`error: The branch '${b}' is not fully merged.\nIf you are sure you want to delete it, run 'git branch -D ${b}'.`)
          out(`Deleted branch ${b} (was ${r.branches[b].slice(0, 7)}).`)
          delete r.branches[b]
        }
        return 0
      }
      if (args[0]) { newBranch(args[0], args[1]); return 0 }
      if (!far) for (const b of Object.keys(r.branches).sort()) out(b === r.head && !r.loose ? `* \x1b[32m${b}\x1b[0m` : `  ${b}`)
      if (all || far) for (const b of Object.keys(r.seen).sort()) out(`  \x1b[31mremotes/${b}\x1b[0m`)
      return 0
    }
    function newBranch(name: string, from?: string) {
      if (!/^[\w][\w./-]*$/.test(name) || name === 'HEAD') throw new GitError(`fatal: '${name}' is not a valid branch name`)
      if (r.branches[name]) throw new GitError(`fatal: a branch named '${name}' already exists`)
      r.branches[name] = find(from ?? 'HEAD')
    }
    if (verb === 'switch' || verb === 'checkout') {
      if (verb === 'checkout' && args.includes('--')) return restore(args.slice(args.indexOf('--') + 1), args[0] !== '--' ? args[0] : null, false)
      const fresh = flag('-c', '-b')
      const loose = flag('--detach')
      const name = args[0] === '-' ? '' : args[0]
      if (!name) throw new GitError('fatal: missing branch name')
      if (r.merging) throw new GitError('fatal: cannot switch branch while merging')
      if (fresh) {
        if (!tip(r)) { r.head = name; out(`Switched to a new branch '${name}'`); return 0 }
        newBranch(name)
        if (args[1]) { moveTo(find(args[1]), 'checkout'); r.branches[name] = find(args[1]) }
      } else if (!r.branches[name]) {
        if (r.seen[`origin/${name}`]) { moveTo(r.seen[`origin/${name}`], 'checkout'); r.branches[name] = r.seen[`origin/${name}`]; r.up[name] = `origin/${name}`; out(`branch '${name}' set up to track 'origin/${name}'.`) } else if (verb === 'checkout' && r.index[rel(name)]) return restore(args, null, false)
        else if (verb === 'checkout' || loose) {
          let id = ''
          try { id = find(name) } catch { throw new GitError(`error: pathspec '${name}' did not match any file(s) known to git`) }
          moveTo(id, 'checkout')
          r.loose = id
          out(`HEAD is now at ${id.slice(0, 7)} ${r.commits[id].msg.split('\n')[0]}`)
          return 0
        } else throw new GitError(`fatal: invalid reference: ${name}\nhint: To make a new branch: git switch -c ${name}`)
      } else if (name === r.head && !r.loose) { out(`Already on '${name}'`); return 0 } else moveTo(r.branches[name], 'checkout')
      delete r.loose
      r.head = name
      out(`Switched to ${fresh ? 'a new ' : ''}branch '${name}'`)
      return 0
    }
    function restore(names: string[], from: string | null, staged: boolean) {
      if (!names.length) throw new GitError('fatal: you must specify path(s) to restore')
      const source = from ? treeOf(r, find(from)) : staged ? now : r.index
      for (const n of pick(names, { ...source, ...(staged ? r.index : {}) })) staged ? source[n] ? r.index[n] = source[n] : delete r.index[n] : place({}, source, [n])
      return 0
    }
    if (verb === 'restore') { const staged = flag('--staged', '-S'); const from = value('--source', '-s'); return restore(args, from, staged) }
    if (verb === 'reset') {
      const how = flag('--hard') ? 'hard' : flag('--soft') ? 'soft' : (flag('--mixed'), 'mixed')
      let id = tip(r)
      try { id = find(args[0] ?? 'HEAD') } catch (error) { if (!args[0] || how !== 'mixed') { if (args[0]) throw error } else return restore(args, null, true) }
      if (args.length > 1) return restore(args.slice(1), args[0], true)
      const then = treeOf(r, id)
      if (how === 'hard') place({ ...now, ...r.index, ...Object.fromEntries(Object.entries(work(true)).filter(([n]) => now[n] || r.index[n])) }, then)
      if (how !== 'soft') r.index = { ...then }
      if (how === 'hard' || how === 'mixed') { delete r.merging; r.conflicts = [] }
      if (id) r.loose ? r.loose = id : r.branches[r.head] = id
      if (how === 'hard' && id) out(`HEAD is now at ${id.slice(0, 7)} ${r.commits[id].msg.split('\n')[0]}`)
      return 0
    }
    if (verb === 'revert') {
      flag('--no-edit')
      const id = find(args[0] ?? '')
      const [after, before] = [treeOf(r, id), treeOf(r, r.commits[id].from[0])]
      const next = { ...now }
      for (const n of both(before, after)) {
        if (same(before[n], after[n])) continue
        const mix = same(now[n], after[n]) ? null : blend(after[n]?.c ?? '', now[n]?.c ?? '', before[n]?.c ?? '', 'revert')
        if (mix?.clash) throw new GitError(`error: could not revert ${id.slice(0, 7)}: later commits changed the same lines of ${n}`)
        if (mix) next[n] = { ...now[n], c: mix.text }
        else if (before[n]) next[n] = before[n]
        else delete next[n]
      }
      const { staged, changed } = states()
      if (staged.length || changed.length) throw new GitError('error: your local changes would be overwritten by revert.\nhint: commit your changes or stash them to proceed.')
      place(now, next)
      r.index = { ...next }
      const made = commit(`Revert "${r.commits[id].msg.split('\n')[0]}"\n\nThis reverts commit ${id}.`, next, [tip(r)!])
      out(`[${here()} ${made.slice(0, 7)}] Revert "${r.commits[id].msg.split('\n')[0]}"`)
      return 0
    }
    if (verb === 'merge') {
      if (flag('--abort')) { if (!r.merging) throw new GitError('fatal: There is no merge to abort (MERGE_HEAD missing).'); place(work(true), { ...work(true), ...now }); r.index = { ...now }; r.conflicts = []; delete r.merging; return 0 }
      flag('--no-edit', '--no-ff')
      if (r.merging) throw new GitError('error: Merging is not possible because you have unmerged files.')
      if (!args[0]) throw new GitError('fatal: No branch named')
      return merge(args[0], find(args[0]))
    }
    if (verb === 'tag') {
      const kill = flag('-d')
      flag('-a')
      value('-m')
      if (!args[0]) { Object.keys(r.tags).sort().forEach(out); return 0 }
      if (kill) { if (!r.tags[args[0]]) throw new GitError(`error: tag '${args[0]}' not found.`); delete r.tags[args[0]]; return 0 }
      if (r.tags[args[0]]) throw new GitError(`fatal: tag '${args[0]}' already exists`)
      r.tags[args[0]] = find(args[1] ?? 'HEAD')
      return 0
    }
    if (verb === 'stash') {
      const what = args.shift() ?? 'push'
      if (what === 'list') { r.stash.forEach((row, i) => out(`stash@{${i}}: ${row.msg}`)); return 0 }
      if (what === 'pop' || what === 'apply') {
        const row = r.stash[0]
        if (!row) throw new GitError('No stash entries found.')
        const { changed, staged } = states()
        if (changed.length || staged.length) throw new GitError('error: Your local changes would be overwritten by merge.\nPlease commit your changes or stash them.')
        place(now, { ...now, ...row.tree })
        for (const n of Object.keys(row.index)) if (!now[n]) r.index[n] = row.index[n]
        if (what === 'pop') r.stash.shift()
        out(`On branch ${r.head}\n${what === 'pop' ? 'Dropped stash@{0}' : 'Applied stash@{0}'}`)
        return 0
      }
      if (what === 'drop') { if (!r.stash.shift()) throw new GitError('No stash entries found.'); return 0 }
      const { disk, changed, staged } = states()
      const names = [...new Set([...changed, ...staged])]
      if (!names.length) { out('No local changes to save'); return 0 }
      r.stash.unshift({ msg: `WIP on ${r.head}: ${tip(r)?.slice(0, 7)} ${r.commits[tip(r) ?? '']?.msg.split('\n')[0] ?? ''}`, tree: Object.fromEntries(names.filter(n => disk[n]).map(n => [n, disk[n]])), index: Object.fromEntries(names.filter(n => r.index[n]).map(n => [n, r.index[n]])) })
      place({}, now, names)
      r.index = { ...now }
      out(`Saved working directory and index state ${r.stash[0].msg}`)
      return 0
    }
    if (verb === 'remote') {
      const what = args.shift()
      if (what === 'add') { if (r.remotes[args[0]]) throw new GitError(`error: remote ${args[0]} already exists.`); if (!args[1]) throw new GitError('usage: git remote add origin URL'); r.remotes[args[0]] = args[1]; return 0 }
      if (what === 'set-url') { if (!r.remotes[args[0]]) throw new GitError(`error: No such remote '${args[0]}'`); r.remotes[args[0]] = args[1]; return 0 }
      if (what === 'remove' || what === 'rm') { delete r.remotes[args[0]]; for (const k of Object.keys(r.seen)) if (k.startsWith(`${args[0]}/`)) delete r.seen[k]; return 0 }
      for (const [n, url] of Object.entries(r.remotes)) out(what === '-v' ? `${n}\t${url} (fetch)\n${n}\t${url} (push)` : n)
      return 0
    }
    if (verb === 'fetch') { fetch(args.find(a => !a.startsWith('-')) ?? 'origin'); return 0 }
    if (verb === 'pull') {
      flag('--no-rebase', '--ff-only', '--no-edit')
      if (args.includes('--rebase')) throw new GitError('the simulator pulls by merging only: git pull')
      const name = args[0] ?? 'origin'
      fetch(name)
      const from = args[1] ? `${name}/${args[1]}` : r.up[r.head]
      if (!from) throw new GitError(`There is no tracking information for the current branch.\n\n    git pull origin ${r.head}`)
      if (!r.seen[from]) throw new GitError(`fatal: couldn't find remote ref ${from.split('/').slice(1).join('/')}`)
      return merge(from, r.seen[from])
    }
    if (verb === 'push') {
      const set = flag('-u', '--set-upstream')
      const force = flag('-f', '--force', '--force-with-lease')
      const kill = flag('--delete', '-d')
      flag('--tags')
      const name = args[0] ?? r.up[r.head]?.split('/')[0]
      if (!name || (!args[1] && !r.up[r.head] && !set)) throw new GitError(Object.keys(r.remotes).length ? `fatal: The current branch ${r.head} has no upstream branch.\nTo push the current branch and set the remote as upstream, use\n\n    git push --set-upstream origin ${r.head}` : 'fatal: No configured push destination.\nAdd one with: git remote add origin URL')
      const { url, far } = remote(name)
      const branch = args[1] ?? r.head
      if (kill) { delete far.branches[branch]; delete r.seen[`${name}/${branch}`]; out(`To ${url}\n - [deleted]         ${branch}`); return 0 }
      const id = r.branches[branch]
      if (!id) throw new GitError(`error: src refspec ${branch} does not match any\nerror: failed to push some refs to '${url}'`)
      const old = far.branches[branch]
      if (old === id) out('Everything up-to-date')
      else {
        if (old && !history(r, id).includes(old) && !force) throw new GitError(`To ${url}\n ! [rejected]        ${branch} -> ${branch} (fetch first)\nerror: failed to push some refs to '${url}'\nhint: Updates were rejected because the remote contains work that you do not\nhint: have locally. Use 'git pull' before pushing again.`)
        for (const k of history(r, id)) far.commits[k] = r.commits[k]
        far.branches[branch] = id
        if (!far.branches[far.head]) far.head = branch
        r.seen[`${name}/${branch}`] = id
        out(`To ${url}\n ${old ? `  ${old.slice(0, 7)}..${id.slice(0, 7)}` : '* [new branch]     '} ${branch} -> ${branch}`)
      }
      if (set) { r.up[branch] = `${name}/${branch}`; out(`branch '${branch}' set up to track '${name}/${branch}'.`) }
      if (old !== id) c.out(await pushed(world, url, branch))
      return 0
    }
    throw new GitError(['rebase', 'cherry-pick', 'blame', 'bisect', 'submodule', 'worktree', 'reflog'].includes(verb) ? `git ${verb}: a real git command, but this simulator does not have it. Type git help.` : `git: '${verb}' is not a git command. See 'git help'.`)
  }
  try { return await run() } catch (error) {
    if (!(error instanceof GitError)) throw error
    c.io.write(`${error.message}\n`, true)
    return 1
  }
}
