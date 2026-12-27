import { Session } from './session'
import { behindPort, podsOf } from './boxes'
import { allPings } from './net'
import { bare, build, type World, type WorldSpec } from './world'

export { bare, build, type Host, type World, type WorldSpec } from './world'
export { allPings, linked } from './net'
export { Session, Stopped, type Io, type Problem } from './session'
export { complete } from './complete'

/** The machines of a task: the saved ones when they still fit, or new ones with their setup commands done. */
export const prepare = async (spec: WorldSpec, saved: string | null = null): Promise<World> => {
  const world = build(spec)
  if (saved) {
    try {
      const old = JSON.parse(saved) as World
      if (Object.keys(old.hosts).join() === Object.keys(world.hosts).join()) return bare(old)
    } catch { /* A broken save: begin again. */ }
  }
  const sessions: Record<string, Session> = {}
  let last = ''
  for (const row of spec.setup ?? []) {
    const [host, command] = typeof row === 'string' ? [Object.keys(world.hosts)[0], row] : row
    const s = sessions[host] ??= new Session(world, host, { write: text => { last = text }, ask: async () => '', wait: async () => {}, edit: () => {}, clear: () => {} })
    await s.run(command)
    if (s.code) throw new Error(`Setup failed: ${command}: ${last}`)
  }
  world.log = []
  return bare(world)
}

/** What can be seen from outside, sent along when a task is checked: who reaches whom, the pods, and the pages on the ports. */
export const facts = (world: World) => {
  const pods: Record<string, unknown[]> = {}
  const web: Record<string, string> = {}
  for (const [name, host] of Object.entries(world.hosts)) {
    if (host.kube) pods[name] = podsOf(host).map(p => ({ name: p.name, ns: p.ns, owner: p.owner ?? '', image: p.spec?.containers?.[0]?.image ?? '', status: p.status, ready: p.ready, env: p.env }))
    const ports = [...Object.values(host.docker?.containers ?? {}).flatMap(k => Object.keys(k.ports).map(Number)), ...Object.values(host.kube?.objects ?? {}).flatMap(o => (o.kind === 'Service' ? (o.spec?.ports ?? []) as Array<{ nodePort?: number }> : []).flatMap(p => p.nodePort ?? []))]
    for (const port of ports) { const page = behindPort(host, port)?.page; if (typeof page === 'string') web[`${name}:${port}`] = page.slice(0, 2000) }
  }
  return { pings: allPings(world), pods, web }
}
