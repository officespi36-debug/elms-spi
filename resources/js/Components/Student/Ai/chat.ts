import type { Text } from '@/Components/Student/Lab/work'
import { withMath } from './math'
import type { Step } from './stream'

export interface Source extends Text { no: number; web?: boolean; lesson_id: number; course_id: number; course: Text; excerpt: string; href: string }
export interface Message { id: number; role: 'user' | 'assistant'; body: string; html: string | null; sources: Source[] | null; provider: string | null; model: string | null; my_rating: 'up' | 'down' | null; saved?: boolean; image?: string | null; picture?: string | null; photo?: string | null; steps?: Step[]; fresh?: boolean; looked?: number | null; ms?: number | null; created_at_iso: string | null }
export interface Conversation { id: number; title: string; course_id: number | null; course_title: string | null; course_title_kh: string | null; mode: Mode; document_name: string | null; shared?: string | null; last_message_at: string | null; pinned?: boolean; messages?: Message[] }
export interface Quota { limit: number; used: number; remaining: number; resets_at: string }
export interface CourseOption extends Text { id: number; lessons: (Text & { id: number; done: boolean })[] }
export type Mode = 'general' | 'tutor' | 'code' | 'research' | 'document' | 'math' | 'translate' | 'writing' | 'lab'
export interface SavedAnswer extends Message { conversation: { id: number; title: string | null; mode: Mode } }
export interface Piece { code: boolean; language: string; content: string; boxes?: string[] }

// The assistant is the E-LMS's own. Which E-LMS AI model wrote the answer, and on which open model, is said beside it.
export const MODEL_NAMES: { test: RegExp; name: string; engine: string; image: string }[] = [
  { test: /gpt-image/i, name: 'E-LMS AI Draw', engine: 'GPT Image', image: 'design' },
  { test: /gpt-6-luna/i, name: 'E-LMS AI Standard', engine: 'GPT-6 Luna', image: 'chip' },
  { test: /flux/i, name: 'E-LMS AI Draw', engine: 'FLUX.2', image: 'design' },
  { test: /sea-lion/i, name: 'E-LMS AI Khmer', engine: 'SEA-LION v4', image: 'english' },
  { test: /coder/i, name: 'E-LMS AI Code', engine: 'Qwen 2.5 Coder', image: 'code' },
  { test: /llama-4/i, name: 'E-LMS AI Plus', engine: 'Llama 4 Scout', image: 'target' },
  { test: /gemma-?4/i, name: 'E-LMS AI Standard', engine: 'Gemma 4', image: 'chip' },
  { test: /llama/i, name: 'E-LMS AI', engine: 'Llama', image: 'ai' },
  { test: /gemini/i, name: 'E-LMS AI Gemini', engine: 'Flash-Lite', image: 'bolt' },
]
export const engineOf = (message: { provider: string | null; model?: string | null }) => {
  if (message.provider === 'elms') return { name: 'E-LMS AI', engine: '', image: 'database' }
  const model = `${message.model ?? ''} ${message.provider === 'gemini' ? 'gemini' : ''}`
  const found = MODEL_NAMES.find(row => row.test.test(model))
  return found ? { name: found.name, engine: found.engine, image: found.image } : { name: 'E-LMS AI', engine: message.provider === 'openai' ? 'OpenAI' : '', image: 'ai' }
}

const plain = (html: string) => { const box = document.createElement('textarea'); box.innerHTML = html; return box.value }
const attribute = (value: string) => value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;')

// A figure of the photographed page: where it stands there and, once read, its corners and lines. It belongs to the part of its heading.
const BOX = /<div data-box="([^"]+)"><\/div>/g
const withoutBoxes = (content: string) => ({ content: content.replace(BOX, ''), boxes: [...content.matchAll(BOX)].map(found => found[1]) })

// The steps of an answer, one for each heading's part and each piece of code.
export const stepsOf = (pieces: Piece[]): Piece[] => pieces.flatMap(piece => (piece.code ? [piece] : piece.content.split(/(?=<h[1-4]>)/).filter(part => part.trim()).map(content => ({ ...piece, ...withoutBoxes(content) }))))

// The server's safe HTML in pieces: code blocks get a copy button, and [1] in the text becomes a link to its lesson.
export const piecesOf = (message: Message, name: (source: Source) => string): Piece[] => {
  const cite = (html: string) => html.split(/(<code>[\s\S]*?<\/code>|<span class="math"[\s\S]*?<\/span>)/g).map((part, i) => (i % 2 ? part : part.replace(/\[(\d{1,2})\]/g, (mark, no) => {
    const source = message.sources?.find(row => row.no === Number(no))
    return source ? `<a class="cite" href="${attribute(source.href)}" title="${attribute(name(source))}">${no}</a>` : mark
  }))).join('')
  return (message.html ?? '').replace(/<pre><code class="language-figure">\s*([\d ]+?)(?:\n([A-Z\d |-]+?))?\s*<\/code><\/pre>/g, (_, box, shape) => `<div data-box="${box}${shape ? `;${shape}` : ''}"></div>`).split(/(<pre><code[^>]*>[\s\S]*?<\/code><\/pre>)/g).filter(part => part.trim()).map(part => {
    const code = /^<pre><code(?:\s+class="language-([^"]*)")?[^>]*>([\s\S]*?)<\/code><\/pre>$/.exec(part)
    return code ? { code: true, language: code[1] ?? '', content: plain(code[2]).trimEnd() } : { code: false, language: '', content: withMath(cite(part)) }
  })
}
