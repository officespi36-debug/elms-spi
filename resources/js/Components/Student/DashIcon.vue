<script setup lang="ts">
// One hand-drawn icon family for the dashboard and the student menu. Three surfaces:
// - solid: on a coloured KPI card. White body, details cut out in the card colour (--kpi).
// - paper: on a white or navy card. Body in the topic's own colour, details cut out in the card surface.
// - nav: in the navy menu. The menu row decides the colours (--nav-icon, --nav-cut).
// A topic keeps its colour everywhere: the KPI row, its own section and the menu.
import { DASH_HUES, type DashIconName } from '@/Components/Student/dashIcons'

withDefaults(defineProps<{ name: DashIconName; surface?: 'solid' | 'paper' | 'nav' }>(), { surface: 'paper' })

const BODY = 'var(--icon-body)'
const CUT = 'var(--icon-cut)'
const GOLD = 'var(--icon-gold)'
</script>

<template>
  <svg
    viewBox="0 0 48 48"
    fill="none"
    aria-hidden="true"
    focusable="false"
    :class="`dash-icon-${surface}`"
    :style="{ '--hue': DASH_HUES[name].light, '--hue-dark': DASH_HUES[name].dark }"
  >
    <!-- Book with a bookmark -->
    <g v-if="name === 'enrolled'">
      <path d="M8 10a6 6 0 0 1 6-6h24a2 2 0 0 1 2 2v30H14a6 6 0 0 0-6 6V10Z" :fill="BODY" />
      <path d="M14 36h26v8H14a4 4 0 0 1 0-8Z" :fill="BODY" fill-opacity=".62" />
      <path d="M27 4h8v15.2a.8.8 0 0 1-1.3.6L31 17.6l-2.7 2.2a.8.8 0 0 1-1.3-.6V4Z" :fill="GOLD" />
      <path d="M15 14h7M15 20h7" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
    </g>

    <!-- Lesson player with its progress line -->
    <g v-else-if="name === 'in_progress'">
      <rect x="4" y="7" width="40" height="27" rx="5" :fill="BODY" />
      <path d="M20.5 15.3a1.4 1.4 0 0 1 2.1-1.2l8.2 5.2a1.4 1.4 0 0 1 0 2.4l-8.2 5.2a1.4 1.4 0 0 1-2.1-1.2V15.3Z" :fill="CUT" />
      <path d="M6 41h36" :stroke="BODY" stroke-opacity=".45" stroke-width="4" stroke-linecap="round" />
      <path d="M6 41h21" :stroke="GOLD" stroke-width="4" stroke-linecap="round" />
    </g>

    <!-- Full ring closed around a check -->
    <g v-else-if="name === 'completed'">
      <circle cx="24" cy="24" r="19" :stroke="GOLD" stroke-width="3.6" />
      <circle cx="24" cy="24" r="14.5" :fill="BODY" />
      <path d="m17.8 24.4 4.3 4.3 8.3-9" :stroke="CUT" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    <!-- Stopwatch -->
    <g v-else-if="name === 'study_time'">
      <path d="M20 4.5h8M24 5v5" :stroke="GOLD" stroke-width="3.6" stroke-linecap="round" />
      <path d="m37.8 12.2 2.7-2.7" :stroke="BODY" stroke-width="3.6" stroke-linecap="round" />
      <circle cx="24" cy="27" r="17" :fill="BODY" />
      <path d="M24 27V14.5A12.5 12.5 0 0 1 36.5 27H24Z" :fill="GOLD" />
      <path d="M24 17.5V27l5.8 4.6" :stroke="CUT" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    <!-- Answer sheet -->
    <g v-else-if="name === 'quiz'">
      <path d="M8 9a5 5 0 0 1 5-5h16l11 11v24a5 5 0 0 1-5 5H13a5 5 0 0 1-5-5V9Z" :fill="BODY" />
      <path d="M29 4l11 11h-8a3 3 0 0 1-3-3V4Z" :fill="GOLD" />
      <path d="m14.5 22.5 2.2 2.2 4-4.2M14.5 33.5l2.2 2.2 4-4.2" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M26 23h7.5M26 34h7.5" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
    </g>

    <!-- Certificate with a gold seal -->
    <g v-else-if="name === 'certificates'">
      <rect x="3" y="7" width="42" height="29" rx="4.5" :fill="BODY" />
      <path d="M10 15h17M10 21.5h12M10 28h8" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
      <path d="M29 32h10v12.2a.8.8 0 0 1-1.25.66L34 42.3l-3.75 2.56A.8.8 0 0 1 29 44.2V32Z" :fill="GOLD" :stroke="CUT" stroke-width="1.8" />
      <circle cx="34" cy="27" r="8" :fill="GOLD" :stroke="CUT" stroke-width="2" />
      <circle cx="34" cy="27" r="3" :fill="CUT" />
    </g>

    <!-- Flame -->
    <g v-else-if="name === 'streak'">
      <path d="M25.8 3.6c.9-.9 2.4-.5 2.8.7 1.5 4.8 4.3 7.8 6.9 11.2 2.8 3.6 5 7.5 5 12.8C40.5 37.5 33.2 45 24 45S7.5 37.6 7.5 28.5c0-5.7 2.7-10.2 6.3-13.7.9-.9 2.4-.3 2.7.9.4 1.7 1.1 3.2 2.3 4.3 3.5-4.2 3.8-10 7-16.4Z" :fill="BODY" />
      <path d="M24.3 24.4c.5-.6 1.5-.6 2 0 2.7 3 5.7 5.7 5.7 10.1 0 4.2-3.5 7.3-8 7.3s-8-3.1-8-7.3c0-2.6 1.1-4.6 2.7-6.2.5-.5 1.4-.3 1.7.4.3.7.7 1.2 1.2 1.6 1.2-1.6 1.5-4.4 2.7-5.9Z" :fill="GOLD" />
    </g>

    <!-- Calendar with one marked day -->
    <g v-else-if="name === 'upcoming'">
      <path d="M14.5 4v7M33.5 4v7" :stroke="BODY" stroke-width="4" stroke-linecap="round" />
      <path d="M5 13a5 5 0 0 1 5-5h28a5 5 0 0 1 5 5v5H5v-5Z" :fill="BODY" fill-opacity=".62" />
      <path d="M5 20h38v19a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V20Z" :fill="BODY" />
      <g :fill="CUT">
        <rect x="11" y="25" width="5.5" height="5" rx="1.4" />
        <rect x="21.25" y="25" width="5.5" height="5" rx="1.4" />
        <rect x="31.5" y="25" width="5.5" height="5" rx="1.4" />
        <rect x="11" y="34" width="5.5" height="5" rx="1.4" />
      </g>
      <rect x="20" y="32.5" width="18.25" height="8" rx="2.4" :fill="GOLD" />
    </g>

    <!-- Target -->
    <g v-else-if="name === 'goals'">
      <circle cx="23" cy="25" r="19" :fill="BODY" />
      <circle cx="23" cy="25" r="11.5" :stroke="CUT" stroke-width="3" />
      <circle cx="23" cy="25" r="4.2" :fill="CUT" />
      <path d="M23 25 38 10" :stroke="GOLD" stroke-width="3.6" stroke-linecap="round" />
      <path d="M36 4.5v7.5h7.5" :stroke="GOLD" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    <!-- Clock turned back -->
    <g v-else-if="name === 'recent'">
      <circle cx="26" cy="25" r="18" :fill="BODY" />
      <path d="M26 15v10.5l7 4.2" :stroke="CUT" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M3.5 13.5 8 21l7.5-4.5" :stroke="GOLD" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    <!-- Four doors, one of them marked -->
    <g v-else-if="name === 'shortcuts'">
      <rect x="5" y="5" width="17" height="17" rx="4.5" :fill="BODY" />
      <rect x="26" y="5" width="17" height="17" rx="4.5" :fill="GOLD" />
      <rect x="5" y="26" width="17" height="17" rx="4.5" :fill="BODY" />
      <rect x="26" y="26" width="17" height="17" rx="4.5" :fill="BODY" />
    </g>

    <!-- Folder with a page in it -->
    <g v-else-if="name === 'materials'">
      <path d="M4 12a5 5 0 0 1 5-5h8.5a4 4 0 0 1 3.1 1.5L23 11.5h16a5 5 0 0 1 5 5V20H4v-8Z" :fill="BODY" fill-opacity=".62" />
      <rect x="11" y="13" width="26" height="14" rx="2.5" :fill="GOLD" />
      <path d="M4 21h40v15a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V21Z" :fill="BODY" />
      <path d="M15 31h18" :stroke="CUT" stroke-width="2.8" stroke-linecap="round" />
    </g>

    <!-- Panels of the dashboard -->
    <g v-else-if="name === 'home'">
      <rect x="5" y="5" width="17" height="22" rx="4.5" :fill="BODY" />
      <rect x="26" y="5" width="17" height="13" rx="4.5" :fill="GOLD" />
      <rect x="5" y="31" width="17" height="12" rx="4.5" :fill="BODY" fill-opacity=".62" />
      <rect x="26" y="22" width="17" height="21" rx="4.5" :fill="BODY" />
    </g>

    <!-- Bell with a gold clapper -->
    <g v-else-if="name === 'bell'">
      <path d="M17 38h14a7 7 0 0 1-14 0Z" :fill="GOLD" />
      <path d="M24 3.5a3 3 0 0 1 3 3v.9A13.6 13.6 0 0 1 37.6 20.7v6.6l4 6.2a2.3 2.3 0 0 1-1.9 3.5H8.3a2.3 2.3 0 0 1-1.9-3.5l4-6.2v-6.6A13.6 13.6 0 0 1 21 7.4v-.9a3 3 0 0 1 3-3Z" :fill="BODY" />
      <path d="M17 22.5v-1.6a7 7 0 0 1 4.6-6.6" :stroke="CUT" stroke-width="2.8" stroke-linecap="round" />
    </g>

    <!-- Envelope closed with a seal -->
    <g v-else-if="name === 'mail'">
      <rect x="4" y="9" width="40" height="31" rx="5" :fill="BODY" />
      <path d="m8 14.5 13.4 11a4.1 4.1 0 0 0 5.2 0l13.4-11" :stroke="CUT" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
      <circle cx="24" cy="26" r="6.2" :fill="GOLD" :stroke="CUT" stroke-width="2.2" />
    </g>

    <!-- Student card -->
    <g v-else-if="name === 'id_card'">
      <rect x="3" y="8" width="42" height="32" rx="5" :fill="BODY" />
      <circle cx="16" cy="19.5" r="4.6" :fill="CUT" />
      <path d="M8.5 33.2a7.5 7.5 0 0 1 15 0 .8.8 0 0 1-.8.8H9.3a.8.8 0 0 1-.8-.8Z" :fill="CUT" />
      <path d="M29.5 18h9" :stroke="GOLD" stroke-width="4" stroke-linecap="round" />
      <path d="M29.5 25.5h9M29.5 32h5.5" :stroke="CUT" stroke-width="2.6" stroke-linecap="round" />
    </g>

    <!-- Gear: eight teeth are one dashed ring (2 x pi x 18 / 8 = 14.14) -->
    <g v-else-if="name === 'gear'">
      <circle cx="24" cy="24" r="18" :stroke="BODY" stroke-width="7" stroke-dasharray="7.6 6.54" stroke-dashoffset="3.8" />
      <circle cx="24" cy="24" r="15.5" :fill="BODY" />
      <circle cx="24" cy="24" r="6.4" :fill="GOLD" :stroke="CUT" stroke-width="2.6" />
    </g>

    <!-- Magnifying glass -->
    <g v-else-if="name === 'search'">
      <path d="m32.5 32.5 9 9" :stroke="GOLD" stroke-width="6.5" stroke-linecap="round" />
      <circle cx="20.5" cy="20.5" r="16.5" :fill="BODY" />
      <circle cx="20.5" cy="20.5" r="10.5" :fill="CUT" />
      <path d="M14.8 20.5a5.7 5.7 0 0 1 5.7-5.7" :stroke="BODY" stroke-width="3" stroke-linecap="round" />
    </g>

    <!-- Three books in a pile -->
    <g v-else-if="name === 'courses'">
      <rect x="9" y="5" width="31" height="11" rx="3" :fill="BODY" fill-opacity=".62" />
      <rect x="5" y="18.5" width="33" height="11" rx="3" :fill="GOLD" />
      <rect x="8" y="32" width="36" height="11" rx="3" :fill="BODY" />
      <path d="M16 5v11M31 18.5v11M16 32v11" :stroke="CUT" stroke-width="3" />
    </g>

    <!-- Columns that rise -->
    <g v-else-if="name === 'progress'">
      <rect x="4" y="27" width="11" height="16" rx="3.2" :fill="BODY" fill-opacity=".62" />
      <rect x="18.5" y="17" width="11" height="26" rx="3.2" :fill="BODY" />
      <rect x="33" y="5" width="11" height="38" rx="3.2" :fill="GOLD" />
    </g>

    <!-- Question mark -->
    <g v-else-if="name === 'question'">
      <rect x="4" y="4" width="40" height="40" rx="11" :fill="BODY" />
      <path d="M17.6 18.4a6.5 6.5 0 1 1 9.5 5.8c-2 1-3.1 2.2-3.1 4.3" :stroke="CUT" stroke-width="4.2" stroke-linecap="round" />
      <circle cx="24" cy="35.4" r="2.9" :fill="CUT" />
    </g>

    <!-- Sheet with a pencil on it -->
    <g v-else-if="name === 'assignment'">
      <rect x="5" y="4" width="32" height="40" rx="5" :fill="BODY" />
      <path d="M12.5 14h17M12.5 22h10M12.5 30h5" :stroke="CUT" stroke-width="3" stroke-linecap="round" />
      <path d="m22.6 37.8 1.6-7.1 13.5-13.5a3.6 3.6 0 0 1 5 0l.5.5a3.6 3.6 0 0 1 0 5L29.7 36.2l-7.1 1.6Z" :fill="GOLD" :stroke="CUT" stroke-width="2.4" stroke-linejoin="round" />
    </g>

    <!-- Trophy -->
    <g v-else-if="name === 'results'">
      <path d="M13 9.5H6.5V12a8.5 8.5 0 0 0 8 8.5M35 9.5h6.5V12a8.5 8.5 0 0 1-8 8.5" :stroke="BODY" stroke-opacity=".62" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M24 28v8" :stroke="BODY" stroke-width="5.5" />
      <path d="M12 6a2 2 0 0 1 2-2h20a2 2 0 0 1 2 2v12a12 12 0 0 1-24 0V6Z" :fill="BODY" />
      <rect x="12" y="35.5" width="24" height="8.5" rx="3" :fill="GOLD" />
    </g>

    <!-- Light bulb -->
    <g v-else-if="name === 'idea'">
      <path d="M24 3a15.5 15.5 0 0 0-9.4 27.8c1.7 1.3 2.7 2.7 2.9 4.2h13c.2-1.5 1.2-2.9 2.9-4.2A15.5 15.5 0 0 0 24 3Z" :fill="BODY" />
      <path d="M16.2 18.5a7.8 7.8 0 0 1 7.8-7.8" :stroke="CUT" stroke-width="3" stroke-linecap="round" />
      <path d="M18 38h12v2.5a4.5 4.5 0 0 1-4.5 4.5h-3a4.5 4.5 0 0 1-4.5-4.5V38Z" :fill="GOLD" />
    </g>

    <!-- Camera -->
    <g v-else-if="name === 'live_class'">
      <rect x="3" y="10" width="28" height="28" rx="6.5" :fill="BODY" />
      <path d="M34 21.2 42.4 15a1.6 1.6 0 0 1 2.6 1.3v15.4a1.6 1.6 0 0 1-2.6 1.3L34 26.8v-5.6Z" :fill="GOLD" />
      <path d="M10.5 18h6" :stroke="CUT" stroke-width="3.4" stroke-linecap="round" />
    </g>

    <!-- Hourglass running out -->
    <g v-else-if="name === 'deadline'">
      <path d="M12 8h24v5.5c0 5.2-7 7.3-7 10.5s7 5.3 7 10.5V40H12v-5.5c0-5.2 7-7.3 7-10.5s-7-5.3-7-10.5V8Z" :fill="BODY" />
      <path d="M17 12.5h14v1.2c0 1.3-1.2 2.3-2.6 3.3h-8.8c-1.4-1-2.6-2-2.6-3.3v-1.2Z" :fill="CUT" />
      <path d="M24 28.5c1.2 2.6 7 3.4 7 7.2H17c0-3.8 5.8-4.6 7-7.2Z" :fill="GOLD" />
      <path d="M10 6h28M10 42h28" :stroke="BODY" stroke-width="5" stroke-linecap="round" />
    </g>

    <!-- Flag on its pole -->
    <g v-else-if="name === 'activity'">
      <path d="M10 5.5v37" :stroke="GOLD" stroke-width="5" stroke-linecap="round" />
      <path d="M15 6h24.6a1.8 1.8 0 0 1 1.5 2.8L36 17l5.1 8.2a1.8 1.8 0 0 1-1.5 2.8H15V6Z" :fill="BODY" />
    </g>

    <!-- Megaphone -->
    <g v-else-if="name === 'megaphone'">
      <path d="M11 29h8.5l2.6 11a2.4 2.4 0 0 1-2.3 3h-3.6a2.4 2.4 0 0 1-2.3-1.8L11 29Z" :fill="BODY" fill-opacity=".62" />
      <path d="M3 17.5a4 4 0 0 1 4-4h10.5L32.3 5a1.8 1.8 0 0 1 2.7 1.6v29.8a1.8 1.8 0 0 1-2.7 1.6l-14.8-8.5H7a4 4 0 0 1-4-4v-8Z" :fill="BODY" />
      <path d="M40.5 14.5a9.5 9.5 0 0 1 0 14" :stroke="GOLD" stroke-width="4.2" stroke-linecap="round" />
    </g>

    <!-- Speech bubble, typing -->
    <g v-else-if="name === 'messages'">
      <path d="M24 5c11.3 0 20 7.2 20 16.7s-8.7 16.7-20 16.7c-2 0-3.9-.2-5.7-.6l-7.7 5a1.3 1.3 0 0 1-2-1.2l.4-7.5C5.9 31 4 26.6 4 21.7 4 12.2 12.7 5 24 5Z" :fill="BODY" />
      <g :fill="CUT">
        <circle cx="14.5" cy="22" r="3.1" />
        <circle cx="24" cy="22" r="3.1" />
      </g>
      <circle cx="33.5" cy="22" r="3.1" :fill="GOLD" />
    </g>

    <!-- Question and answer -->
    <g v-else>
      <path d="M9 5h24a5 5 0 0 1 5 5v14a5 5 0 0 1-5 5H19l-8.3 6.9A1 1 0 0 1 9 35.1V29a5 5 0 0 1-5-5V10a5 5 0 0 1 5-5Z" :fill="BODY" />
      <path d="M12 14h18M12 20.5h11" :stroke="CUT" stroke-width="2.8" stroke-linecap="round" />
      <path d="M42 18.5a4 4 0 0 1 2 3.5v12a4 4 0 0 1-4 4v4.9a.9.9 0 0 1-1.5.7L32 38h-8a4 4 0 0 1-3.3-1.8l3.7-3.2H35a7 7 0 0 0 7-7v-7.5Z" :fill="GOLD" />
    </g>
  </svg>
</template>

<style scoped>
.dash-icon-solid {
  --icon-body: #fff;
  --icon-cut: var(--kpi);
  --icon-gold: #ffcf70;
}
.dash-icon-paper {
  --icon-body: var(--hue);
  --icon-cut: #fff;
  --icon-gold: #f2ab27;
}
.dash-icon-nav {
  --icon-body: var(--nav-icon);
  --icon-cut: var(--nav-cut);
  --icon-gold: #ffcf70;
}
:global(.dark .dash-icon-solid) {
  --icon-body: var(--hue-dark);
}
:global(.dark .dash-icon-paper) {
  --icon-body: var(--hue-dark);
  --icon-cut: #1e293b;
  --icon-gold: #ffcf70;
}
</style>
