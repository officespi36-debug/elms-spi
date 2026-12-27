import type { Category, Format } from './library'

/** A library item as the administration edits it. */
export interface Shelved {
  id: number
  title: string
  title_kh: string | null
  author: string | null
  description: string | null
  category: Category
  major_id: number | null
  subject_id: number | null
  access: 'all' | 'program'
  year: number | null
  url: string | null
  file_name: string | null
  downloadable: boolean
  published: boolean
  downloads: number
  format: Format
  size: string | null
  cover: string | null
}
