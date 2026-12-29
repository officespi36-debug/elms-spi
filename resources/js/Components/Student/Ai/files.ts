// A file the chat reads: PDFs here in the browser, Word, Excel, PowerPoint and text on the server.
import { request } from '@/lab/api'
import { t } from '@/Components/Student/Lab/work'

export interface Attached { name: string; text: string; cut: boolean }

export const LIMIT = 16000
export const ACCEPT = '.pdf,.docx,.pptx,.xlsx,.xls,.csv,.txt,.md,.json,.html,.xml,.sql,.py,.js,.ts,.php,.java,.c,.cpp,.cs,.css'

const pdf = async (file: File): Promise<string> => {
  const [{ getDocument, PDFWorker }, { default: Worker }] = await Promise.all([import('pdfjs-dist/legacy/build/pdf.mjs'), import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?worker')])
  const worker = new PDFWorker({ port: new Worker() as unknown as null })
  try {
    const book = await getDocument({ data: new Uint8Array(await file.arrayBuffer()), worker, wasmUrl: '/vendor/pdfjs/wasm/', standardFontDataUrl: '/vendor/pdfjs/fonts/' }).promise
    const pages: string[] = []
    let length = 0
    for (let no = 1; no <= book.numPages && length < LIMIT + 1; no++) {
      const content = await (await book.getPage(no)).getTextContent()
      const text = content.items.map(item => ('str' in item ? item.str + (item.hasEOL ? '\n' : '') : '')).join('').replace(/[ \t]+/g, ' ').trim()
      pages.push(text)
      length += text.length
    }
    return pages.join('\n\n').trim()
  } finally { worker.destroy() }
}

export async function readFile(file: File): Promise<Attached> {
  if (file.size > 10 * 1024 * 1024) throw new Error(t('ឯកសារធំពេក (អតិបរមា 10 MB)។', 'The file is too large (10 MB at most).'))
  if (/\.pdf$/i.test(file.name)) {
    let text = ''
    try { text = await pdf(file) } catch { throw new Error(t('មិនអាចអាន PDF នេះបានទេ។', 'This PDF could not be read.')) }
    if (text.length < 20) throw new Error(t('PDF នេះជារូបភាព គ្មានអត្ថបទដែលអាចអានបាន។', 'This PDF holds only pictures, no text to read.'))
    return { name: file.name.slice(0, 150), text: text.slice(0, LIMIT), cut: text.length > LIMIT }
  }
  const form = new FormData()
  form.append('file', file)
  const read = await request<{ name: string; text: string; cut: boolean }>('/student/ai/read-file', 'POST', form)
  return { name: read.name, text: read.text, cut: read.cut }
}

// A picture made small enough to send: the longest side at most `side` pixels, as JPEG.
export async function shrinkImage(file: File | Blob, side: number, quality = 0.85): Promise<string> {
  if (!/^image\/(png|jpeg|webp|gif|bmp)$/.test(file.type)) throw new Error(t('សូមជ្រើសរើសរូបភាព PNG, JPG ឬ WebP។', 'Choose a PNG, JPG or WebP picture.'))
  if (file.size > 15 * 1024 * 1024) throw new Error(t('រូបភាពធំពេក (អតិបរមា 15 MB)។', 'The picture is too large (15 MB at most).'))
  const bitmap = await createImageBitmap(file).catch(() => { throw new Error(t('មិនអាចបើករូបភាពនេះបានទេ។', 'This picture could not be opened.')) })
  const scale = Math.min(1, side / Math.max(bitmap.width, bitmap.height))
  const canvas = document.createElement('canvas')
  canvas.width = Math.max(1, Math.round(bitmap.width * scale))
  canvas.height = Math.max(1, Math.round(bitmap.height * scale))
  const pen = canvas.getContext('2d')!
  pen.fillStyle = '#fff'
  pen.fillRect(0, 0, canvas.width, canvas.height)
  pen.drawImage(bitmap, 0, 0, canvas.width, canvas.height)
  bitmap.close()
  return canvas.toDataURL('image/jpeg', quality)
}

/** The two halves of a picture, enlarged and overlapping a little: small print on a photographed page can be read in them. */
export async function halves(file: Blob): Promise<string[]> {
  const bitmap = await createImageBitmap(file)
  try {
    // A wide picture or a small icon has no page of text to enlarge.
    if (bitmap.height < bitmap.width * 0.35 || bitmap.width < 200) return []
    const part = bitmap.height / 2
    const more = bitmap.height * 0.06
    const width = Math.min(1280, Math.max(bitmap.width, 1000))
    return [[0, part + more], [part - more, bitmap.height]].map(([top, bottom]) => {
      const canvas = document.createElement('canvas')
      canvas.width = width
      canvas.height = Math.round((bottom - top) * width / bitmap.width)
      const pen = canvas.getContext('2d')!
      pen.imageSmoothingQuality = 'high'
      pen.fillStyle = '#fff'
      pen.fillRect(0, 0, canvas.width, canvas.height)
      pen.drawImage(bitmap, 0, top, bitmap.width, bottom - top, 0, 0, canvas.width, canvas.height)
      return canvas.toDataURL('image/jpeg', 0.85)
    })
  } finally { bitmap.close() }
}
