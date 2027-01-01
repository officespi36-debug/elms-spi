<script setup lang="ts">
// Shown after signing in with any method. The dashboard is fetched meanwhile, so this costs no extra wait.
import { computed, onMounted, onUnmounted } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { i18n } from '../../Services/i18n'
import AuthAnimatedBackground from '../../Components/AuthAnimatedBackground.vue'
import AuthProcessLoader from '../../Components/AuthProcessLoader.vue'

const props = defineProps<{ person: { name: string; name_kh: string; photo: string | null; username?: string | null }; to: string; isNew?: boolean }>()
const lang = computed(() => i18n.locale.value as 'km' | 'en')

let timer: ReturnType<typeof setTimeout> | undefined
onMounted(() => {
  document.documentElement.classList.toggle('dark', localStorage.getItem('theme') === 'dark')
  router.prefetch(props.to, { method: 'get' }, { cacheFor: '20s' })
  timer = setTimeout(() => router.visit(props.to, { replace: true }), 1000)
})
onUnmounted(() => clearTimeout(timer))
</script>

<template>
  <div class="relative flex min-h-screen w-full select-none flex-col items-center justify-center overflow-hidden bg-[var(--b1)] px-4 dark:bg-[var(--b0)]">
    <Head title="E-LMS" />
    <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden"><AuthAnimatedBackground /></div>
    <div class="relative z-10 w-full"><AuthProcessLoader is-success :lang="lang" :mode="isNew ? 'register' : 'login'" :person="person" :to="to" /></div>
  </div>
</template>
