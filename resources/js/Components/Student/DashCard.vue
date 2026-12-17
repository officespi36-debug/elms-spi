<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'

// Framed dashboard card: real SVG/Lucide icon tile + title/subtitle header, optional badge and "open" link, body slot.
withDefaults(
  defineProps<{
    title: string
    subtitle?: string
    icon?: any
    iconSrc?: string
    tone?: string
    badge?: string | null
    href?: string
    hrefLabel?: string
    bodyClass?: string
  }>(),
  {
    subtitle: '',
    icon: undefined,
    iconSrc: '',
    tone: 'bg-slate-100 text-slate-600 dark:bg-white/[0.07] dark:text-slate-300',
    badge: null,
    href: '',
    hrefLabel: '',
    bodyClass: '',
  }
)
</script>

<template>
  <section class="flex flex-col min-w-0 bg-white dark:bg-[#1e293b] border border-slate-200/90 dark:border-white/[0.12] ring-1 ring-slate-900/[0.03] dark:ring-white/[0.04] rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04),0_8px_24px_-12px_rgba(15,23,42,0.1)] dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.08),0_12px_28px_-12px_rgba(2,6,23,0.55)] hover:border-slate-300/90 dark:hover:border-white/[0.18] hover:shadow-[0_12px_28px_-12px_rgba(15,23,42,0.14)] transition-[border-color,box-shadow,background-color] duration-200">
    <header class="flex items-start justify-between gap-3 px-4 sm:px-5 pt-4 pb-3.5 border-b border-slate-100 dark:border-white/[0.07]">
      <div class="flex items-center gap-3 min-w-0">
        <span
          v-if="iconSrc"
          class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-slate-50 dark:bg-white/[0.08] border border-slate-200/75 dark:border-white/[0.1] shadow-[0_1px_2px_rgba(15,23,42,0.05)] p-1.5"
        >
          <img :src="iconSrc" alt="" loading="lazy" decoding="async" class="w-full h-full object-contain" aria-hidden="true" />
        </span>
        <span v-else-if="icon" class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-slate-100 text-slate-600 dark:bg-white/[0.07] dark:text-slate-300 border border-slate-200/70 dark:border-white/[0.08]">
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
