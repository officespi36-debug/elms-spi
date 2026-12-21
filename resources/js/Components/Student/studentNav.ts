import type { NavGlyphName } from '@/Components/Student/navGlyphs'

export interface NavSubItem {
  name: string
  khName: string
  href: string
  icon: NavGlyphName
}

export interface NavItem {
  key: string
  name: string
  khName: string
  href?: string
  badge?: string
  children?: NavSubItem[]
}

export interface NavSection {
  key: string
  label: string
  items: NavItem[]
}

// Each module's icon (Phosphor, see navGlyphs.ts).
export const NAV_ICON: Record<string, NavGlyphName> = {
  dashboard: 'squares-four',
  myLearning: 'graduation-cap',
  assessment: 'clipboard-text',
  skillPractice: 'clipboard-text',
  aiLearning: 'brain',
  calendar: 'calendar-dots',
  notifications: 'bell',
  communication: 'chats-circle',
  profile: 'identification-card',
  settings: 'gear-six',
}
