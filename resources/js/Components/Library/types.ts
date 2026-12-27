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

/** A textbook that may be shared freely, as offered to the administration. */
export interface OpenBook {
  key: string
  title: string
  author: string
  about: string
  subject: string | null
  licence: string
  site: string
  size: number
  cover: string | null
  added: boolean
}
