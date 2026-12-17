import type { Component } from 'vue'
import {
  Bell, BookOpen, CalendarDays, ClipboardCheck, LayoutDashboard, LayoutGrid, MessagesSquare, Settings, Sparkles, UserRound,
} from 'lucide-vue-next'

export interface NavSubItem {
  name: string
  khName: string
  href: string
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

const NAV_ICONS: Record<string, Component> = {
  dashboard: LayoutDashboard,
  myLearning: BookOpen,
  assessment: ClipboardCheck,
  aiLearning: Sparkles,
  calendar: CalendarDays,
  notifications: Bell,
  communication: MessagesSquare,
  profile: UserRound,
  settings: Settings,
}
export const navIcon = (item: NavItem): Component => NAV_ICONS[item.key] ?? LayoutGrid
