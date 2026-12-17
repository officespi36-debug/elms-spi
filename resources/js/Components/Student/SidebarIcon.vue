<script setup lang="ts">
// One Lucide icon for a student sidebar entry: a module by its key, or a sub-page by its URL.
// Sub-pages are matched by URL (not by label) so renaming a menu item never loses its icon.
import { computed, type Component } from 'vue'
import {
  LayoutDashboard, BookOpen, SquareCheckBig, Sparkles, Calendar, Bell, MessageSquare, UserRound, Settings,
  Compass, BookOpenCheck, CirclePlay, TrendingUp, FileText, CircleHelp, FileCheck2, Award, CalendarDays,
  CalendarClock, CalendarCheck, Megaphone, Circle,
} from 'lucide-vue-next'

const props = defineProps<{ name?: string; href?: string }>()

const BY_KEY: Record<string, Component> = {
  dashboard: LayoutDashboard,
  myLearning: BookOpen,
  assessment: SquareCheckBig,
  aiLearning: Sparkles,
  calendar: Calendar,
  notifications: Bell,
  communication: MessageSquare,
  profile: UserRound,
  settings: Settings,
}

const BY_HREF: Array<[RegExp, Component]> = [
  [/^\/student\/browse/, Compass],
  [/\/my-courses\/enrolled/, BookOpenCheck],
  [/\/my-courses\/current|\/lessons\//, CirclePlay],
  [/\/progress\//, TrendingUp],
  [/^\/student\/content/, FileText],
  [/\/quizzes\/practice/, CircleHelp],
  [/\/quizzes\/assignments/, FileCheck2],
  [/\/quizzes\/scores|\/certificates/, Award],
  [/\/ai-path\//, Sparkles],
  [/\/calendar\/live-class/, CalendarDays],
  [/\/calendar\/assignment-due/, CalendarClock],
  [/\/calendar\/upcoming/, CalendarCheck],
  [/\/notifications\/announcements/, Megaphone],
  [/\/discussions/, MessageSquare],
]

const icon = computed<Component>(() => {
  if (props.name && BY_KEY[props.name]) return BY_KEY[props.name]
  const href = props.href || ''
  for (const [pattern, component] of BY_HREF) {
    if (pattern.test(href)) return component
  }
  return Circle
})
</script>

<template>
  <component :is="icon" :stroke-width="1.9" aria-hidden="true" />
</template>
