<script setup lang="ts">
// One hand-drawn icon family for the dashboard KPI cards: white bodies, details cut out in the
// card's own colour (--kpi), and a single gold accent. Every icon therefore stays crisp on every hue.
export type KpiIconName =
  | 'enrolled'
  | 'in_progress'
  | 'completed'
  | 'study_time'
  | 'quiz'
  | 'certificates'
  | 'streak'
  | 'upcoming'

defineProps<{ name: KpiIconName }>()

const GOLD = '#FFCF70'
const CUT = 'var(--kpi)'
</script>

<template>
  <svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false">
    <!-- Book with a bookmark -->
    <g v-if="name === 'enrolled'">
      <path d="M8 10a6 6 0 0 1 6-6h24a2 2 0 0 1 2 2v30H14a6 6 0 0 0-6 6V10Z" fill="#fff" />
      <path d="M14 36h26v8H14a4 4 0 0 1 0-8Z" fill="#fff" fill-opacity=".62" />
      <path d="M27 4h8v15.2a.8.8 0 0 1-1.3.6L31 17.6l-2.7 2.2a.8.8 0 0 1-1.3-.6V4Z" :fill="GOLD" />
      <path d="M15 14h7M15 20h7" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
    </g>

    <!-- Lesson player with its progress line -->
    <g v-else-if="name === 'in_progress'">
      <rect x="4" y="7" width="40" height="27" rx="5" fill="#fff" />
      <path d="M20.5 15.3a1.4 1.4 0 0 1 2.1-1.2l8.2 5.2a1.4 1.4 0 0 1 0 2.4l-8.2 5.2a1.4 1.4 0 0 1-2.1-1.2V15.3Z" :fill="CUT" />
      <path d="M6 41h36" stroke="#fff" stroke-opacity=".45" stroke-width="4" stroke-linecap="round" />
      <path d="M6 41h21" :stroke="GOLD" stroke-width="4" stroke-linecap="round" />
    </g>

    <!-- Full ring closed around a check -->
    <g v-else-if="name === 'completed'">
      <circle cx="24" cy="24" r="19" :stroke="GOLD" stroke-width="3.6" />
      <circle cx="24" cy="24" r="14.5" fill="#fff" />
      <path d="m17.8 24.4 4.3 4.3 8.3-9" :stroke="CUT" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    <!-- Stopwatch -->
    <g v-else-if="name === 'study_time'">
      <path d="M20 4.5h8M24 5v5" :stroke="GOLD" stroke-width="3.6" stroke-linecap="round" />
      <path d="m37.8 12.2 2.7-2.7" stroke="#fff" stroke-width="3.6" stroke-linecap="round" />
      <circle cx="24" cy="27" r="17" fill="#fff" />
      <path d="M24 27V14.5A12.5 12.5 0 0 1 36.5 27H24Z" :fill="GOLD" />
      <path d="M24 17.5V27l5.8 4.6" :stroke="CUT" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    <!-- Answer sheet -->
    <g v-else-if="name === 'quiz'">
      <path d="M8 9a5 5 0 0 1 5-5h16l11 11v24a5 5 0 0 1-5 5H13a5 5 0 0 1-5-5V9Z" fill="#fff" />
      <path d="M29 4l11 11h-8a3 3 0 0 1-3-3V4Z" :fill="GOLD" />
      <path d="m14.5 22.5 2.2 2.2 4-4.2M14.5 33.5l2.2 2.2 4-4.2" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M26 23h7.5M26 34h7.5" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
    </g>

    <!-- Certificate with a gold seal -->
    <g v-else-if="name === 'certificates'">
      <rect x="3" y="7" width="42" height="29" rx="4.5" fill="#fff" />
      <path d="M10 15h17M10 21.5h12M10 28h8" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
      <path d="M29 32h10v12.2a.8.8 0 0 1-1.25.66L34 42.3l-3.75 2.56A.8.8 0 0 1 29 44.2V32Z" :fill="GOLD" :stroke="CUT" stroke-width="1.8" />
      <circle cx="34" cy="27" r="8" :fill="GOLD" :stroke="CUT" stroke-width="2" />
      <circle cx="34" cy="27" r="3" :fill="CUT" />
    </g>

    <!-- Flame -->
    <g v-else-if="name === 'streak'">
      <path d="M25.8 3.6c.9-.9 2.4-.5 2.8.7 1.5 4.8 4.3 7.8 6.9 11.2 2.8 3.6 5 7.5 5 12.8C40.5 37.5 33.2 45 24 45S7.5 37.6 7.5 28.5c0-5.7 2.7-10.2 6.3-13.7.9-.9 2.4-.3 2.7.9.4 1.7 1.1 3.2 2.3 4.3 3.5-4.2 3.8-10 7-16.4Z" fill="#fff" />
      <path d="M24.3 24.4c.5-.6 1.5-.6 2 0 2.7 3 5.7 5.7 5.7 10.1 0 4.2-3.5 7.3-8 7.3s-8-3.1-8-7.3c0-2.6 1.1-4.6 2.7-6.2.5-.5 1.4-.3 1.7.4.3.7.7 1.2 1.2 1.6 1.2-1.6 1.5-4.4 2.7-5.9Z" :fill="GOLD" />
    </g>

    <!-- Calendar with one marked day -->
    <g v-else>
      <path d="M14.5 4v7M33.5 4v7" stroke="#fff" stroke-width="4" stroke-linecap="round" />
      <path d="M5 13a5 5 0 0 1 5-5h28a5 5 0 0 1 5 5v5H5v-5Z" fill="#fff" fill-opacity=".62" />
      <path d="M5 20h38v19a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V20Z" fill="#fff" />
      <g :fill="CUT">
        <rect x="11" y="25" width="5.5" height="5" rx="1.4" />
        <rect x="21.25" y="25" width="5.5" height="5" rx="1.4" />
        <rect x="31.5" y="25" width="5.5" height="5" rx="1.4" />
        <rect x="11" y="34" width="5.5" height="5" rx="1.4" />
      </g>
      <rect x="20" y="32.5" width="18.25" height="8" rx="2.4" :fill="GOLD" />
    </g>
  </svg>
</template>
