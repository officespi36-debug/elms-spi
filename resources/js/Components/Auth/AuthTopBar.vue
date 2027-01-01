<script setup lang="ts">
// The same bar on every sign-in page: the language and light or dark. The logo stands once, above the form.
defineProps<{ lang: string; dark: boolean }>()
defineEmits<{ language: []; theme: [event: MouseEvent] }>()
</script>

<template>
  <header class="relative z-20 flex w-full items-center justify-end px-6 py-5 sm:px-8">
    <div class="flex items-center gap-2.5">
      <button type="button" class="auth-tool" :title="lang === 'km' ? 'ប្តូរទៅភាសាអង់គ្លេស' : 'Switch to Khmer'" :aria-label="lang === 'km' ? 'ប្តូរទៅភាសាអង់គ្លេស' : 'Switch to Khmer'" @click="$emit('language')">
        <img :src="lang === 'km' ? '/images/flags/km.svg' : '/images/flags/en.svg'" alt="" class="size-[22px] rounded-full object-cover" />
      </button>
      <button type="button" class="auth-tool" :title="lang === 'km' ? (dark ? 'ប្តូរទៅផ្ទៃភ្លឺ' : 'ប្តូរទៅផ្ទៃងងឹត') : dark ? 'Light mode' : 'Dark mode'" :aria-label="lang === 'km' ? (dark ? 'ប្តូរទៅផ្ទៃភ្លឺ' : 'ប្តូរទៅផ្ទៃងងឹត') : dark ? 'Light mode' : 'Dark mode'" @click="$emit('theme', $event)">
        <img :src="dark ? '/images/duo/sun.svg' : '/images/duo/moon.svg'" alt="" class="size-[22px]" />
      </button>
    </div>
  </header>
</template>

<style>
.auth-tool { display: flex; width: 36px; height: 36px; align-items: center; justify-content: center; border: 1px solid #d4d7de; border-radius: 50%; background: #fff; cursor: pointer; }
.auth-tool:hover { background: #f4f4f5; }
.auth-tool:focus-visible { outline: 3px solid #7045f5; outline-offset: 2px; }
html.dark .auth-tool { border-color: #3a3d46; background: #1b1c21; }
/* One look for every field and main button of the sign-in, sign-up and password pages. */
.auth-field { width: 100%; height: 46px; padding: 0 16px 0 42px; border: 1px solid #d4d7de; border-radius: 9999px; background: #fff; color: #18181b; font-size: 14px; outline: none; }
.auth-field::placeholder { color: #71717a; }
.auth-field:hover { border-color: #b9a8fb; }
.auth-field:focus { border-color: #7045f5; box-shadow: 0 0 0 3px rgb(112 69 245 / .2); }
.auth-field-mark { position: absolute; left: 14px; top: 23px; width: 20px; height: 20px; transform: translateY(-50%); pointer-events: none; }
.auth-go { display: flex; width: 100%; height: 46px; align-items: center; justify-content: center; border: 1px solid #7045f5; border-radius: 9999px; background: #7045f5; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
.auth-go:hover { background: #5e3ad6; }
.auth-go:focus-visible { outline: 3px solid #7045f5; outline-offset: 2px; }
.auth-go:disabled { border-color: #d4d4d8; background: #e4e4e7; color: #71717a; cursor: not-allowed; }
.auth-card { border: 1px solid #d4d7de; background: #fff; }
html.dark .auth-field { border-color: #3a3d46; background: #1b1c21; color: #fff; }
html.dark .auth-field::placeholder { color: #a1a1aa; }
html.dark .auth-field:focus { border-color: #a78bfa; }
html.dark .auth-go:disabled { border-color: #3a3d46; background: #2a2b33; color: #a1a1aa; }
html.dark .auth-card { border-color: #3a3d46; background: #1b1c21; }
</style>
