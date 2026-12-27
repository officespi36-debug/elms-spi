export type ContentFileType = 'pdf' | 'word' | 'powerpoint' | 'video' | 'link'
export type ContentTypeFilter = 'all' | 'book' | ContentFileType | 'bookmarked'
export type ContentSortOption = 'newest' | 'alpha'

export interface LibraryCategory {
  id: number
  name: string
  name_kh?: string | null
}

export interface ContentCourseOption {
  subject?: LibraryCategory | null
  program?: LibraryCategory | null
  id: number
  name: string
  nameEn?: string
  code?: string | null
}

export interface ContentDocumentItem {
  isBook?: boolean
  id: string
  title: string
  courseId: number
  courseName: string
  lesson: string
  teacherName: string
  type: ContentFileType
  fileUrl: string
  downloadUrl: string | null
  fileSize: string
  uploadedAt: string
  uploadedAtKh: string
  isNew: boolean
  isBookmarked: boolean
}

export interface ContentApiPayload {
  total: number
  filteredTotal: number
  countsByType: Record<ContentTypeFilter, number>
  courses: ContentCourseOption[]
  items: ContentDocumentItem[]
}

const KH_DIGITS = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩']

export function toKhmerNumber(value: number | string): string {
  return String(value).replace(/\d/g, (d) => KH_DIGITS[Number(d)] ?? d)
}
