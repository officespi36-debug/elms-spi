/** What App\Services\CourseContentService::forEditor sends. */
export interface FileRow { id: number; lesson_id: number | null; title: string; ext: string; size: string | null; downloads: number; missing: boolean }
export interface LessonRow {
  id: number; title: string; kh_title: string | null; video_url: string | null; content: string | null
  seconds: number; finished: number; downloadable: boolean; files: FileRow[]
}
export interface ModuleRow { id: number; title: string; kh_title: string | null; lessons: LessonRow[] }
export interface CourseContent { id: number; title: string; title_kh: string; status: string; modules: ModuleRow[]; files: FileRow[] }

export const FILE_ACCEPT = '.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,.txt,.zip,.jpg,.jpeg,.png,.webp,.mp3,.c,.cpp,.java,.py,.sql'
export const MAX_FILES = 3
export const MAX_BYTES = 20 * 1024 * 1024

export const sizeOf = (bytes: number) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`)
