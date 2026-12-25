<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { CalendarClock, Play } from 'lucide-vue-next'
import CodeLogo from './CodeLogo.vue'

// Beside the greeting: the E-LMS logo in code, and what to do next.
interface NextItem { label: string; title: string; note: string; href: string; urgent?: boolean }
defineProps<{ heading: string; lesson: NextItem; deadline: NextItem | null; noDeadline: string }>()
</script>

<template>
  <div class="relative h-[500px]">
    <div class="absolute inset-x-0 bottom-0 top-12 flex flex-col overflow-hidden rounded-[20px] border border-[#2a2e37] bg-[#0b0c0f]" aria-hidden="true">
      <div class="flex h-12 shrink-0 items-center gap-2 border-b border-[#2a2e37] bg-[#14161b] px-5">
        <span class="size-3 rounded-full bg-[#ff5c38]"></span><span class="size-3 rounded-full bg-[#3b3f48]"></span><span class="size-3 rounded-full bg-[#3b3f48]"></span>
        <span class="ml-3 rounded-lg border border-[#2a2e37] px-3 py-1 font-mono text-xs text-[#c9ccd2]">spilms.tech</span>
      </div>
      <div class="flex flex-1 items-center pl-[6%]"><CodeLogo class="w-[min(330px,58%)]" /></div>
    </div>

    <section class="absolute -right-2 top-0 w-[290px] rounded-[18px] border border-[#3a3f4a] bg-[#1b1f26] p-4 shadow-[0_24px_44px_-20px_#000]" :aria-label="heading">
      <p class="px-1 text-[13px] leading-relaxed text-[#a4a7ae]">{{ heading }}</p>
      <template v-for="(item, i) in [lesson, deadline]" :key="i">
        <Link v-if="item" :href="item.href" prefetch cache-for="30s" class="next nav-motion mt-3 flex items-start gap-3 rounded-[13px] border bg-[#14171c] p-3 transition-colors" :class="i ? 'border-[#3a3f4a]' : 'border-[#ff5c38]'">
          <span class="grid size-9 shrink-0 place-items-center rounded-[10px]" :class="i ? 'bg-[#252932] text-[#f4f3f1]' : 'bg-[#d13c17] text-white'"><component :is="i ? CalendarClock : Play" class="size-[18px]" :stroke-width="1.8" aria-hidden="true" /></span>
          <span class="min-w-0 flex-1">
            <span class="block text-xs leading-relaxed text-[#a4a7ae]">{{ item.label }}</span>
            <span class="line-clamp-2 text-sm font-medium leading-relaxed text-[#f4f3f1]">{{ item.title }}</span>
            <span class="mt-0.5 block truncate text-xs leading-relaxed" :class="item.urgent ? 'text-[#ff7a5c]' : 'text-[#a4a7ae]'">{{ item.note }}</span>
          </span>
        </Link>
        <p v-else class="mt-3 px-1 text-[13px] leading-relaxed text-[#a4a7ae]">{{ noDeadline }}</p>
      </template>
    </section>
  </div>
</template>

<style scoped>
.next:is(:hover, :focus-visible) { border-color: #ff5c38; }
</style>
