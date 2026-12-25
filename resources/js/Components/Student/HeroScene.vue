<script setup lang="ts">
import { computed } from 'vue'
import CodeLogo from './CodeLogo.vue'
import type { PlatformInfo } from './platform'

// Beside the greeting: the E-LMS logo in code, and the real parts SPILMS runs on.
const props = defineProps<{ platform: PlatformInfo }>()
const part = (name: string, logo: string) => ({ name, src: `/images/tech/${logo}.svg` })
const top = [part('Web', 'vue'), part('Mobile', 'pwa')]
const bottom = computed(() => [part('Security', 'cloudflare'), part('Database', props.platform.database === 'pgsql' ? 'postgresql' : 'mysql')])
</script>

<template>
  <div class="scene relative h-[500px]" aria-hidden="true">
    <div class="absolute inset-x-0 bottom-0 top-12 flex flex-col overflow-hidden rounded-[20px] border border-[#2a2e37] bg-[#0b0c0f]">
      <div class="flex h-12 shrink-0 items-center gap-2 border-b border-[#2a2e37] bg-[#14161b] px-5">
        <span class="size-3 rounded-full bg-[#ff5c38]"></span><span class="size-3 rounded-full bg-[#3b3f48]"></span><span class="size-3 rounded-full bg-[#3b3f48]"></span>
        <span class="ml-3 rounded-lg border border-[#2a2e37] px-3 py-1 font-mono text-xs text-[#c9ccd2]">spilms.tech</span>
      </div>
      <div class="flex flex-1 items-center pl-[6%]"><CodeLogo class="w-[min(330px,58%)]" /></div>
    </div>

    <div class="absolute -right-2 top-0 w-[268px] rounded-[18px] border border-[#3a3f4a] bg-[#1b1f26] p-4 shadow-[0_24px_44px_-20px_#000]">
      <p class="text-[13px] text-[#a4a7ae]">System architecture</p>
      <div class="mt-3 grid grid-cols-2 gap-3">
        <span v-for="p in top" :key="p.name" class="node"><img :src="p.src" alt="" />{{ p.name }}</span>
      </div>
      <svg viewBox="0 0 236 28" class="block w-full" fill="none" stroke="#5b606b"><path d="M56 0V7Q56 14 63 14H111Q118 14 118 21V28M180 0V7Q180 14 173 14H125Q118 14 118 21" /></svg>
      <span class="node mx-auto w-[118px] !border-[#ff5c38]"><img :src="'/images/tech/laravel.svg'" alt="" />API</span>
      <svg viewBox="0 0 236 28" class="block w-full" fill="none" stroke="#5b606b"><path d="M118 0V7Q118 14 111 14H63Q56 14 56 21V28M118 7Q118 14 125 14H173Q180 14 180 21V28" /></svg>
      <div class="grid grid-cols-2 gap-3">
        <span v-for="p in bottom" :key="p.name" class="node"><img :src="p.src" alt="" />{{ p.name }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.node {
  display: flex; align-items: center; gap: 8px; height: 40px; padding: 0 10px;
  border: 1px solid #3a3f4a; border-radius: 11px; background: #14171c;
  color: #f4f3f1; font-size: 13px; font-weight: 500;
}
.node img { width: 24px; height: 24px; padding: 3px; border-radius: 7px; background: #fff; object-fit: contain; }
</style>
