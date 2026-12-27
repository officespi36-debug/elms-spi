import { i18n } from '@/Services/i18n'

export type Category = 'book' | 'research' | 'guide' | 'document' | 'video'
export type Format = 'pdf' | 'epub' | 'word' | 'powerpoint' | 'excel' | 'image' | 'video' | 'link' | 'file'

export interface Named { id: number; name: string; name_kh: string | null }
export interface Subject extends Named { major_id: number | null }
/** One thing on the student's shelves: a library item, or a file of a course they take. */
export interface LibraryEntry {
  key: string
  title: string
  title_kh: string | null
  author: string | null
  author_kh?: string | null
  about?: string | null
  category: Category
  format: Format
  program: number | null
  subject: number | null
  course?: { id: number; title: string; title_kh: string | null; image: string | null; teacher_photo: string | null }
  lesson?: { title: string; kh_title: string | null } | null
  year?: number | null
  name: string
  size?: string | null
  link?: string | null
  cover?: string | null
  downloads?: number
  preview: string
  download: string | null
  added: string
  opened: boolean
  saved: boolean
  downloaded_at: string | null
}

export const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
export const nameOf = (row?: { name: string; name_kh: string | null }) => (row ? t(row.name_kh || row.name, row.name) : '')
export const titleOf = (row: { title: string; title_kh?: string | null }) => t(row.title_kh || row.title, row.title)
export const authorOf = (row: LibraryEntry) => t(row.author_kh || row.author || '', row.author || '')

export const SHELVES = ['book', 'research', 'guide', 'document'] as const
export const categoryName = (category: Category) => ({ book: t('សៀវភៅ', 'Books'), research: t('ស្រាវជ្រាវ', 'Research'), guide: t('ឯកសារណែនាំ', 'Guides'), document: t('ឯកសារមេរៀន', 'Course files'), video: t('វីដេអូ', 'Videos') })[category]
export const categoryGlyph = (category: Category) => `/images/glyphs/${category}.svg`
export const categoryColour: Record<Category, string> = { book: '#f2762b', research: '#a184ff', guide: '#35b38a', document: '#3d8bff', video: '#e05ac0' }
export const formatName = (format: Format) => ({ pdf: 'PDF', epub: 'EPUB', word: 'Word', powerpoint: 'PowerPoint', excel: 'Excel', image: t('រូបភាព', 'Picture'), video: t('វីដេអូ', 'Video'), link: t('តំណ', 'Link'), file: t('ឯកសារ', 'File') })[format]

/** Formats FilePreview.vue can show in the page. */
export const canPreview = (row: Pick<LibraryEntry, 'format' | 'link' | 'name'>) =>
  row.format === 'video' || (!row.link && /\.(pdf|jpe?g|png|webp|txt|csv|c|cpp|h|java|py|sql|html|css|js|php)$/i.test(row.name))

// Khmer text often holds invisible spaces between words, which nobody types when searching.
export const plain = (value: string) => value.toLowerCase().replace(/[\u200b-\u200d\ufeff]/g, '')
