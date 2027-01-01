<script setup lang="ts">
// Shown after signing in with any method. The dashboard is fetched meanwhile, so this costs no extra wait.
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { i18n } from '../../Services/i18n'
import { isSignInWindow, report } from '../../signInWindow'
import AuthAnimatedBackground from '../../Components/AuthAnimatedBackground.vue'
import AuthProcessLoader from '../../Components/AuthProcessLoader.vue'

const props = defineProps<{ person: { name: string; name_kh: string; photo: string | null; username?: string | null }; to: string; isNew?: boolean }>()
const lang = computed(() => i18n.locale.value as 'km' | 'en')

// In the small window of Google or GitHub the page behind it says all this; this one only closes.
const small = ref(isSignInWindow())
const told = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined
onMounted(async () => {
  document.documentElement.classList.toggle('dark', localStorage.getItem('theme') === 'dark')
  if (small.value) {
    told.value = await report({ ok: true, person: { ...props.person }, to: props.to, isNew: !!props.isNew })
    if (told.value) return
    small.value = false
  }
  router.prefetch(props.to, { method: 'get' }, { cacheFor: '20s' })
  timer = setTimeout(() => router.visit(props.to, { replace: true }), 1000)
})
onUnmounted(() => clearTimeout(timer))
</script>

<template>
  <div class="relative flex min-h-screen w-full select-none flex-col items-center justify-center overflow-hidden bg-[var(--b1)] px-4 dark:bg-[var(--b0)]">
    <Head title="E-LMS" />
    <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden"><AuthAnimatedBackground /></div>
    <div class="relative z-10 w-full"><p v-if="told" class="auth-title text-center text-[16px] font-medium" role="status">{{ lang === 'km' ? 'ចូលរួចហើយ។ អ្នកអាចបិទបង្អួចនេះបាន' : 'You are signed in. You can close this window' }}</p><AuthProcessLoader v-else-if="!small" is-success :lang="lang" :mode="isNew ? 'register' : 'login'" :person="person" :to="to" /></div>
  </div>
</template>
