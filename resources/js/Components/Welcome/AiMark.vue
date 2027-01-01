<script setup lang="ts">
import { useId } from 'vue'

// The mark of E-LMS AI, drawn in the page itself so that it is there from the first moment.
defineProps<{ state: 'working' | 'done' | 'plain' }>()
const id = useId()
</script>

<template>
  <svg viewBox="0 0 120 120" width="120" height="120" class="size-[120px] shrink-0" aria-hidden="true" :data-ai-mark="state">
    <defs>
      <linearGradient :id="id" x1="28" y1="20" x2="92" y2="100" gradientUnits="userSpaceOnUse"><stop stop-color="#c58cff" /><stop offset="1" stop-color="#6a5cf5" /></linearGradient>
    </defs>
    <circle cx="60" cy="60" r="55" fill="none" stroke="var(--d-raised)" stroke-width="5" />
    <circle v-if="state === 'working'" class="ai-arc nav-motion" cx="60" cy="60" r="55" fill="none" stroke="#9a78ff" stroke-width="5" stroke-linecap="round" pathLength="100" stroke-dasharray="26 74" />
    <circle v-else-if="state === 'done'" cx="60" cy="60" r="55" fill="none" stroke="#22a455" stroke-width="5" />
    <circle cx="60" cy="60" r="44" :fill="`url(#${id})`" />
    <g fill="#fff">
      <path d="M54 36C57.400 53 62 57.600 79 61C62 64.400 57.400 69 54 86C50.600 69 46 64.400 29 61C46 57.600 50.600 53 54 36Z" />
      <path class="ai-star nav-motion" d="M78 33C79.500 40.500 81.500 42.500 89 44C81.500 45.500 79.500 47.500 78 55C76.500 47.500 74.500 45.500 67 44C74.500 42.500 76.500 40.500 78 33Z" />
      <path class="ai-star is-late nav-motion" d="M77 70C78 75 79.300 76.300 84 77.300C79.300 78.300 78 79.600 77 84.600C76 79.600 74.700 78.300 70 77.300C74.700 76.300 76 75 77 70Z" opacity=".85" />
    </g>
    <g v-if="state === 'done'"><circle cx="99" cy="97" r="17" fill="var(--d-canvas)" /><circle cx="99" cy="97" r="13.500" fill="#15803d" /><path d="m93 97.400 4.200 4.200 8-8.400" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" /></g>
  </svg>
</template>

<style scoped>
.ai-arc { transform-origin: 60px 60px; animation: ai-turn 1.1s linear infinite; }
[data-ai-mark='working'] .ai-star { animation: ai-twinkle 1.6s ease-in-out infinite; }
[data-ai-mark='working'] .is-late { animation-delay: .8s; }
@keyframes ai-turn { to { transform: rotate(360deg); } }
@keyframes ai-twinkle { 50% { opacity: .35; } }
</style>
