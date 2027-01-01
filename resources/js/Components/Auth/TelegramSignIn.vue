<script setup lang="ts">
// Signing in with Telegram: open the bot (or scan the picture), press Start, say yes. This page
// asks the server whether that happened and carries on by itself.
import MethodIcon from './MethodIcon.vue'
import { onMounted, onUnmounted, ref } from 'vue'
import QRCode from 'qrcode'

const props = defineProps<{ lang: string }>()
const emit = defineEmits<{ success: [redirect: string, person: { name: string; name_kh: string; photo: string | null } | null]; code: [] }>()

const km = (a: string, b: string) => (props.lang === 'km' ? a : b)
const link = ref('')
const picture = ref('')
const problem = ref<'' | 'network' | 'expired' | 'refused'>('')
const refusal = ref('')

let token = ''
let timer: ReturnType<typeof setTimeout> | undefined
let asking = false
let gone = false

const start = async () => {
  clearTimeout(timer)
  problem.value = ''
  link.value = picture.value = token = ''
  try {
    const response = await fetch('/auth/telegram/qr-init', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
      },
    })
    const data = await response.json()
    if (!response.ok || !data.bot_link) throw new Error('no link')
    picture.value = await QRCode.toDataURL(data.bot_link, { width: 360, margin: 1 })
    token = data.token
    link.value = data.bot_link
    later()
  } catch {
    problem.value = 'network'
  }
}

const later = () => {
  clearTimeout(timer)
  if (!gone) timer = setTimeout(ask, 2500)
}

const ask = async () => {
  if (!token || asking || gone) return
  asking = true
  try {
    const response = await fetch('/auth/telegram/qr-status?token=' + encodeURIComponent(token), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    })
    const data = await response.json()
    if (gone) return
    if (data.status === 'approved' && data.redirect) {
      token = ''
      emit('success', data.redirect, data.person ?? null)
    } else if (data.status === 'refused') {
      token = ''
      refusal.value = data.message
      problem.value = 'refused'
    } else if (data.status === 'expired' || data.status === 'invalid') {
      token = ''
      problem.value = 'expired'
    }
  } catch {
    // The network dropped for a moment; the next question tries again.
  } finally {
    asking = false
    if (token) later()
  }
}

// Back from the Telegram app: ask at once instead of waiting for the next turn.
const onVisible = () => {
  if (document.visibilityState === 'visible') ask()
}

onMounted(() => {
  start()
  document.addEventListener('visibilitychange', onVisible)
})
onUnmounted(() => {
  gone = true
  clearTimeout(timer)
  document.removeEventListener('visibilitychange', onVisible)
})
</script>

<template>
  <div class="w-full space-y-3.5">
    <div v-if="problem" class="rounded-2xl border border-[#d4d7de] bg-white p-5 text-center dark:border-[#3a3d46] dark:bg-[#1b1c21]" role="alert">
      <MethodIcon name="warn" class="mx-auto mb-3 size-10" />
      <p class="text-sm leading-relaxed text-zinc-800 dark:text-zinc-100">
        {{ problem === 'refused' ? refusal : problem === 'expired'
          ? km('តំណនេះផុតកំណត់ហើយ។', 'This link has expired.')
          : km('មិនអាចតភ្ជាប់បានទេ។ សូមពិនិត្យអ៊ីនធឺណិតរបស់អ្នក។', 'Could not connect. Please check your internet.') }}
      </p>
      <button v-if="problem !== 'refused'" type="button" class="mt-3 cursor-pointer text-sm font-semibold text-sky-700 hover:underline dark:text-sky-400" @click="start">
        {{ km('ព្យាយាមម្តងទៀត', 'Try again') }}
      </button>
    </div>

    <template v-else>
      <div class="hidden rounded-2xl border border-[#d4d7de] bg-white p-4 sm:block dark:border-[#3a3d46] dark:bg-[#1b1c21]">
        <div class="mx-auto flex size-44 items-center justify-center rounded-xl bg-white">
          <img v-if="picture" :src="picture" :alt="km('កូដ QR សម្រាប់បើក Telegram', 'QR code that opens Telegram')" class="size-44 rounded-xl" />
          <MethodIcon v-else name="wait" class="size-8 text-sky-600" />
        </div>
        <p class="mt-3 text-center text-[13px] text-zinc-700 dark:text-zinc-300">{{ km('ស្កេនដោយទូរសព្ទ ឬចុចប៊ូតុងខាងក្រោម', 'Scan with your phone, or use the button below') }}</p>
      </div>

      <a
        :href="link || undefined"
        target="_blank"
        rel="noopener noreferrer"
        :aria-disabled="!link"
        :class="['flex h-[46px] w-full items-center justify-center gap-2.5 rounded-full bg-sky-700 text-sm font-semibold text-white', link ? 'cursor-pointer hover:bg-sky-800' : 'pointer-events-none opacity-60']"
      ><MethodIcon name="plane" class="size-5" />{{ km('បើក Telegram', 'Open Telegram') }}</a>
    </template>

    <button type="button" class="auth-card flex h-[46px] w-full cursor-pointer items-center justify-center gap-2.5 rounded-full text-[13px] font-semibold text-zinc-800 hover:border-[#7045f5] dark:text-zinc-100" @click="emit('code')">
      <MethodIcon name="code" class="size-5" />{{ km('ប្រើលេខកូដ ៦ ខ្ទង់ជំនួសវិញ', 'Use a 6-digit code instead') }}
    </button>
  </div>
</template>
