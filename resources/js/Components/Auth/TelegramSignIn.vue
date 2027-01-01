<script setup lang="ts">
// Signing in with Telegram: open the bot (or scan the picture), press Start, say yes. This page
// asks the server whether that happened and carries on by itself.
import MethodIcon from './MethodIcon.vue'
import { onMounted, onUnmounted, ref } from 'vue'
import { create } from 'qrcode'

const props = defineProps<{ lang: string }>()
const emit = defineEmits<{ success: [redirect: string, person: { name: string; name_kh: string; photo: string | null; username?: string | null } | null]; code: []; back: [] }>()

const km = (a: string, b: string) => (props.lang === 'km' ? a : b)
const link = ref('')
const picture = ref<{ size: number; dots: string; corners: [number, number][] } | null>(null)
const problem = ref<'' | 'network' | 'expired' | 'refused'>('')
const refusal = ref('')

let token = ''
let timer: ReturnType<typeof setTimeout> | undefined
let asking = false
let gone = false

// The QR code with soft corners and the Telegram mark in its middle. Level H still reads with a part covered.
const draw = (text: string) => {
  const { size, data } = create(text, { errorCorrectionLevel: 'H' }).modules
  const corners: [number, number][] = [[0, 0], [size - 7, 0], [0, size - 7]]
  const hole = Math.ceil(size * 0.24 / 2)
  const middle = (size - 1) / 2
  const dark = (x: number, y: number) => x >= 0 && y >= 0 && x < size && y < size && !!data[y * size + x]
    && !corners.some(([cx, cy]) => x >= cx && x < cx + 7 && y >= cy && y < cy + 7)
    && !(Math.abs(x - middle) < hole && Math.abs(y - middle) < hole)
  // Neighbours in a row are one bar with round ends.
  let dots = ''
  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      if (!dark(x, y) || dark(x - 1, y)) continue
      let length = 1
      while (dark(x + length, y)) length++
      dots += `M${x + 0.5} ${y + 0.5}h${length - 0.99}`
    }
  }
  return { size, dots, corners }
}

const start = async () => {
  clearTimeout(timer)
  problem.value = ''
  link.value = token = ''
  picture.value = null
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
    picture.value = draw(data.bot_link)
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
  <div class="w-full">
    <div class="auth-card rounded-[28px] p-5 sm:p-6">
      <div v-if="problem" class="py-4 text-center" role="alert">
        <MethodIcon name="warn" class="mx-auto mb-3 size-12" />
        <p class="text-[15px] leading-relaxed text-zinc-800 dark:text-zinc-100">
          {{ problem === 'refused' ? refusal : problem === 'expired'
            ? km('តំណនេះផុតកំណត់ហើយ។', 'This link has expired.')
            : km('មិនអាចតភ្ជាប់បានទេ។ សូមពិនិត្យអ៊ីនធឺណិតរបស់អ្នក។', 'Could not connect. Please check your internet.') }}
        </p>
        <button v-if="problem !== 'refused'" type="button" class="auth-go mx-auto mt-4 max-w-[240px]" @click="start">{{ km('ព្យាយាមម្តងទៀត', 'Try again') }}</button>
      </div>

      <div v-else class="flex items-center gap-7">
        <div class="hidden size-[208px] shrink-0 items-center justify-center rounded-[20px] border border-[#d4d7de] bg-white sm:flex dark:border-transparent">
          <svg v-if="picture" :viewBox="`-3 -3 ${picture.size + 6} ${picture.size + 6}`" class="size-full" role="img" :aria-label="km('កូដ QR សម្រាប់បើក Telegram', 'QR code that opens Telegram')" data-qr>
            <path :d="picture.dots" stroke="#12141a" stroke-width="1" stroke-linecap="round" fill="none" />
            <g v-for="[x, y] in picture.corners" :key="`${x}-${y}`" fill="#12141a"><rect :x="x + .5" :y="y + .5" width="6" height="6" rx="1.7" fill="none" stroke="#12141a" /><rect :x="x + 2" :y="y + 2" width="3" height="3" rx=".9" /></g>
            <MethodIcon name="phone" :x="picture.size * .4" :y="picture.size * .4" :width="picture.size * .2" :height="picture.size * .2" />
          </svg>
          <MethodIcon v-else name="wait" class="size-8 text-sky-600" />
        </div>

        <div class="min-w-0 flex-1">
          <ol class="space-y-3.5 text-[14px] font-medium leading-[1.6] text-zinc-800 dark:text-zinc-100">
            <li class="flex items-center gap-3"><MethodIcon name="scan" class="hidden size-8 shrink-0 sm:block" /><MethodIcon name="phone" class="size-8 shrink-0 sm:hidden" /><span class="hidden sm:inline">{{ km('ស្កេន QR ដោយទូរសព្ទ ឬចុចប៊ូតុងខាងក្រោម', 'Scan with your phone, or press the button') }}</span><span class="sm:hidden">{{ km('ចុចប៊ូតុងខាងក្រោម', 'Press the button below') }}</span></li>
            <li class="flex items-center gap-3"><MethodIcon name="start" class="size-8 shrink-0" /><span>{{ km('ចុច Start ក្នុង Telegram', 'Press Start in Telegram') }}</span></li>
            <li class="flex items-center gap-3"><MethodIcon name="done" class="size-8 shrink-0" /><span>{{ km('បញ្ជាក់គណនីរបស់អ្នក', 'Confirm your account') }}</span></li>
          </ol>
          <a
            :href="link || undefined"
            target="_blank"
            rel="noopener noreferrer"
            :aria-disabled="!link"
            :class="['mt-5 flex h-[46px] w-full items-center justify-center gap-2.5 rounded-full bg-sky-700 text-sm font-semibold text-white focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-sky-500', link ? 'cursor-pointer hover:bg-sky-800' : 'pointer-events-none opacity-60']"
          ><MethodIcon name="plane" class="size-5" />{{ km('បើក Telegram', 'Open Telegram') }}</a>
        </div>
      </div>
      <p v-if="!problem" class="mt-5 flex items-center justify-center gap-2.5 border-t border-[#e6e8ec] pt-4 text-[13px] text-zinc-600 dark:border-[#33363f] dark:text-zinc-300" role="status"><MethodIcon name="wait" class="size-4 shrink-0 text-sky-600 dark:text-sky-400" />{{ km('កំពុងរង់ចាំការយល់ព្រមរបស់អ្នកក្នុង Telegram', 'Waiting for you to confirm in Telegram') }}</p>
    </div>

    <div class="mt-3.5 flex gap-3">
      <button type="button" class="auth-side shrink-0" data-tg-back @click="emit('back')"><MethodIcon name="back" class="size-5 shrink-0" />{{ km('ត្រឡប់ក្រោយ', 'Back') }}</button>
      <button type="button" class="auth-side min-w-0 flex-1" data-tg-code @click="emit('code')"><MethodIcon name="code" class="size-5 shrink-0" />{{ km('ប្រើលេខកូដ ៦ ខ្ទង់', 'Use a 6-digit code') }}</button>
    </div>
  </div>
</template>

<style scoped>
.auth-side { display: flex; height: 46px; align-items: center; justify-content: center; gap: 10px; padding: 0 20px; border: 1px solid #d4d7de; border-radius: 9999px; background: #fff; color: #27272a; font-size: 13px; font-weight: 600; white-space: nowrap; cursor: pointer; }
.auth-side:hover { border-color: #7045f5; background: #f7f5ff; }
.auth-side:focus-visible { outline: 3px solid #7045f5; outline-offset: 2px; }
html.dark .auth-side { border-color: #3a3d46; background: #1b1c21; color: #f4f4f5; }
html.dark .auth-side:hover { border-color: #a78bfa; background: #26262f; }
</style>
