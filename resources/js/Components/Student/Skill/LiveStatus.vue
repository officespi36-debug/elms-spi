<script setup lang="ts">
// What is happening right now: a glowing dot and a light that moves over the words.
defineProps<{ text: string }>()
</script>

<template>
  <p class="flex items-center gap-3 py-1 text-[15px] leading-relaxed" role="status" data-live><span class="dot nav-motion" aria-hidden="true" /><span class="words nav-motion">{{ text }}</span></p>
</template>

<style scoped>
.dot { width: 14px; height: 14px; flex-shrink: 0; border-radius: 999px; background: linear-gradient(150deg, #2b6bff, #7a7dff 60%, #7fd4ff); background-size: 220% 220%; animation: dot 1.6s ease-in-out infinite; }
.words { background: linear-gradient(90deg, var(--d-muted) 0 38%, var(--d-ink) 50%, var(--d-muted) 62% 100%) 100% 0 / 260% 100%; -webkit-background-clip: text; background-clip: text; color: transparent; animation: words 1.9s linear infinite; }
@keyframes dot { 0%, 100% { background-position: 0 0; transform: scale(.86); } 50% { background-position: 100% 100%; transform: scale(1.06); } }
@keyframes words { to { background-position: -30% 0; } }
@media (forced-colors: active) { .words { color: CanvasText; background: none; } }
</style>
