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

const open = () => { url.value = props.conversation?.shared ?? null; problem.value = ''; copied.value = false; box.value?.showModal() }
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
const copy = async () => {
  try { await navigator.clipboard.writeText(url.value ?? '') } catch { return }
  copied.value = true
  setTimeout(() => { copied.value = false }, 1800)
}
const phone = typeof navigator !== 'undefined' && /Android|iPhone|iPad/i.test(navigator.userAgent)
const native = typeof navigator !== 'undefined' && !!navigator.share
const more = () => navigator.share({ title: title.value, url: url.value ?? '' }).catch(() => {})
const places = computed(() => {
  const link = encodeURIComponent(url.value ?? '')
  const text = encodeURIComponent(title.value)
  return [
    { name: 'Facebook', icon: 'pi pi-facebook', colour: '#1877f2', href: `https://www.facebook.com/sharer/sharer.php?u=${link}` },
    // Messenger takes a link only in its phone app.
    ...(phone ? [{ name: 'Messenger', icon: 'pi pi-comment', colour: '#0a7cff', href: `fb-messenger://share/?link=${link}` }] : []),
    { name: 'Telegram', icon: 'pi pi-telegram', colour: '#229ed9', href: `https://t.me/share/url?url=${link}&text=${text}` },
    { name: 'WhatsApp', icon: 'pi pi-whatsapp', colour: '#1da851', href: `https://wa.me/?text=${text}%20${link}` },
    { name: 'X', icon: 'pi pi-twitter', colour: '#111418', href: `https://twitter.com/intent/tweet?url=${link}&text=${text}` },
    { name: 'LinkedIn', icon: 'pi pi-linkedin', colour: '#0a66c2', href: `https://www.linkedin.com/sharing/share-offsite/?url=${link}` },
    { name: 'LINE', icon: '', colour: '#06a94d', href: `https://social-plugins.line.me/lineit/share?url=${link}` },
    { name: 'Reddit', icon: 'pi pi-reddit', colour: '#e03d00', href: `https://www.reddit.com/submit?url=${link}&title=${text}` },
    { name: t('អ៊ីមែល', 'Email'), icon: 'mail', colour: '#5b6575', href: `mailto:?subject=${text}&body=${link}` },
  ]
})
</script>

<template>
  <dialog ref="box" class="ai-root m-auto max-h-[92dvh] w-[min(480px,94vw)] overflow-y-auto rounded-2xl border border-(--d-line) bg-(--d-panel) p-0 text-(color:--d-ink) backdrop:bg-black/50" :aria-label="t('ចែករំលែកការសន្ទនា', 'Share this chat')" data-share-box @click="$event.target === box && box?.close()">
    <div class="p-5">
      <div class="flex items-center justify-between gap-3"><h2 class="text-[18px] leading-relaxed">{{ t('ចែករំលែកការសន្ទនា', 'Share this chat') }}</h2><button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) hover:bg-(--d-raised)" :aria-label="t('បិទ', 'Close')" @click="box?.close()"><X class="size-5" aria-hidden="true" /></button></div>
      <p class="mt-1 truncate text-[14.5px] leading-relaxed text-(color:--d-muted)">{{ title }}</p>

      <template v-if="url">
        <div class="mt-4 flex gap-2"><input :value="url" readonly class="h-11 min-w-0 flex-1 rounded-xl border border-(--d-line-strong) bg-(--d-canvas) px-3 text-[14px] outline-none focus:border-(--ai)" :aria-label="t('តំណចែករំលែក', 'Share link')" data-share-url @focus="($event.target as HTMLInputElement).select()" /><button type="button" class="dash-solid h-11 shrink-0 cursor-pointer px-4 text-sm" data-share-copy @click="copy"><Check v-if="copied" class="size-4" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" /><span aria-live="polite">{{ copied ? t('បានចម្លង', 'Copied') : t('ចម្លង', 'Copy') }}</span></button></div>
        <ul class="mt-5 grid grid-cols-4 gap-x-2 gap-y-4" data-share-places>
          <li v-for="place in places" :key="place.name"><a :href="place.href" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 rounded-xl py-1 text-center text-[13px] leading-relaxed hover:bg-(--d-raised)"><span class="grid size-12 place-items-center rounded-full text-white ring-1 ring-(--d-line)" :style="{ background: place.colour }"><Mail v-if="place.icon === 'mail'" class="size-5" aria-hidden="true" /><i v-else-if="place.icon" :class="place.icon" style="font-size: 20px" aria-hidden="true"></i><span v-else class="text-[12px] font-bold" aria-hidden="true">LINE</span></span>{{ place.name }}</a></li>
          <li v-if="native"><button type="button" class="flex w-full cursor-pointer flex-col items-center gap-1.5 rounded-xl py-1 text-center text-[13px] leading-relaxed hover:bg-(--d-raised)" data-share-more @click="more"><span class="grid size-12 place-items-center rounded-full border border-(--d-line-strong)"><Share2 class="size-5" aria-hidden="true" /></span>{{ t('ផ្សេងទៀត', 'More') }}</button></li>
        </ul>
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
