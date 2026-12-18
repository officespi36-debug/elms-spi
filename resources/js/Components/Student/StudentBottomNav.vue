<script setup lang="ts">
// Bottom navigation on phones and tablets (below the lg breakpoint, where the sidebar is a drawer).
// Five destinations; the current one is marked with colour, a filled indicator and aria-current.
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { BookOpen, Bot, CalendarDays, House, UserRound } from 'lucide-vue-next'
import { tr } from '@/utils/tr'

const page = usePage()
const path = computed(() => page.url.split(/[?#]/)[0])

const items = [
  { key: 'home', href: '/student/dashboard', icon: House, match: ['/student/dashboard'] },
  { key: 'courses', href: '/student/my-courses/enrolled', icon: BookOpen, match: ['/student/my-courses', '/student/courses', '/student/browse', '/student/learning'] },
  { key: 'tutor', href: '/student/ai-tutor/chat', icon: Bot, match: ['/student/ai-tutor', '/student/ai-path'] },
  { key: 'schedule', href: '/student/calendar', icon: CalendarDays, match: ['/student/calendar'] },
  { key: 'profile', href: '/student/profile', icon: UserRound, match: ['/student/profile'] },
]
const isHere = (match: string[]) => match.some((m) => path.value === m || path.value.startsWith(`${m}/`))
// AI Tutor and the lesson player record a visit when opened: no prefetch for them.
const canPrefetch = (key: string) => key !== 'tutor'
</script>

<template>
  <nav
    :aria-label="tr('shell.nav.label')"
    class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-surface border-t border-border pb-[env(safe-area-inset-bottom)]"
    data-shell="bottom-nav"
  >
    <ul class="grid grid-cols-5 h-16 max-w-xl mx-auto" role="list">
      <li v-for="item in items" :key="item.key" class="min-w-0">
        <Link
          :href="item.href"
          :prefetch="canPrefetch(item.key) ? 'hover' : false"
          :cache-for="canPrefetch(item.key) ? '30s' : undefined"
          :aria-current="isHere(item.match) ? 'page' : undefined"
          :class="[
            'relative flex flex-col items-center justify-center gap-0.5 h-full px-1 focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-4',
            isHere(item.match) ? 'text-primary' : 'text-fg-muted hover:text-fg',
          ]"
        >
          <span v-if="isHere(item.match)" class="absolute top-0 inset-x-1/4 h-0.5 rounded-full bg-primary" aria-hidden="true"></span>
          <component :is="item.icon" class="w-[22px] h-[22px]" :stroke-width="isHere(item.match) ? 2.4 : 2" aria-hidden="true" />
          <span class="text-caption leading-[1.5] truncate max-w-full" :class="isHere(item.match) ? 'font-semibold' : 'font-medium'">{{ tr(`shell.nav.${item.key}`) }}</span>
        </Link>
      </li>
    </ul>
  </nav>
</template>
