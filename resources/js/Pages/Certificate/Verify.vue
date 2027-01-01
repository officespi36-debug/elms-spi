<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { LoaderCircle, Moon, Search, Sun } from 'lucide-vue-next'
import VerifyBox from '@/Components/Student/Awards/VerifyBox.vue'
import type { Verified } from '@/Components/Student/Awards/awards'
import { field } from '@/Components/Student/Lab/Tools/ui'
import { isKm, t } from '@/Components/Student/Lab/work'
import { useTheme } from '@/composables/useTheme'
import { i18n } from '@/Services/i18n'

// Anybody may open this page, for example from the QR code on a certificate.
const props = defineProps<{ code: string; result: Verified }>()
const typed = ref(props.code)
watch(() => props.code, value => { typed.value = value })
const busy = ref(false)
const { isDark, toggleTheme } = useTheme()
const check = () => {
  if (!typed.value.trim()) return
  router.get('/verify', { q: typed.value.trim() }, { preserveState: true, onStart: () => { busy.value = true }, onFinish: () => { busy.value = false } })
}
</script>

<template>
  <Head :title="t('ផ្ទៀងផ្ទាត់វិញ្ញាបនបត្រ', 'Verify a certificate')" />
  <div class="calendar-shell min-h-dvh bg-(--d-canvas) text-(color:--d-ink) notranslate" translate="no">
    <header class="border-b border-(--d-line) bg-(--d-panel)"><div class="mx-auto flex h-16 max-w-[860px] items-center gap-3 px-4 sm:px-6"><a href="/" class="flex min-w-0 flex-1 items-center gap-3"><img :src="'/images/elms-logo.svg'" alt="" width="40" height="40" class="size-10 rounded-full" /><span class="truncate text-[15px] font-medium">Saint Paul Institute</span></a><button type="button" class="h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-(--d-raised)" @click="i18n.setLanguage(isKm() ? 'en' : 'km')">{{ isKm() ? 'English' : 'ខ្មែរ' }}</button><button type="button" class="grid size-10 cursor-pointer place-items-center rounded-lg hover:bg-(--d-raised)" :aria-label="t('ប្តូរពន្លឺ', 'Change theme')" @click="toggleTheme()"><Sun v-if="isDark" class="size-5" aria-hidden="true" /><Moon v-else class="size-5" aria-hidden="true" /></button></div></header>
    <main class="mx-auto max-w-[860px] px-4 pb-16 pt-10 sm:px-6 sm:pt-14">
      <h1 class="flex items-center gap-4 text-[26px] font-light leading-[1.5] sm:text-[40px]"><img :src="'/images/glyphs/certificate.svg'" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />{{ t('ផ្ទៀងផ្ទាត់វិញ្ញាបនបត្រ', 'Verify a certificate') }}</h1>
      <p class="mt-2 text-[16px] leading-relaxed text-(color:--d-muted)">{{ t('ចម្លើយមកពីបញ្ជីផ្លូវការរបស់វិទ្យាស្ថាន សន្តប៉ូល។', 'The answer comes from the official register of Saint Paul Institute.') }}</p>
      <form class="mt-7 flex flex-wrap gap-2.5" @submit.prevent="check"><label for="verify-code" class="sr-only">{{ t('លេខវិញ្ញាបនបត្រ', 'Certificate number') }}</label><input id="verify-code" v-model="typed" :class="[field, 'h-12 flex-1 basis-64']" maxlength="300" placeholder="ELMS-2026-000012" autocomplete="off" spellcheck="false" /><button type="submit" class="dash-solid h-12 cursor-pointer px-7 text-[15px] disabled:opacity-60 max-sm:w-full" :disabled="busy || !typed.trim()"><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" /><Search v-else class="size-4" aria-hidden="true" />{{ t('ពិនិត្យ', 'Check') }}</button></form>
      <VerifyBox v-if="result.status !== 'idle'" class="mt-7" :result="result" />
    </main>
  </div>
</template>
