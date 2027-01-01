<script setup lang="ts">
// The AI Assistant's robot. It hops once to say hello, keeps hopping while it thinks, and is still beside an answer.
// At small sizes only its head is drawn, large enough to be clear.
// Every moving part carries .nav-motion, so it also moves on computers where Windows animations are off.
import { useId } from 'vue'

withDefaults(defineProps<{ mood?: 'hello' | 'thinking' | 'still'; head?: boolean; talking?: boolean }>(), { mood: 'still' })
const id = useId()
</script>

<template>
  <svg :viewBox="head ? '2 0 92 74' : '0 0 96 112'" fill="none" aria-hidden="true" class="robot" :class="[mood, head && 'head']" :data-robot="mood">
    <defs>
      <linearGradient :id="`${id}-shell`" x1="20" y1="14" x2="76" y2="104" gradientUnits="userSpaceOnUse"><stop stop-color="#B79BFF" /><stop offset=".5" stop-color="#7C7CFF" /><stop offset="1" stop-color="#3E7BFA" /></linearGradient>
      <linearGradient :id="`${id}-pad`" x1="0" y1="32" x2="0" y2="56" gradientUnits="userSpaceOnUse"><stop stop-color="#5B5BEA" /><stop offset="1" stop-color="#2F62DB" /></linearGradient>
      <linearGradient :id="`${id}-visor`" x1="48" y1="27" x2="48" y2="62" gradientUnits="userSpaceOnUse"><stop stop-color="#232A52" /><stop offset="1" stop-color="#0E1230" /></linearGradient>
      <linearGradient :id="`${id}-eye`" x1="0" y1="36" x2="0" y2="50" gradientUnits="userSpaceOnUse"><stop stop-color="#B8FFF3" /><stop offset="1" stop-color="#3FE0D0" /></linearGradient>
      <linearGradient :id="`${id}-lamp`" x1="43" y1="1" x2="54" y2="13" gradientUnits="userSpaceOnUse"><stop stop-color="#FFC94D" /><stop offset="1" stop-color="#F2562B" /></linearGradient>
    </defs>
    <ellipse v-if="!head" class="nav-motion shadow" cx="48" cy="108" rx="21" ry="3" fill="currentColor" opacity=".16" />
    <g class="nav-motion body">
      <path d="M48 11v9" stroke="#8E8BFF" stroke-width="4" stroke-linecap="round" />
      <circle class="nav-motion lamp" cx="48" cy="7" r="5.6" :fill="`url(#${id}-lamp)`" />
      <circle cx="46.200" cy="5" r="1.600" fill="#fff" opacity=".85" />
      <template v-if="!head">
        <path d="M22 80c-5 1-8 5-8 10.500a4 4 0 0 0 8 0Z" :fill="`url(#${id}-pad)`" />
        <path class="nav-motion hand" d="M74 80c5 1 8 5 8 10.500a4 4 0 0 1-8 0Z" :fill="`url(#${id}-pad)`" />
        <path d="M28 76h40a5 5 0 0 1 5 5v7c0 9-7 16-16 16H39c-9 0-16-7-16-16v-7a5 5 0 0 1 5-5Z" :fill="`url(#${id}-shell)`" />
        <rect x="36" y="83" width="24" height="12" rx="6" fill="#fff" opacity=".2" />
        <circle cx="43" cy="89" r="2.400" fill="#8CF5E4" /><circle cx="53" cy="89" r="2.400" fill="#FFC94D" />
      </template>
      <rect x="4" y="33" width="13" height="23" rx="6.500" :fill="`url(#${id}-pad)`" /><rect x="79" y="33" width="13" height="23" rx="6.500" :fill="`url(#${id}-pad)`" />
      <rect x="11" y="18" width="74" height="54" rx="21" :fill="`url(#${id}-shell)`" />
      <path d="M31 22.500h27" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".45" />
      <rect x="19" y="27" width="58" height="36" rx="15" :fill="`url(#${id}-visor)`" />
      <path d="M27 38c1-4 4-6.500 8-6.500" stroke="#fff" stroke-width="2.200" stroke-linecap="round" opacity=".28" />
      <g class="nav-motion eyes" :fill="`url(#${id}-eye)`"><rect x="31.500" y="36" width="8.500" height="13" rx="4.250" /><rect x="56" y="36" width="8.500" height="13" rx="4.250" /><circle cx="37.300" cy="39.400" r="1.500" fill="#fff" /><circle cx="61.800" cy="39.400" r="1.500" fill="#fff" /></g>
      <ellipse v-if="talking" class="nav-motion talk" cx="48" cy="54.500" rx="5.500" ry="4" fill="#5FEBDC" data-talking />
      <path v-else d="M42.500 52.500q5.500 5.500 11 0" stroke="#5FEBDC" stroke-width="3" stroke-linecap="round" />
      <g fill="#FF8FB3" opacity=".7"><ellipse cx="28" cy="53" rx="3.400" ry="2" /><ellipse cx="68" cy="53" rx="3.400" ry="2" /></g>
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
.head.thinking .body { animation-name: nod; }

.talk { transform-box: fill-box; transform-origin: center; animation: talk .26s ease-in-out infinite alternate; }
@keyframes talk { from { transform: scale(.75, .25); } }
@keyframes hop {
  0% { transform: none; }
  14% { transform: scale(1.07, .9); }
  42% { transform: translateY(-20px) scale(.96, 1.04); }
  64% { transform: scale(1.06, .92); }
  80% { transform: translateY(-4px); }
  100% { transform: none; }
}
@keyframes shrink { 0%, 14%, 64%, 100% { transform: none; } 42% { transform: scaleX(.6); } 80% { transform: scaleX(.88); } }
@keyframes bounce { 0%, 100% { transform: scale(1.04, .95); } 50% { transform: translateY(-10px) scale(.98, 1.02); } }
@keyframes nod { 0%, 100% { transform: none; } 50% { transform: translateY(-5px); } }
@keyframes shrink-soft { 0%, 100% { transform: none; } 50% { transform: scaleX(.7); } }
@keyframes wave { 0%, 100% { transform: none; } 20%, 60% { transform: rotate(-150deg); } 40%, 80% { transform: rotate(-115deg); } }
@keyframes blink { 0%, 94%, 100% { transform: none; } 97% { transform: scaleY(.1); } }
@keyframes glow { 0%, 100% { opacity: .55; } 50% { opacity: 1; } }
@keyframes look { 0%, 20%, 100% { transform: none; } 35%, 50% { transform: translateX(-3px); } 65%, 85% { transform: translateX(3px); } }
</style>
