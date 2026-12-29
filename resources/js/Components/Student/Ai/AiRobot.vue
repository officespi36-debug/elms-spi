<script setup lang="ts">
// The AI Assistant's robot. It hops once to say hello, keeps hopping while it thinks, and is still beside an answer.
// Every moving part carries .nav-motion, so it also moves on computers where Windows animations are off.
import { useId } from 'vue'

withDefaults(defineProps<{ mood?: 'hello' | 'thinking' | 'still' }>(), { mood: 'still' })
const id = useId()
</script>

<template>
  <svg viewBox="0 0 64 72" fill="none" aria-hidden="true" class="robot" :class="mood" :data-robot="mood">
    <defs>
      <linearGradient :id="`${id}-shell`" x1="10" y1="12" x2="54" y2="62" gradientUnits="userSpaceOnUse"><stop stop-color="#C08BFF" /><stop offset="1" stop-color="#5F86FF" /></linearGradient>
      <linearGradient :id="`${id}-lamp`" x1="28" y1="1" x2="37" y2="10" gradientUnits="userSpaceOnUse"><stop stop-color="#FFB52E" /><stop offset="1" stop-color="#F2562B" /></linearGradient>
    </defs>
    <ellipse class="nav-motion shadow" cx="32" cy="68.5" rx="14" ry="2.5" fill="currentColor" opacity=".18" />
    <g class="nav-motion body">
      <path d="M32 9v6" stroke="#8E8BFF" stroke-width="3" stroke-linecap="round" />
      <circle class="nav-motion lamp" cx="32" cy="6" r="4.2" :fill="`url(#${id}-lamp)`" />
      <g :fill="`url(#${id}-shell)`">
        <rect x="4" y="24" width="7" height="13" rx="3.5" />
        <rect x="53" y="24" width="7" height="13" rx="3.5" />
        <rect x="9" y="14" width="46" height="33" rx="12" />
        <path d="M21 49.500h22a4 4 0 0 1 4 4V56a8 8 0 0 1-8 8H25a8 8 0 0 1-8-8v-2.500a4 4 0 0 1 4-4Z" />
        <rect x="9.5" y="50.5" width="5.5" height="11" rx="2.75" />
        <rect class="nav-motion hand" x="49" y="50.5" width="5.5" height="11" rx="2.75" />
      </g>
      <rect x="14.5" y="19.5" width="35" height="22" rx="8" fill="#171A33" />
      <g class="nav-motion eyes" fill="#8CF5E4"><rect x="22" y="25" width="5" height="7.5" rx="2.5" /><rect x="37" y="25" width="5" height="7.5" rx="2.5" /></g>
      <path d="M28 35.500q4 3 8 0" stroke="#8CF5E4" stroke-width="2.2" stroke-linecap="round" />
      <circle cx="32" cy="56.5" r="2.6" fill="#fff" opacity=".9" />
    </g>
  </svg>
</template>

<style scoped>
.robot { overflow: visible; }
.body, .shadow, .eyes, .lamp, .hand { transform-box: fill-box; }
.body { transform-origin: 50% 100%; }
.shadow, .eyes, .lamp { transform-origin: center; }
.hand { transform-origin: 50% 10%; }

/* Still, until something happens: only a blink now and then on the first screen. */
.hello .body { animation: hop .95s cubic-bezier(.3, .7, .4, 1) .25s both; }
.hello .shadow { animation: shrink .95s cubic-bezier(.3, .7, .4, 1) .25s both; }
.hello .hand { animation: wave .9s ease-in-out 1s both; }
.hello .eyes { animation: blink 5s linear 2s infinite; }

.thinking .body { animation: bounce .9s ease-in-out infinite; }
.thinking .shadow { animation: shrink-soft .9s ease-in-out infinite; }
.thinking .lamp { animation: glow .9s ease-in-out infinite; }
.thinking .eyes { animation: look 2.7s ease-in-out infinite; }

@keyframes hop {
  0% { transform: none; }
  14% { transform: scale(1.07, .9); }
  42% { transform: translateY(-15px) scale(.96, 1.04); }
  64% { transform: scale(1.06, .92); }
  80% { transform: translateY(-4px); }
  100% { transform: none; }
}
@keyframes shrink { 0%, 14%, 64%, 100% { transform: none; } 42% { transform: scaleX(.6); } 80% { transform: scaleX(.88); } }
@keyframes bounce { 0%, 100% { transform: scale(1.04, .95); } 50% { transform: translateY(-9px) scale(.98, 1.02); } }
@keyframes shrink-soft { 0%, 100% { transform: none; } 50% { transform: scaleX(.7); } }
@keyframes wave { 0%, 100% { transform: none; } 20%, 60% { transform: rotate(-150deg); } 40%, 80% { transform: rotate(-115deg); } }
@keyframes blink { 0%, 94%, 100% { transform: none; } 97% { transform: scaleY(.1); } }
@keyframes glow { 0%, 100% { opacity: .55; } 50% { opacity: 1; } }
@keyframes look { 0%, 20%, 100% { transform: none; } 35%, 50% { transform: translateX(-3px); } 65%, 85% { transform: translateX(3px); } }
</style>
