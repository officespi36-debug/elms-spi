import { linuxPrompt, runLinux } from './linux'
import { iosPrompt, runIos, type IosMode } from './ios'
import { runWindows } from './windows'
import type { World } from './world'

export class Stopped extends Error {}
export interface Place { host: string; user: string; cwd: string; vars: Record<string, string>; mode: IosMode; port: string }
export interface Problem { host: string; command: string; message: string }
export interface Io {
  write(text: string, error?: boolean): void
  ask(question: string, hidden?: boolean): Promise<string>
  wait(ms: number): Promise<void>
  edit(title: string, text: string, save: (text: string) => string | null): void
  clear(): void
}

export const placeOn = (world: World, host: string, user = world.hosts[host].user): Place => ({
  host, user, cwd: world.hosts[host].users[user]?.home ?? '/', vars: Object.create(null), mode: 'user', port: '',
})

/** One open terminal: ssh and su go one place deeper, exit comes back. */
export class Session {
  places: Place[]
  history: string[] = []
  /** The last exit code, how deep scripts are nested, and whether output goes to a file or another command. */
  code = 0
  depth = 0
  piped = false
  /** What was typed after <<EOF. */
  here = ''
  constructor(public world: World, public home: string, public io: Io) { this.places = [placeOn(world, home)] }

  get place() { return this.places[this.places.length - 1] }
  get host() { return this.world.hosts[this.place.host] }
  get prompt() { return this.host.os === 'linux' ? linuxPrompt(this) : this.host.os === 'win' ? 'C:\\Users\\student>' : iosPrompt(this) }

  /** Runs a line and tells what went wrong, if anything did. */
  async run(line: string): Promise<Problem | null> {
    const text = line.trim()
    if (!text) return null
    this.history.push(text.split('\n')[0])
    const { host, user } = this.place
    let errors = ''
    const io: Io = { ...this.io, write: (t, error) => { if (error) errors += t; this.io.write(t, error) } }
    let ok = false
    try {
      const run = this.host.os === 'linux' ? runLinux : this.host.os === 'win' ? runWindows : runIos
      ok = await run(this, text, io)
    } catch (error) {
      if (!(error instanceof Stopped)) throw error
      this.io.write('^C\n')
    }
    this.world.log.push({ h: host, u: user, c: text.slice(0, 300), ok })
    if (this.world.log.length > 300) this.world.log.splice(0, this.world.log.length - 300)
    return ok || !errors ? null : { host, command: text, message: errors.trim().split('\n').slice(0, 3).join('\n') }
  }
}
