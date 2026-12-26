export interface SidebarLesson {
  id: number | string
  title: string
  kh_title?: string
  type?: string
  duration_formatted?: string
  percent?: number
  is_completed: boolean
  is_locked: boolean
}

export interface SidebarChapter {
  id: number
  title: string
  kh_title?: string
  progress: string
  is_locked?: boolean
  expanded?: boolean
  lessons: SidebarLesson[]
}
