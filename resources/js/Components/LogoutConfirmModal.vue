<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { LoaderCircle } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { initialsPicture } from '@/composables/initialsPicture'

// Asks once before signing out. Used by students, teachers and administrators.
const props = withDefaults(defineProps<{ show: boolean; user?: any; loading?: boolean; locale?: string; note?: string }>(), { show: false, loading: false })
const emit = defineEmits<{ close: []; confirm: [] }>()

const km = computed(() => (props.locale || i18n.locale.value) === 'km')
const name = computed(() => (km.value && props.user?.name_kh) || props.user?.name || '')
const photo = computed(() => props.user?.avatar || initialsPicture(props.user?.name || 'User', '6366f1'))

const dialog = ref<HTMLElement | null>(null)
const cancel = ref<HTMLButtonElement | null>(null)
let opener: HTMLElement | null = null
const onKey = (e: KeyboardEvent) => {
  if (!props.show) return
  if (e.key === 'Escape' && !props.loading) emit('close')
  else if (e.key === 'Tab' && dialog.value) {
    const stops = [...dialog.value.querySelectorAll<HTMLElement>('button:not([disabled])')]
    e.preventDefault()
    stops[(stops.indexOf(document.activeElement as HTMLElement) + (e.shiftKey ? -1 : 1) + stops.length) % stops.length]?.focus()
  }
}
// The keyboard starts on Cancel and goes back to where it was.
watch(() => props.show, async open => {
  if (open) import('@/Pages/Auth/Login.vue').catch(() => {}) // the next page, so signing out feels instant
  await nextTick()
  if (open) { opener = document.activeElement as HTMLElement | null; cancel.value?.focus() } else { if (opener?.isConnected) opener.focus(); opener = null }
})
onMounted(() => window.addEventListener('keydown', onKey))
onUnmounted(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <teleport to="body">
    <transition enter-active-class="transition-opacity duration-150" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-100" leave-to-class="opacity-0">
      <div v-if="show" class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-black/60 p-4 notranslate" translate="no" @click.self="!loading && emit('close')">
        <div ref="dialog" role="dialog" aria-modal="true" aria-labelledby="logout-title" aria-describedby="logout-about" class="w-full max-w-[400px] rounded-[22px] border border-slate-200 bg-white p-6 text-center text-slate-900 sm:p-7 dark:border-white/[0.12] dark:bg-[#1a1d23] dark:text-white" data-logout>
          <img :src="photo" alt="" class="mx-auto size-16 rounded-full object-cover" />
          <h2 id="logout-title" class="mt-4 text-[19px] font-medium leading-relaxed">{{ km ? 'ចាកចេញពីគណនីនេះ?' : 'Sign out of this account?' }}</h2>
          <p class="text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ name }}<span v-if="user?.email" class="block truncate text-[13px]">{{ user.email }}</span></p>
          <p id="logout-about" class="mt-3 text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ note || (km ? 'មេរៀន និងកិច្ចការដែលបានរក្សាទុក នៅដដែល។' : 'Your saved lessons and work stay as they are.') }}</p>
          <div class="mt-6 grid grid-cols-2 gap-3">
            <button ref="cancel" type="button" :disabled="loading" class="h-11 cursor-pointer rounded-xl border border-slate-300 text-[15px] transition-colors hover:bg-slate-100 disabled:opacity-60 dark:border-white/20 dark:hover:bg-white/[0.06]" @click="emit('close')">{{ km ? 'បោះបង់' : 'Cancel' }}</button>
            <button type="button" data-logout-now :disabled="loading" class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-slate-900 text-[15px] font-medium text-white transition-colors hover:bg-slate-700 disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200" @click="emit('confirm')"><LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />{{ km ? 'ចាកចេញ' : 'Sign out' }}</button>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>
