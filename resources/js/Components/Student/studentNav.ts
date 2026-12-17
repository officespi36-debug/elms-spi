import type { DashIconName } from '@/Components/Student/dashIcons'

export interface NavSubItem {
  name: string
  khName: string
  href: string
  icon: DashIconName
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

// A module wears the icon and colour its topic already has on the Dashboard.
export const NAV_ICON: Record<string, DashIconName> = {
  dashboard: 'home',
  myLearning: 'enrolled',
  assessment: 'quiz',
  aiLearning: 'tutor',
  calendar: 'upcoming',
  notifications: 'bell',
  communication: 'mail',
  profile: 'id_card',
  settings: 'gear',
}
