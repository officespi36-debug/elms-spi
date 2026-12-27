import { router } from '@inertiajs/vue3'
import { request } from '@/lab/api'
import { glyph, t, type Text } from '@/Components/Student/Lab/work'

export type ProjectStatus = 'draft' | 'submitted' | 'changes' | 'approved'
export interface Card {
  id: number; title: string; summary: string | null; status: ProjectStatus; on_show: boolean; course: (Text & { id: number }) | null
  cover: string | null; files: number; submitted_at: string | null; reviewed_at: string | null; updated_at: string | null
}
export interface Attachment { id: number; name: string; size: number; picture: boolean; pdf: boolean; url: string }
export interface Project extends Card { description: string | null; link_url: string | null; attachments: Attachment[] }
export interface Shown extends Card { mine: boolean; by: Text | null }
export interface Review { id: number; decision: 'approved' | 'changes'; comment: string | null; by: Text | null; at: string }

export const statusName = (status: ProjectStatus) => ({ draft: t('ព្រាង', 'Draft'), submitted: t('រង់ចាំគ្រូ', 'Waiting for the teacher'), changes: t('ត្រូវកែ', 'Changes asked'), approved: t('បានអនុម័ត', 'Approved') })[status]
export const statusDot = { draft: 'bg-(--d-line-strong)', submitted: 'bg-[#3d8bff]', changes: 'bg-(--d-accent)', approved: 'bg-(--d-done)' }
export const editable = (status: ProjectStatus) => status === 'draft' || status === 'changes'
export const sizeOf = (bytes: number) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`)

const KINDS: [RegExp, string][] = [[/\.(png|jpe?g|webp|gif)$/i, 'picture'], [/\.(py|js|php|c|cpp|java|html|css|sql|ipynb|json)$/i, 'code'], [/\.(xlsx?|csv)$/i, 'results'], [/\.(zip|rar)$/i, 'box'], [/\.(pptx?)$/i, 'web']]
export const fileGlyph = (name: string) => { const kind = KINDS.find(([rule]) => rule.test(name))?.[1]; return glyph(kind && kind !== 'picture' ? kind : 'document') }

// Changes a project and drops pages kept in advance, so that lists show the new state.
export async function change<T = { project: Project }>(path: string, method: 'POST' | 'PUT' | 'DELETE', body?: unknown): Promise<T> {
  const answer = await request<T>(`/student/portfolio${path}`, method, body)
  router.flushAll()
  return answer
}
// Keeps the page in the browser's history equal to what is on screen, for Back.
export const keep = (project: Project, url: string) => router.replace({ url, props: (props: any) => ({ ...props, project: { ...props.project, ...project } }), preserveState: true, preserveScroll: true })
