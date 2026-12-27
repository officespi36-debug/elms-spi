// A Git repository as plain data.
export interface Blob { c: string; x?: 1 }
export type Tree = Record<string, Blob>
export interface Commit { msg: string; who: string; at: number; from: string[]; tree: Tree }
export interface CiStep { name: string; ok: boolean; log: string }
export interface CiRun { id: number; name: string; branch: string; title: string; ok: boolean; steps: CiStep[] }
export interface Repo {
  /** The folder it was last seen in. */
  at: string
  head: string
  /** Set when HEAD points to a commit and not to a branch. */
  loose?: string
  branches: Record<string, string>
  commits: Record<string, Commit>
  index: Tree
  remotes: Record<string, string>
  seen: Record<string, string>
  up: Record<string, string>
  tags: Record<string, string>
  stash: Array<{ msg: string; tree: Tree; index: Tree }>
  merging?: string
  conflicts: string[]
  runs: CiRun[]
}
const none = () => Object.create(null)
export const newRepo = (): Repo => ({ at: '', head: 'main', branches: none(), commits: none(), index: none(), remotes: none(), seen: none(), up: none(), tags: none(), stash: [], conflicts: [], runs: [] })
