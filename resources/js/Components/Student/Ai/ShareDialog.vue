<script setup lang="ts">
// Showing a chat to others: a link anybody can open, to copy or to send on a social network.
import { computed, ref, useTemplateRef } from 'vue'
import { Check, Copy, ExternalLink, LoaderCircle, Mail, Share2, X } from 'lucide-vue-next'
import { request } from '@/lab/api'
import { bad } from '@/Components/Student/Lab/Tools/ui'
import { t } from '@/Components/Student/Lab/work'
import type { Conversation } from './chat'

const props = defineProps<{ conversation: Conversation | null }>()
const emit = defineEmits<{ changed: [id: number, url: string | null] }>()
const box = useTemplateRef<HTMLDialogElement>('box')
const url = ref<string | null>(null)
const busy = ref(false)
const problem = ref('')
const copied = ref(false)
const title = computed(() => props.conversation?.title ?? 'E-LMS AI')

const open = () => { url.value = props.conversation?.shared ?? null; problem.value = ''; copied.value = false; pasted.value = false; box.value?.showModal() }
defineExpose({ open })
const send = async (method: 'POST' | 'DELETE') => {
  const id = props.conversation?.id
  if (!id || busy.value) return
  busy.value = true
  problem.value = ''
  try {
    const done = await request<{ url: string | null }>(`/student/ai/conversations/${id}/share`, method)
    url.value = done.url
    copied.value = false
    emit('changed', id, done.url)
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = false }
}
const pasted = ref(false)
const go = (paste?: boolean) => { if (paste) { pasted.value = true; void copy() } }
const copy = async () => {
  try { await navigator.clipboard.writeText(url.value ?? '') } catch { return }
  copied.value = true
  setTimeout(() => { copied.value = false }, 1800)
}
const phone = typeof navigator !== 'undefined' && /Android|iPhone|iPad/i.test(navigator.userAgent)
const native = typeof navigator !== 'undefined' && !!navigator.share
const more = () => navigator.share({ title: title.value, url: url.value ?? '' }).catch(() => {})
// The companies' own marks, drawn on a tile in their colour.
const MARKS: Record<string, string> = {
  facebook: 'M9.1 23.500v-8.200H6.500V11.700h2.600V10c0-4.200 1.900-6.100 6-6.100.8 0 2.100.2 2.700.3v3.300c-.3 0-.8-.1-1.400-.1-2 0-2.800.8-2.800 2.800v1.500h3.900l-.7 3.600h-3.200v8.200Z',
  messenger: 'M12 1.800C6.300 1.800 1.800 6 1.800 11.600c0 2.900 1.200 5.400 3.200 7.200.2.1.3.4.3.6l.1 1.800c0 .6.6.9 1.100.7l2-.9c.2-.1.400-.1.500 0 .9.3 1.900.4 3 .4 5.700 0 10.200-4.200 10.200-9.800S17.700 1.800 12 1.800Zm6.100 7.500-3 4.700c-.5.8-1.500 1-2.200.4l-2.400-1.800c-.2-.2-.5-.2-.7 0l-3.200 2.500c-.4.3-1-.2-.7-.7l3-4.700c.5-.8 1.500-1 2.200-.4l2.400 1.800c.2.2.5.2.7 0l3.200-2.500c.4-.3 1 .2.7.7Z',
  telegram: 'M21.900 4.400 18.700 19.300c-.2 1.100-.9 1.300-1.800.8l-4.900-3.600-2.400 2.300c-.3.3-.5.500-1 .500l.4-5 9-8.200c.4-.400-.1-.500-.6-.200L6.200 13l-4.800-1.500c-1-.3-1.100-1 .2-1.500l19-7.300c.9-.3 1.700.2 1.300 1.700Z',
  linkedin: 'M3.700 8.700h4V21h-4ZM5.700 2.700a2.300 2.300 0 1 1 0 4.600 2.300 2.300 0 0 1 0-4.600ZM10.300 8.700h3.800v1.700c.6-1 1.800-2 3.800-2 4 0 4.700 2.600 4.700 6V21h-4v-5.900c0-1.400 0-3.200-2-3.200s-2.300 1.500-2.300 3.100V21h-4Z',
}
const places = computed(() => {
  const link = encodeURIComponent(url.value ?? '')
  const text = encodeURIComponent(title.value)
  return [
    { name: 'Facebook', icon: 'facebook', colour: '#1877f2', href: `https://www.facebook.com/sharer/sharer.php?u=${link}` },
    // Only the phone app takes the link itself; on a computer it is copied first, to be pasted there.
    { name: 'Messenger', icon: 'messenger', colour: 'linear-gradient(200deg, #ff5b77, #a033ff 45%, #0a7cff)', href: phone ? `fb-messenger://share/?link=${link}` : 'https://www.messenger.com/', paste: !phone },
    { name: 'Telegram', icon: 'telegram', colour: '#229ed9', href: `https://t.me/share/url?url=${link}&text=${text}` },
    { name: 'WhatsApp', icon: 'pi pi-whatsapp', colour: '#1da851', href: `https://wa.me/?text=${text}%20${link}` },
    { name: 'X', icon: 'pi pi-twitter', colour: '#111418', href: `https://twitter.com/intent/tweet?url=${link}&text=${text}` },
    { name: 'LinkedIn', icon: 'linkedin', colour: '#0a66c2', href: `https://www.linkedin.com/sharing/share-offsite/?url=${link}` },
    { name: 'LINE', icon: 'line', colour: '#06a94d', href: `https://social-plugins.line.me/lineit/share?url=${link}` },
    { name: 'Reddit', icon: 'pi pi-reddit', colour: '#e03d00', href: `https://www.reddit.com/submit?url=${link}&title=${text}` },
    { name: t('អ៊ីមែល', 'Email'), icon: 'mail', colour: '#5b6575', href: `mailto:?subject=${text}&body=${link}` },
  ]
})
</script>

<template>
  <dialog ref="box" class="ai-root m-auto max-h-[92dvh] w-[min(520px,94vw)] overflow-y-auto rounded-[24px] border border-(--d-line) bg-(--d-panel) p-0 text-(color:--d-ink) backdrop:bg-black/50" :aria-label="t('ចែករំលែកការសន្ទនា', 'Share this chat')" data-share-box @click="$event.target === box && box?.close()">
    <div class="p-5">
      <div class="flex items-center justify-between gap-3"><h2 class="text-[18px] leading-relaxed">{{ t('ចែករំលែកការសន្ទនា', 'Share this chat') }}</h2><button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:bg-(--d-raised)" :aria-label="t('បិទ', 'Close')" @click="box?.close()"><X class="size-5" aria-hidden="true" /></button></div>
      <p class="mt-1 truncate text-[14.5px] leading-relaxed text-(color:--d-muted)">{{ title }}</p>

      <template v-if="url">
        <div class="mt-4 flex gap-2"><input :value="url" readonly class="h-11 min-w-0 flex-1 rounded-full border border-(--d-line-strong) bg-(--d-canvas) px-4 text-[14px] outline-none focus:border-(--ai)" :aria-label="t('តំណចែករំលែក', 'Share link')" data-share-url @focus="($event.target as HTMLInputElement).select()" /><button type="button" class="dash-solid h-11 shrink-0 cursor-pointer px-4 text-sm" data-share-copy @click="copy"><Check v-if="copied" class="size-4" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" /><span aria-live="polite">{{ copied ? t('បានចម្លង', 'Copied') : t('ចម្លង', 'Copy') }}</span></button></div>
        <ul class="mt-5 grid grid-cols-4 gap-x-1 gap-y-3 sm:grid-cols-5" data-share-places>
          <li v-for="place in places" :key="place.name"><a :href="place.href" target="_blank" rel="noopener noreferrer" class="place" @click="go(place.paste)"><span class="mark text-white" :style="{ background: place.colour }"><svg v-if="MARKS[place.icon]" viewBox="0 0 24 24" class="size-[26px]" fill="currentColor" aria-hidden="true"><path :d="MARKS[place.icon]" /></svg><svg v-else-if="place.icon === 'line'" viewBox="0 0 40 40" class="size-[38px]" aria-hidden="true"><path fill="#fff" d="M20 4C10.600 4 3 10.100 3 17.600c0 6.700 6 12.300 14.100 13.400 1.400.3 1.200 1 .9 2.900-.1.700-.5 2.500 2.200 1.300S34.600 27 34.600 27c1.700-2.500 2.400-5.500 2.400-9.400C37 10.100 29.400 4 20 4Z" /><text x="20" y="21.500" text-anchor="middle" font-size="9.500" font-weight="800" font-family="Arial, sans-serif" fill="#06a94d">LINE</text></svg><Mail v-else-if="place.icon === 'mail'" class="size-6" aria-hidden="true" /><i v-else :class="place.icon" style="font-size: 26px" aria-hidden="true"></i></span>{{ place.name }}</a></li>
          <li v-if="native"><button type="button" class="place w-full cursor-pointer" data-share-more @click="more"><span class="mark border border-(--d-line-strong)"><Share2 class="size-6" aria-hidden="true" /></span>{{ t('ផ្សេងទៀត', 'More') }}</button></li>
        </ul>
        <p v-if="pasted" role="status" class="mt-3 text-[14px] leading-relaxed text-(color:--d-done)">{{ t('បានចម្លងតំណហើយ។ សូមបិទភ្ជាប់ (Ctrl+V) ក្នុង Messenger។', 'The link is copied. Paste it (Ctrl+V) in Messenger.') }}</p>
        <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-1 border-t border-(--d-line) pt-3 text-[14px]">
          <a :href="url" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-1.5 underline-offset-4 hover:underline"><ExternalLink class="size-4" aria-hidden="true" />{{ t('មើលដូចអ្នកដទៃឃើញ', 'See it as others do') }}</a>
          <button type="button" class="min-h-10 cursor-pointer underline-offset-4 hover:underline disabled:opacity-50" :disabled="busy" data-share-update @click="send('POST')">{{ t('បន្ថែមសារថ្មីៗ', 'Add newer messages') }}</button>
          <button type="button" :class="['min-h-10 cursor-pointer underline-offset-4 hover:underline disabled:opacity-50', bad]" :disabled="busy" data-share-stop @click="send('DELETE')">{{ t('ឈប់ចែករំលែក', 'Stop sharing') }}</button>
        </div>
      </template>
      <template v-else>
        <p class="mt-4 text-[15px] leading-relaxed">{{ t('អ្នកណាដែលមានតំណ អាចអានសំណួរ និងចម្លើយក្នុងការសន្ទនានេះ ដោយមិនបាច់ចូលគណនី។', 'Anybody with the link can read the questions and answers in this chat without signing in.') }}</p>
        <p class="mt-2 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('មិនបង្ហាញឈ្មោះអ្នក ចម្លើយអំពីពិន្ទុនិងកិច្ចការរបស់អ្នក រូបភាព ឬឯកសារដែលអ្នកភ្ជាប់ទេ។ សូមពិនិត្យថាអ្នកមិនបានសរសេរព័ត៌មានឯកជនក្នុងសំណួរ។ អ្នកអាចឈប់ចែករំលែកវិញបានគ្រប់ពេល។', 'Your name, answers about your scores and work, pictures and attached files are not shown. Check that you wrote nothing private in your questions. You can stop sharing at any time.') }}</p>
        <button type="button" class="dash-solid mt-5 h-11 w-full cursor-pointer px-5 text-[15px] disabled:opacity-60" :disabled="busy" data-share-make @click="send('POST')"><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" /><Share2 v-else class="size-4" aria-hidden="true" />{{ t('បង្កើតតំណចែករំលែក', 'Create a share link') }}</button>
      </template>
      <p v-if="problem" role="alert" :class="['mt-3 text-sm leading-relaxed', bad]">{{ problem }}</p>
    </div>
  </dialog>
</template>

<style scoped>
.place { display: flex; flex-direction: column; align-items: center; gap: 7px; border-radius: 27px; padding: 8px 2px; text-align: center; font-size: 13px; line-height: 1.6; transition: background-color .12s; }
.place:hover { background: var(--d-raised); }
.mark { display: grid; width: 54px; height: 54px; place-items: center; border-radius: 22px; box-shadow: inset 0 0 0 1px rgb(255 255 255 / .12); }
</style>
