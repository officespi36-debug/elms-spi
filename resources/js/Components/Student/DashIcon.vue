<script setup lang="ts">
import {
  Award, BadgeCheck, Bell, Bot, CalendarClock, CirclePlay, ClipboardCheck,
  Clock3, Files, Flame, History, IdCard, LayoutDashboard, LayoutGrid,
  LibraryBig, Mail, Settings, Target,
} from 'lucide-vue-next'
import { DASH_HUES, type DashIconName } from '@/Components/Student/dashIcons'

withDefaults(defineProps<{ name: DashIconName; surface?: 'solid' | 'paper' | 'nav' }>(), { surface: 'paper' })

const icons = {
  enrolled: LibraryBig,
  in_progress: CirclePlay,
  completed: BadgeCheck,
  study_time: Clock3,
  quiz: ClipboardCheck,
  certificates: Award,
  streak: Flame,
  upcoming: CalendarClock,
  goals: Target,
  recent: History,
  shortcuts: LayoutGrid,
  materials: Files,
  tutor: Bot,
  home: LayoutDashboard,
  bell: Bell,
  mail: Mail,
  id_card: IdCard,
  gear: Settings,
} satisfies Record<DashIconName, typeof LibraryBig>
</script>

<template>
  <component
    :is="icons[name]"
    :stroke-width="surface === 'solid' ? 2.1 : 1.9"
    :class="{
      'text-white dark:text-[color:var(--dash-ink)]': surface === 'solid',
      'text-[color:var(--dash-hue)] dark:text-[color:var(--dash-ink)]': surface === 'paper',
    }"
    :style="{ '--dash-hue': DASH_HUES[name].light, '--dash-ink': DASH_HUES[name].dark }"
    aria-hidden="true"
    focusable="false"
  />
</template>
