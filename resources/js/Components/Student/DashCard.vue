<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'

// White dashboard card: icon tile + title/subtitle header, optional badge and "open" link, body slot.
withDefaults(
  defineProps<{
    title: string
    subtitle?: string
    icon?: any
    tone?: string
    badge?: string | null
    href?: string
    hrefLabel?: string
    bodyClass?: string
  }>(),
  {
    subtitle: '',
    icon: undefined,
    tone: 'bg-slate-100 text-slate-600 dark:bg-white/[0.07] dark:text-slate-300',
    badge: null,
    href: '',
    hrefLabel: '',
    bodyClass: '',
  }
)
</script>

<template>
  <section class="flex flex-col min-w-0 bg-white dark:bg-[#1e293b] border border-slate-200/80 dark:border-white/[0.1] rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_16px_-8px_rgba(2,6,23,0.45)] transition-colors duration-200">
    <header class="flex items-start justify-between gap-3 px-4 sm:px-5 pt-4">
      <div class="flex items-center gap-3 min-w-0">
        <span v-if="icon" class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 bg-slate-100 text-slate-600 dark:bg-white/[0.07] dark:text-slate-300">
          <component :is="icon" class="w-[17px] h-[17px]" aria-hidden="true" />
        </span>
        <div class="min-w-0">
          <h3 class="text-[15px] font-bold text-slate-900 dark:text-white leading-snug truncate">{{ title }}</h3>
          <p v-if="subtitle" class="text-xs text-slate-500 dark:text-slate-300/80 truncate">{{ subtitle }}</p>
        </div>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <slot name="actions" />
        <span
          v-if="badge"
          class="inline-flex items-center h-6 px-2.5 rounded-full bg-slate-100 text-slate-600 dark:bg-white/[0.08] dark:text-slate-200 text-[11px] font-semibold whitespace-nowrap"
        >{{ badge }}</span>
        <Link
          v-if="href"
          :href="href"
          :prefetch="!href.includes('/ai-tutor')"
          cache-for="30s"
          :title="hrefLabel || title"
          :aria-label="hrefLabel || title"
          class="w-7 h-7 rounded-md inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-white/5 dark:hover:text-slate-200 transition-colors"
        >
          <ArrowUpRight class="w-4 h-4" />
        </Link>
      </div>
    </header>
    <div :class="['flex-1 flex flex-col px-4 sm:px-5 pb-4 sm:pb-5', bodyClass || 'pt-4']">
      <slot />
    </div>
  </section>
</template>
