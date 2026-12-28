import type { Text } from '@/Components/Student/Lab/work'

export interface Source extends Text { no: number; lesson_id: number; course_id: number; course: Text; excerpt: string; href: string }
export interface Message { id: number; role: 'user' | 'assistant'; body: string; html: string | null; sources: Source[] | null; provider: string | null; model: string | null; my_rating: 'up' | 'down' | null; saved?: boolean; image?: string | null; created_at_iso: string | null }
export interface Conversation { id: number; title: string; course_id: number | null; course_title: string | null; course_title_kh: string | null; mode: Mode; document_name: string | null; last_message_at: string | null; messages?: Message[] }
export interface Quota { limit: number; used: number; remaining: number }
export interface CourseOption extends Text { id: number; lessons: (Text & { id: number; done: boolean })[] }
export type Mode = 'general' | 'tutor' | 'code' | 'research' | 'document' | 'math' | 'translate' | 'writing' | 'lab'
export interface SavedAnswer extends Message { conversation: { id: number; title: string | null; mode: Mode } }
export interface Piece { code: boolean; language: string; content: string }

// The assistant is the E-LMS's own. What wrote the answer is said beside it.
export const engineOf = (message: { provider: string | null; model?: string | null }) => {
  if (message.provider === 'elms') return 'ELMS'
  const model = message.model ?? ''
  if (/gemma-?4/i.test(model)) return 'Gemma 4'
  if (/llama/i.test(model)) return 'Llama'
  if (/gemini/i.test(model) || message.provider === 'gemini') return 'Gemini'
  return message.provider === 'openai' ? 'OpenAI' : ''
}

const plain = (html: string) => { const box = document.createElement('textarea'); box.innerHTML = html; return box.value }
const attribute = (value: string) => value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;')

// The server's safe HTML in pieces: code blocks get a copy button, and [1] in the text becomes a link to its lesson.
export const piecesOf = (message: Message, name: (source: Source) => string): Piece[] => {
  const cite = (html: string) => html.split(/(<code>[\s\S]*?<\/code>)/g).map((part, i) => (i % 2 ? part : part.replace(/\[(\d{1,2})\]/g, (mark, no) => {
    const source = message.sources?.find(row => row.no === Number(no))
    return source ? `<a class="cite" href="${attribute(source.href)}" title="${attribute(name(source))}">${no}</a>` : mark
  }))).join('')
  return (message.html ?? '').split(/(<pre><code[^>]*>[\s\S]*?<\/code><\/pre>)/g).filter(part => part.trim()).map(part => {
    const code = /^<pre><code(?:\s+class="language-([^"]*)")?[^>]*>([\s\S]*?)<\/code><\/pre>$/.exec(part)
    return code ? { code: true, language: code[1] ?? '', content: plain(code[2]).trimEnd() } : { code: false, language: '', content: cite(part) }
  })
}
