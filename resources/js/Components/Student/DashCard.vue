<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import DashIcon from '@/Components/Student/DashIcon.vue'
import type { DashIconName } from '@/Components/Student/dashIcons'

// Plain dashboard section: one hairline edge, a title row, then content. No inner header rule, no
// hover lift, because the card itself is not clickable; only the link in the title row is.
withDefaults(
  defineProps<{
    title: string
    subtitle?: string
    // `dashIcon` for dashboard topics, `icon` for a Lucide glyph (profile page)
    dashIcon?: DashIconName
    icon?: any
    tone?: string
    badge?: string | null
    href?: string
    hrefLabel?: string
    bodyClass?: string
  }>(),
  {
    subtitle: '',
    dashIcon: undefined,
    icon: undefined,
    tone: '',
    badge: null,
    href: '',
    hrefLabel: '',
    bodyClass: '',
  }
)
</script>

<template>
  <section class="flex flex-col min-w-0 overflow-hidden rounded-2xl bg-white dark:bg-student-panel border border-slate-200/90 dark:border-white/[0.10] shadow-[0_4px_18px_-14px_rgba(15,23,42,0.22)] dark:shadow-[0_12px_30px_-24px_rgba(0,0,0,0.8)]">
    <header class="flex items-center justify-between gap-3 px-4 sm:px-5 lg:px-6 mt-4 sm:mt-5 min-h-8">
      <div class="flex items-center gap-3 min-w-0">
        <DashIcon v-if="dashIcon" :name="dashIcon" class="w-6 h-6 shrink-0" />
        <component :is="icon" v-else-if="icon" class="w-5 h-5 shrink-0 text-slate-500 dark:text-slate-300" aria-hidden="true" />
        <div class="min-w-0">
          <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">{{ title }}</h3>
          <p v-if="subtitle" class="text-[12.5px] leading-normal text-slate-500 dark:text-slate-300/80 truncate">{{ subtitle }}</p>
        </div>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <slot name="actions" />
        <span
          v-if="badge"
          class="inline-flex items-center h-6 px-2.5 rounded-md bg-slate-100 text-slate-600 dark:bg-white/[0.08] dark:text-slate-200 text-xs font-semibold whitespace-nowrap"
        >{{ badge }}</span>
        <Link
          v-if="href"
          :href="href"
          :prefetch="!href.includes('/ai-tutor')"
          cache-for="30s"
          class="nav-motion h-8 px-3 rounded-full border border-violet-200 bg-violet-50 dark:border-violet-400/30 dark:bg-violet-400/10 inline-flex items-center text-[13px] font-medium whitespace-nowrap text-[#6a3df0] dark:text-[#b9a5ff] hover:bg-violet-100 dark:hover:bg-violet-400/20 transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#7045F5]"
        >{{ hrefLabel || title }}</Link>
      </div>
    </header>
    <div :class="['flex-1 flex flex-col px-4 sm:px-6 pb-4 sm:pb-6', bodyClass || 'pt-4']">
      <slot />
    </div>
  </section>
</template>
