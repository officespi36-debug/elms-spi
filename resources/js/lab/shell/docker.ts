import { load } from 'js-yaml'
import type { Cmd } from './linux'
import { BoxError, filesOf, full, HUB, missingEnv, newDocker, pageOf, pulled, runInside, type Container, type Image } from './boxes'
import { hash } from './hash'
import { parentOf } from './world'

const pairs = (list: string[]) => Object.fromEntries(list.map(row => { const [k, v] = row.split(/=(.*)/s); return [k, v ?? ''] }))

export const docker = async (c: Cmd): Promise<number> => {
  const { host } = c
  const d = host.docker ??= newDocker()
  const args = [...c.args]
  const verb = args.shift() ?? ''
  const out = (text: string) => c.out(`${text}\n`)
  const table = (rows: string[][]) => { const wide = rows[0].map((_, i) => Math.max(...rows.map(r => r[i].length)) + 3); rows.forEach(r => out(r.map((x, i) => (i === r.length - 1 ? x : x.padEnd(wide[i]))).join(''))) }
  const flag = (...names: string[]) => names.some(n => { const at = args.indexOf(n); if (at < 0) return false; args.splice(at, 1); return true })
  const find = (name = '') => {
    const hit = d.containers[name] ? name : Object.keys(d.containers).find(k => name.length > 2 && d.containers[k].id.startsWith(name))
    if (!hit) throw new BoxError(`Error response from daemon: No such container: ${name}`)
    return hit
  }
  const getImage = async (ref: string) => {
    const name = full(ref)
    if (d.images[name]) return name
    out(`Unable to find image '${name}' locally`)
    return pull(ref)
  }
  const pull = async (ref: string) => {
    const name = full(ref)
    const image = pulled(ref)
    if (!image) throw new BoxError(`Error response from daemon: ${Object.hasOwn(HUB, ref.split(':')[0]) ? `manifest for ${name} not found: manifest unknown` : `pull access denied for ${ref.split(':')[0]}, repository does not exist or may require 'docker login'`}\n(This simulator has: ${Object.keys(HUB).join(', ')})`, 125)
    out(`${name.split(':')[1]}: Pulling from library/${name.split(':')[0]}`)
    await c.io.wait(500)
    d.images[name] = image
    out(`Status: Downloaded newer image for ${name}`)
    return name
  }
  const portUser = (port: string, but = '') => Object.entries(d.containers).find(([n, k]) => n !== but && k.running && k.ports[port])?.[0] ?? Object.entries(host.services).find(([, s]) => s.active && String(s.port) === port)?.[0]
  const start = (name: string) => {
    const box = d.containers[name]
    const taken = Object.keys(box.ports).find(p => portUser(p, name))
    if (taken) throw new BoxError(`Error response from daemon: driver failed programming external connectivity on endpoint ${name}: Bind for 0.0.0.0:${taken} failed: port is already allocated`, 125)
    const image = d.images[box.image]
    const problem = missingEnv(image.base, { ...image.env, ...box.env })
    box.running = !problem && !!image.port
    box.code = problem ? 1 : 0
    box.log += problem ?? (image.port ? `${image.base.split(':')[0]}: ready, listening on port ${image.port}\n` : '')
  }
  const create = (name: string, image: string, more: Partial<Container>) => {
    if (d.containers[name]) throw new BoxError(`docker: Error response from daemon: Conflict. The container name "/${name}" is already in use. You have to remove (or rename) that container.`, 125)
    if (more.net && !d.networks.includes(more.net)) throw new BoxError(`docker: Error response from daemon: network ${more.net} not found.`, 125)
    for (const from of Object.values(more.mounts ?? {})) if (!from.startsWith('/')) d.volumes[from] ??= {}
    // A new named volume starts with what the image has at that place.
    for (const [to, from] of Object.entries(more.mounts ?? {})) if (!from.startsWith('/') && !Object.keys(d.volumes[from]).length) for (const [p, text] of Object.entries(d.images[image].files)) if (p.startsWith(`${to}/`)) d.volumes[from][p.slice(to.length)] = text
    d.containers[name] = { id: hash(`${name} ${Date.now()}`).slice(0, 12), image, running: false, ports: {}, env: {}, mounts: {}, net: 'bridge', log: '', code: 0, ...more }
  }
  const program = (name: string, words: string[]) => {
    const box = d.containers[name]
    const image = d.images[box.image]
    return runInside({
      id: box.id, dir: image.dir, env: { ...image.env, ...box.env }, files: filesOf(host, box), web: image.web,
      // Names work between containers of the same network, but not on the default one.
      host: other => { const far = d.containers[other] ?? Object.values(d.containers).find(k => k.service === other && k.net === box.net); return far?.running && far.net === box.net && box.net !== 'bridge' ? { up: !!d.images[far.image]?.port, page: pageOf(d.images[far.image]?.web, filesOf(host, far), '/') } : null },
    }, words, c.out, `docker exec ${name}`)
  }
  const mount = (row: string, from = c.s.place.cwd): [string, string] => {
    const [a, b] = row.split(':')
    if (!b?.startsWith('/')) throw new BoxError(`docker: invalid volume '${row}'. Write it as FROM:/PATH/IN/CONTAINER`, 125)
    if (/^[\w][\w.-]*$/.test(a)) return [b, a]
    return [b, c.path(a.startsWith('/') || a.startsWith('~') ? a : `${from}/${a}`)]
  }
  const publish = (row: string): [string, number] => {
    const m = row.match(/^(?:[\d.]+:)?(\d+):(\d+)(?:\/tcp)?$/)
    if (!m) throw new BoxError(`docker: invalid port '${row}'. Write it as HOST:CONTAINER, for example 8080:80`, 125)
    return [m[1], Number(m[2])]
  }

  const run = async (): Promise<number> => {
    if (['container', 'image'].includes(verb)) { const rest = args.shift() ?? 'ls'; return docker({ ...c, args: [verb === 'image' ? ({ ls: 'images', rm: 'rmi' } as Record<string, string>)[rest] ?? rest : rest === 'ls' ? 'ps' : rest, ...args] }) }
    switch (verb) {
      case '': case 'help': case '--help':
        out('docker pull IMAGE | images | rmi IMAGE | build -t NAME .\ndocker run -d --name web -p 8080:80 nginx\ndocker ps -a | stop | start | rm -f NAME | logs NAME\ndocker exec NAME ls / | inspect NAME\ndocker network create NAME | volume create NAME\ndocker compose up -d | down | ps')
        return 0
      case '--version': case 'version': out('Docker (SPILMS simulator)'); return 0
      case 'pull': if (!args[0]) throw new BoxError('"docker pull" requires exactly 1 argument.'); await pull(args[0]); return 0
      case 'images': table([['REPOSITORY', 'TAG', 'IMAGE ID'], ...Object.entries(d.images).map(([n, i]) => [n.slice(0, n.lastIndexOf(':')), n.slice(n.lastIndexOf(':') + 1), i.id])]); return 0
      case 'tag': { const from = d.images[full(args[0] ?? '')]; if (!from || !args[1]) throw new BoxError(`Error response from daemon: No such image: ${args[0] ?? ''}`); d.images[full(args[1])] = from; return 0 }
      case 'rmi':
        for (const ref of args.filter(a => a !== '-f')) {
          const name = d.images[full(ref)] ? full(ref) : Object.keys(d.images).find(k => d.images[k].id === ref)
          if (!name) throw new BoxError(`Error response from daemon: No such image: ${full(ref)}`)
          const user = Object.entries(d.containers).find(([, k]) => k.image === name)
          if (user) throw new BoxError(`Error response from daemon: conflict: unable to remove repository reference "${ref}" - container ${user[0]} is using it`)
          delete d.images[name]
          out(`Untagged: ${name}`)
        }
        return 0
      case 'run': {
        const box: Partial<Container> = { ports: {}, env: {}, mounts: {} }
        let name = ''
        let quiet = false
        let remove = false
        while (args[0]?.startsWith('-')) {
          const [key, eq] = args.shift()!.split(/=(.*)/s)
          const next = () => eq ?? args.shift() ?? ''
          if (key === '-d' || key === '--detach') quiet = true
          else if (key === '--rm') remove = true
          else if (/^-(it|ti|i|t)$/.test(key)) continue
          else if (key === '--name') name = next()
          else if (key === '-p' || key === '--publish') { const [h, k] = publish(next()); box.ports![h] = k } else if (key === '-e' || key === '--env') Object.assign(box.env!, pairs([next()]))
          else if (key === '-v' || key === '--volume') { const [to, from] = mount(next()); box.mounts![to] = from } else if (key === '--network' || key === '--net') box.net = next()
          else if (key === '--restart') next()
          else throw new BoxError(`unknown flag: ${key}\nSee 'docker help'.`, 125)
        }
        const ref = args.shift()
        if (!ref) throw new BoxError('"docker run" requires at least 1 argument.\nUsage: docker run [OPTIONS] IMAGE')
        name ||= `${full(ref).split(':')[0].replace(/\W+/g, '_')}_${Object.keys(d.containers).length + 1}`
        const image = await getImage(ref)
        create(name, image, box)
        if (args.length) { try { return program(name, args) } finally { if (remove) delete d.containers[name] } }
        start(name)
        const made = d.containers[name]
        if (d.images[image].base.startsWith('hello-world')) { made.log = '\nHello from Docker!\nThis message shows that your installation appears to be working correctly.\n'; if (!quiet) c.out(made.log) }
        if (quiet) out(hash(made.id) + made.id)
        else if (made.running) { out(made.log.trimEnd()); out('(The container keeps running. Use -d to start one in the background.)') } else if (made.code) { c.io.write(made.log, true); if (remove) delete d.containers[name]; return 1 }
        if (remove && !made.running) delete d.containers[name]
        return 0
      }
      case 'ps': {
        const all = flag('-a', '--all')
        table([['CONTAINER ID', 'IMAGE', 'STATUS', 'PORTS', 'NAMES'], ...Object.entries(d.containers).filter(([, k]) => all || k.running).map(([n, k]) => [k.id, k.image.replace(/:latest$/, ''), k.running ? 'Up' : `Exited (${k.code})`, Object.entries(k.ports).map(([a, b]) => `0.0.0.0:${a}->${b}/tcp`).join(', '), n])])
        return 0
      }
      case 'stop': case 'start': case 'restart':
        if (!args[0]) throw new BoxError(`"docker ${verb}" requires at least 1 argument.`)
        for (const a of args) { const n = find(a); if (verb !== 'start') d.containers[n].running = false; if (verb !== 'stop') start(n); out(a) }
        return 0
      case 'rm': {
        const force = flag('-f', '--force')
        if (!args[0]) throw new BoxError('"docker rm" requires at least 1 argument.')
        for (const a of args) { const n = find(a); if (d.containers[n].running && !force) throw new BoxError(`Error response from daemon: cannot remove container "/${n}": container is running: stop the container before removing or force remove`); delete d.containers[n]; out(a) }
        return 0
      }
      case 'logs': flag('-f'); c.out(d.containers[find(args[0])].log); return 0
      case 'exec': {
        while (args[0]?.startsWith('-')) args.shift()
        const n = find(args.shift())
        if (!d.containers[n].running) throw new BoxError(`Error response from daemon: container ${n} is not running`)
        if (!args.length) throw new BoxError('"docker exec" requires at least 2 arguments.')
        return program(n, args)
      }
      case 'inspect': { const n = find(args[0]); const k = d.containers[n]; out(JSON.stringify([{ Name: `/${n}`, Id: k.id, State: { Running: k.running, ExitCode: k.code }, Config: { Image: k.image, Env: Object.entries(k.env).map(([a, b]) => `${a}=${b}`) }, Mounts: Object.entries(k.mounts).map(([to, from]) => ({ Source: from, Destination: to })), NetworkSettings: { Ports: k.ports, Networks: [k.net] } }], null, 2)); return 0 }
      case 'network': case 'volume': {
        const what = args.shift()
        const names = args.filter(a => !a.startsWith('-'))
        const list = verb === 'network' ? d.networks : Object.keys(d.volumes)
        if (what === 'ls') { table([[verb === 'network' ? 'NETWORK NAME' : 'VOLUME NAME'], ...list.map(n => [n])]); return 0 }
        if (what === 'create') { for (const n of names) { if (verb === 'network' && list.includes(n)) throw new BoxError(`Error response from daemon: network with name ${n} already exists`); verb === 'network' ? d.networks.push(n) : d.volumes[n] ??= {}; out(n) } return 0 }
        if (what === 'rm') { for (const n of names) { if (!list.includes(n)) throw new BoxError(`Error response from daemon: no such ${verb}: ${n}`); if (Object.values(d.containers).some(k => (verb === 'network' ? k.net === n : Object.values(k.mounts).includes(n)))) throw new BoxError(`Error response from daemon: ${verb} ${n} is in use`); verb === 'network' ? d.networks = d.networks.filter(k => k !== n) : delete d.volumes[n]; out(n) } return 0 }
        if (what === 'connect') { if (!list.includes(names[0])) throw new BoxError(`Error response from daemon: network ${names[0]} not found`); d.containers[find(names[1])].net = names[0]; return 0 }
        throw new BoxError(`usage: docker ${verb} ls | create NAME | rm NAME`)
      }
      case 'build': {
        const at = args.findIndex(a => a === '-t' || a === '--tag')
        const ref = at >= 0 ? args.splice(at, 2)[1] : ''
        const fileAt = args.indexOf('-f')
        const file = fileAt >= 0 ? args.splice(fileAt, 2)[1] : null
        if (!args[0]) throw new BoxError('"docker build" requires exactly 1 argument: the folder. Do not forget the dot: docker build -t NAME .')
        const dir = c.path(args[0])
        const text = host.files[file ? c.path(file) : `${dir}/Dockerfile`]?.c
        if (text === undefined) throw new BoxError('ERROR: failed to read dockerfile: open Dockerfile: no such file or directory')
        const image = await fromDockerfile(text, dir)
        const name = full(ref || image.id)
        d.images[name] = image
        out(`Successfully tagged ${name}`)
        return 0
      }
      case 'compose': return compose()
      default: throw new BoxError(`docker: '${verb}' is not a docker command.\nSee 'docker help'`)
    }
  }
  const fromDockerfile = async (text: string, dir: string): Promise<Image> => {
    const rows = text.replace(/\\\r?\n/g, ' ').split('\n').map(l => l.trim()).filter(l => l && !l.startsWith('#'))
    let image: Image | null = null
    for (const [i, row] of rows.entries()) {
      const [, key, rest] = row.match(/^(\S+)\s*(.*)$/)!
      const word = key.toUpperCase()
      out(`Step ${i + 1}/${rows.length} : ${row}`)
      await c.io.wait(120)
      if (word === 'FROM') { const name = d.images[full(rest)] ? full(rest) : await pull(rest); image = JSON.parse(JSON.stringify(d.images[name])) as Image; continue }
      if (!image) throw new BoxError('ERROR: no build stage in current context: a Dockerfile starts with FROM')
      const target = (p: string) => (p.startsWith('/') ? p : `${image!.dir === '/' ? '' : image!.dir}/${p.replace(/^\.\/?/, '')}`)
      if (word === 'WORKDIR') image.dir = target(rest).replace(/(.)\/$/, '$1')
      else if (word === 'COPY' || word === 'ADD') {
        const names = rest.startsWith('[') ? JSON.parse(rest) as string[] : rest.split(/\s+/).filter(a => !a.startsWith('--'))
        const to = names.pop()
        if (!to || !names.length) throw new BoxError(`ERROR: ${word} requires at least two arguments`)
        for (const n of names) {
          const from = c.path(`${dir}/${n}`)
          const hits = Object.entries(host.files).filter(([p, f]) => !f.d && (p === from || p.startsWith(`${from}/`)) && !p.includes('/.git/'))
          if (!host.files[from] || (from !== dir && !from.startsWith(`${dir}/`))) throw new BoxError(`ERROR: failed to compute cache key: "/${n}": not found`)
          for (const [p, f] of hits) image.files[p === from ? /\/$|^\.$/.test(to) ? `${target(to).replace(/\/$/, '')}/${p.slice(parentOf(p).length + 1)}` : target(to) : `${target(to).replace(/\/$/, '')}${p.slice(from.length)}`] = f.c ?? ''
        }
      } else if (word === 'ENV' || word === 'ARG') { const env = rest.includes('=') ? pairs(rest.match(/\w+=(?:"[^"]*"|\S*)/g) ?? []) : { [rest.split(/\s+/)[0]]: rest.split(/\s+/).slice(1).join(' ') }; if (word === 'ENV') for (const [k, v] of Object.entries(env)) image.env[k] = v.replace(/^"|"$/g, '') } else if (word === 'EXPOSE') { if (!/^\d+/.test(rest)) throw new BoxError(`ERROR: invalid containerPort: ${rest}`) } else if (word === 'CMD' || word === 'ENTRYPOINT') image.cmd = rest
      else if (word === 'RUN') {
        const m = rest.match(/^echo\s+["']?(.*?)["']?\s*>\s*(\S+)$/)
        if (m) image.files[target(m[2])] = `${m[1]}\n`
      } else if (!['LABEL', 'USER', 'VOLUME', 'HEALTHCHECK', 'STOPSIGNAL', 'SHELL'].includes(word)) throw new BoxError(`ERROR: dockerfile parse error on line ${i + 1}: unknown instruction: ${key}`)
    }
    if (!image) throw new BoxError('ERROR: the Dockerfile is empty')
    image.id = hash(text + JSON.stringify(image.files)).slice(0, 12)
    return image
  }
  const compose = async (): Promise<number> => {
    const dir = c.s.place.cwd
    const file = ['compose.yaml', 'compose.yml', 'docker-compose.yml', 'docker-compose.yaml'].find(n => host.files[`${dir}/${n}`])
    if (!file) throw new BoxError('no configuration file provided: not found', 14)
    let data: { services?: Record<string, { image?: string; build?: string | { context?: string }; ports?: Array<string | number>; environment?: string[] | Record<string, unknown>; volumes?: string[]; container_name?: string }> }
    try { data = (load(host.files[`${dir}/${file}`].c ?? '') ?? {}) as typeof data } catch (error) { throw new BoxError(`yaml: ${(error as Error).message.split('\n')[0]}`, 15) }
    if (!data?.services || typeof data.services !== 'object') throw new BoxError('service list is empty: the file needs "services:"', 15)
    const app = dir.split('/').pop()!.toLowerCase()
    const mine = () => Object.entries(d.containers).filter(([, k]) => k.app === app)
    const what = args.shift()
    if (what === 'ps') { table([['NAME', 'IMAGE', 'SERVICE', 'STATUS'], ...mine().filter(([, k]) => k.running).map(([n, k]) => [n, k.image, k.service ?? '', 'Up'])]); return 0 }
    if (what === 'exec') {
      while (args[0]?.startsWith('-')) args.shift()
      const hit = mine().find(([, k]) => k.service === args[0])
      if (!hit) throw new BoxError(`service "${args[0] ?? ''}" is not running`)
      if (!hit[1].running) throw new BoxError(`service "${args[0]}" is not running`)
      return program(hit[0], args.slice(1))
    }
    if (what === 'logs') { mine().forEach(([n, k]) => c.out(k.log.split('\n').filter(Boolean).map(l => `${n}  | ${l}\n`).join(''))); return 0 }
    if (what === 'down') { for (const [n] of mine()) { delete d.containers[n]; out(` Container ${n}  Removed`) } d.networks = d.networks.filter(n => n !== `${app}_default`); if (flag('-v')) for (const v of Object.keys(d.volumes)) if (v.startsWith(`${app}_`)) delete d.volumes[v]; return 0 }
    if (what !== 'up') throw new BoxError('usage: docker compose up -d | ps | logs | exec SERVICE COMMAND | down')
    const net = `${app}_default`
    if (!d.networks.includes(net)) { d.networks.push(net); out(` Network ${net}  Created`) }
    for (const [service, row] of Object.entries(data.services)) {
      if (!row || typeof row !== 'object' || (!row.image && !row.build)) throw new BoxError(`service "${service}" has neither an image nor a build context specified: invalid compose project`, 15)
      let image: string
      if (row.build) { const at = c.path(typeof row.build === 'string' ? row.build : row.build.context ?? '.'); const text = host.files[`${at}/Dockerfile`]?.c; if (text === undefined) throw new BoxError(`failed to read dockerfile: open ${at}/Dockerfile: no such file or directory`, 17); image = full(row.image ?? `${app}-${service}`); d.images[image] = await fromDockerfile(text, at) } else image = d.images[full(row.image!)] ? full(row.image!) : await pull(row.image!)
      const name = row.container_name ?? `${app}-${service}-1`
      if (d.containers[name] && d.containers[name].app !== app) throw new BoxError(`Error response from daemon: Conflict. The container name "/${name}" is already in use`)
      delete d.containers[name]
      create(name, image, {
        app, service, net, ports: Object.fromEntries((row.ports ?? []).map(p => publish(String(p)))),
        env: Array.isArray(row.environment) ? pairs(row.environment.map(String)) : Object.fromEntries(Object.entries(row.environment ?? {}).map(([k, v]) => [k, String(v)])),
        mounts: Object.fromEntries((row.volumes ?? []).map(v => mount(String(v))).map(([to, from]) => [to, from.startsWith('/') ? from : `${app}_${from}`])),
      })
      start(name)
      out(` Container ${name}  ${d.containers[name].running ? 'Started' : `Exited (${d.containers[name].code})`}`)
    }
    return 0
  }
  try { return await run() } catch (error) {
    if (!(error instanceof BoxError)) throw error
    c.io.write(`${error.message}\n`, true)
    return error.code
  }
}
