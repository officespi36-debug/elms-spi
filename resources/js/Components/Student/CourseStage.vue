<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, Play } from 'lucide-vue-next'

// The course picture standing in front of the certificate it leads to.
const props = defineProps<{
  title: string
  image?: string | null
  href?: string | null
  progress: number
  lang: 'km' | 'en'
}>()

const FALLBACK = '/images/courses/default-study-book.png'
const km = computed(() => props.lang === 'km')
const onImgError = (e: Event) => {
  const img = e.target as HTMLImageElement
  if (!img.src.endsWith(FALLBACK)) img.src = FALLBACK
}
</script>

<template>
  <div class="stage relative mx-auto w-full max-w-[600px]">
    <div class="stage-paper absolute inset-x-[11%] inset-y-0 flex flex-col justify-between rounded-[18px] p-2" aria-hidden="true">
      <div class="flex h-full flex-col justify-between rounded-[12px] border border-(color:--d-paper-line) px-4 py-3.5 sm:px-6 sm:py-5">
        <div class="flex items-center gap-3">
          <img :src="'/images/logo.png'" alt="" class="stage-seal size-8 shrink-0 rounded-full object-cover sm:size-12" />
          <div class="min-w-0">
            <p class="truncate text-sm leading-relaxed text-(color:--d-ink) sm:text-lg">{{ km ? 'វិញ្ញាបនបត្របញ្ចប់វគ្គសិក្សា' : 'Certificate of completion' }}</p>
            <p class="truncate text-xs leading-relaxed text-(color:--d-muted) sm:text-[13px]">{{ title }}</p>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <span class="h-1 flex-1 overflow-hidden rounded-full bg-(--d-paper-line)"><span class="block h-full bg-(--d-accent)" :style="{ width: progress + '%' }"></span></span>
          <span class="text-xs tabular-nums text-(color:--d-ink) sm:text-[13px]">{{ km ? `រៀនបាន ${progress}%` : `${progress}% done` }}</span>
          <Award class="size-6 shrink-0 text-(color:--d-accent) sm:size-8" :stroke-width="1.4" />
        </div>
      </div>
    </div>

    <component
      :is="href ? Link : 'div'"
      v-bind="href ? { href, 'aria-label': title } : {}"
      class="stage-front shot absolute inset-x-0 block overflow-hidden rounded-[20px] border border-(color:--d-line-strong) bg-(--d-raised)"
    >
      <img :src="image || FALLBACK" alt="" fetchpriority="high" decoding="async" class="nav-motion absolute inset-0 size-full object-cover transition-[filter] duration-300" @error="onImgError" />
      <span class="stage-play absolute inset-0 z-[2] m-auto grid size-16 place-items-center rounded-full border-2 border-white/80 bg-black/70 text-white sm:size-24">
        <Play class="ml-1 size-6 fill-current sm:size-9" aria-hidden="true" />
      </span>
    </component>
  </div>
</template>

<style scoped>
.stage { aspect-ratio: 6 / 5.2; perspective: 1500px; }
.stage-paper {
  background: var(--d-paper);
  border: 1px solid var(--d-paper-line);
  transform: rotateY(-9deg) rotateX(3deg);
}
.stage-front {
  top: 21%;
  bottom: 17%;
  box-shadow: 0 26px 50px -22px rgb(0 0 0 / .55);
  transform: rotateY(-9deg) rotateX(3deg) translateZ(30px);
}
.stage-front.shot::after { background: linear-gradient(to bottom, transparent 60%, rgb(0 0 0 / .45)); }
.stage-play { transition: background-color .2s; }
.stage-front:is(:hover, :focus-visible) .stage-play { background: var(--d-accent-fill); }
.stage-seal { box-shadow: 0 0 0 3px var(--d-paper-line); }
</style>
