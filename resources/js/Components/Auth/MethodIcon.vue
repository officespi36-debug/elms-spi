<script setup lang="ts">
import { useId } from 'vue'
// The one icon set of the sign-in pages: each company's own logo, and our own marks in the same round style.
const COLORS: Record<string, string> = {
  call: 'green', done: 'green', clock: 'blue', info: 'blue', warn: 'amber', fail: 'red',
  back: 'violet', code: 'violet', shield: 'violet', scan: 'violet', start: 'blue', close: 'grey',
}
defineProps<{
  name: 'google' | 'github' | 'email' | 'phone' | 'person' | 'call' | 'clock' | 'info' | 'done' | 'warn' | 'fail'
    | 'back' | 'code' | 'shield' | 'scan' | 'start' | 'close' | 'eye' | 'eye-off' | 'tick' | 'plane' | 'wait'
}>()
// Each icon has its own colours: a shared one vanishes when the first icon that holds it is hidden.
const own = useId()
</script>

<template>
  <svg v-if="name === 'google'" viewBox="0 0 24 24" aria-hidden="true">
    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" />
    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" />
  </svg>
  <svg v-else-if="name === 'github'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
  </svg>
  <svg v-else-if="name === 'phone'" viewBox="0 0 24 24" aria-hidden="true">
    <defs><linearGradient :id="`mi-telegram-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#3DBEFF" /><stop offset="1" stop-color="#1488D8" /></linearGradient></defs>
    <circle cx="12" cy="12" r="11" :fill="`url(#mi-telegram-${own})`" />
    <path fill="#fff" d="M5.9 11.75c3.2-1.4 5.34-2.32 6.41-2.77 3.05-1.27 3.69-1.49 4.1-1.5.09 0 .3.02.43.13.11.09.14.21.16.3.01.09.03.28.01.43-.16 1.74-.88 5.96-1.24 7.9-.15.83-.45 1.1-.74 1.13-.63.06-1.11-.42-1.72-.82-.96-.63-1.5-1.02-2.43-1.63-1.07-.71-.38-1.1.23-1.74.16-.17 2.95-2.7 3-2.93.01-.03.01-.14-.05-.19-.06-.06-.16-.04-.22-.02-.1.02-1.6 1.01-4.52 2.99-.43.29-.82.44-1.16.43-.38-.01-1.12-.22-1.67-.4-.67-.22-1.2-.33-1.16-.7.03-.19.29-.39.79-.58z" />
  </svg>
  <svg v-else-if="name === 'person'" viewBox="0 0 24 24" aria-hidden="true">
    <defs><linearGradient :id="`mi-person-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#4FA8FF" /><stop offset="1" stop-color="#1D5BF0" /></linearGradient></defs>
    <circle cx="12" cy="12" r="11" :fill="`url(#mi-person-${own})`" />
    <circle cx="12" cy="9.500" r="3.700" fill="#fff" /><path fill="#fff" d="M5.200 18.600A7 7 0 0 1 18.800 18.600A9.500 9.500 0 0 1 5.200 18.600Z" />
  </svg>
  <svg v-else-if="COLORS[name]" viewBox="0 0 24 24" aria-hidden="true">
    <defs>
      <linearGradient :id="`mi-blue-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#4FA8FF" /><stop offset="1" stop-color="#1D5BF0" /></linearGradient>
      <linearGradient :id="`mi-green-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#3CCB7F" /><stop offset="1" stop-color="#128A4B" /></linearGradient>
      <linearGradient :id="`mi-violet-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#A78BFA" /><stop offset="1" stop-color="#6234EA" /></linearGradient>
      <linearGradient :id="`mi-grey-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#A3AAB8" /><stop offset="1" stop-color="#6B7280" /></linearGradient>
      <linearGradient :id="`mi-amber-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#FFB63D" /><stop offset="1" stop-color="#E07A00" /></linearGradient>
      <linearGradient :id="`mi-red-${own}`" x1="12" y1="1" x2="12" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#FF7A7A" /><stop offset="1" stop-color="#D92D3A" /></linearGradient>
    </defs>
    <circle cx="12" cy="12" r="11" :fill="`url(#mi-${COLORS[name]}-${own})`" />
    <path v-if="name === 'call'" fill="#fff" d="M8.900 6.300 10.400 8.900A1.100 1.100 0 0 1 10.200 10.200L9.400 11A8.500 8.500 0 0 0 13 14.600L13.800 13.800A1.100 1.100 0 0 1 15.100 13.600L17.700 15.100A1.100 1.100 0 0 1 18.100 16.500C17.500 17.800 16.300 18.400 15 18.200 10.200 17.400 6.600 13.800 5.800 9 5.600 7.700 6.200 6.500 7.500 5.900A1.100 1.100 0 0 1 8.900 6.300Z" />
    <path v-else-if="name === 'clock'" d="M12 6.800V12.300L15.600 14.400" fill="none" stroke="#fff" stroke-width="2.200" stroke-linecap="round" stroke-linejoin="round" />
    <path v-else-if="name === 'info'" d="M12 11.300V16.700M12 7.400V7.500" fill="none" stroke="#fff" stroke-width="2.500" stroke-linecap="round" />
    <path v-else-if="name === 'warn'" d="M12 7.300V12.700M12 16.500V16.600" fill="none" stroke="#fff" stroke-width="2.500" stroke-linecap="round" />
    <path v-else-if="name === 'fail' || name === 'close'" d="m8.500 8.500 7 7M15.500 8.500l-7 7" fill="none" stroke="#fff" stroke-width="2.400" stroke-linecap="round" />
    <path v-else-if="name === 'back'" d="m13.600 7.400-4.600 4.600 4.600 4.600" fill="none" stroke="#fff" stroke-width="2.400" stroke-linecap="round" stroke-linejoin="round" />
    <path v-else-if="name === 'code'" d="M8 9V9.010M12 9V9.010M16 9V9.010M8 15V15.010M12 15V15.010M16 15V15.010" fill="none" stroke="#fff" stroke-width="2.700" stroke-linecap="round" />
    <path v-else-if="name === 'scan'" d="M7 9.500V8A1 1 0 0 1 8 7H9.500M14.500 7H16A1 1 0 0 1 17 8V9.500M17 14.500V16A1 1 0 0 1 16 17H14.500M9.500 17H8A1 1 0 0 1 7 16V14.500M8.500 12H15.500" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
    <path v-else-if="name === 'start'" d="M10 8.300V15.700L16 12Z" fill="#fff" stroke="#fff" stroke-width="1.800" stroke-linejoin="round" />
    <path v-else-if="name === 'shield'" fill="#fff" fill-rule="evenodd" d="M12 5.200 17.200 7V11.600C17.200 15 15 17.500 12 18.800 9 17.500 6.800 15 6.800 11.600V7ZM15.100 9.800 11.400 13.500 9.600 11.700 8.500 12.800 11.400 15.700 16.200 10.900Z" />
    <path v-else d="m7.400 12.300 3.100 3.100 6.100-6.400" fill="none" stroke="#fff" stroke-width="2.400" stroke-linecap="round" stroke-linejoin="round" />
  </svg>
  <svg v-else-if="name === 'eye' || name === 'eye-off'" viewBox="0 0 24 24" aria-hidden="true">
    <defs><linearGradient :id="`mi-eye-${own}`" x1="12" y1="4" x2="12" y2="20" gradientUnits="userSpaceOnUse"><stop stop-color="#A78BFA" /><stop offset="1" stop-color="#6234EA" /></linearGradient></defs>
    <path :fill="`url(#mi-eye-${own})`" opacity=".45" d="M12 4.500C17 4.500 20.800 7.800 22.600 11.200A1.700 1.700 0 0 1 22.600 12.800C20.800 16.200 17 19.500 12 19.500S3.200 16.200 1.400 12.800A1.700 1.700 0 0 1 1.400 11.200C3.200 7.800 7 4.500 12 4.500Z" />
    <circle cx="12" cy="12" r="4.300" :fill="`url(#mi-eye-${own})`" /><circle cx="13.500" cy="10.500" r="1.300" fill="#fff" />
    <path v-if="name === 'eye-off'" d="M4.500 3.800 19.500 20.200" fill="none" stroke="#7045F5" stroke-width="2.400" stroke-linecap="round" />
  </svg>
  <svg v-else-if="name === 'tick'" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.600 4.600 4.600L19 7.600" fill="none" stroke="currentColor" stroke-width="3.600" stroke-linecap="round" stroke-linejoin="round" /></svg>
  <svg v-else-if="name === 'plane'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.400 3.300 2.900 10.500C1.700 11 1.800 12.300 2.900 12.600L7.500 14 18 6.900 9.700 15 9.400 19.600C9.900 19.600 10.200 19.400 10.500 19.100L12.900 16.800 17.500 20.200C18.400 20.700 19.100 20.400 19.300 19.400L22.600 4.600C22.900 3.500 22.200 2.900 21.400 3.300Z" /></svg>
  <svg v-else-if="name === 'wait'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" class="nav-motion animate-spin" aria-hidden="true"><circle cx="12" cy="12" r="9" opacity=".25" /><path d="M12 3A9 9 0 0 1 21 12" /></svg>
  <svg v-else viewBox="0 0 24 24" aria-hidden="true">
    <defs><linearGradient :id="`mi-mail-${own}`" x1="12" y1="3.500" x2="12" y2="20.500" gradientUnits="userSpaceOnUse"><stop stop-color="#4FA8FF" /><stop offset="1" stop-color="#1D5BF0" /></linearGradient></defs>
    <rect x="1" y="3.500" width="22" height="17" rx="4" :fill="`url(#mi-mail-${own})`" />
    <path fill="#E4F2FF" d="M5 3.500H19A4 4 0 0 1 22.700 6L13.800 13A3 3 0 0 1 10.200 13L1.300 6A4 4 0 0 1 5 3.500Z" />
  </svg>
</template>
