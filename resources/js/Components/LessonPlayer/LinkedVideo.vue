<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import type { VideoLink } from '@/composables/videoLink'

// A YouTube or Vimeo video. Their players report the position through window messages, so the lesson
// knows how much was watched without loading a script from either site.
const props = defineProps<{ video: VideoLink; startAt: number; title: string }>()
const emit = defineEmits<{ time: [seconds: number, duration: number]; playing: [on: boolean]; ended: [] }>()

const frame = ref<HTMLIFrameElement | null>(null)
const start = Math.max(0, Math.floor(props.startAt))
const youtube = props.video.provider === 'youtube'
const home = youtube ? 'https://www.youtube-nocookie.com' : 'https://player.vimeo.com'
const src = computed(() => {
  const query = new URLSearchParams(youtube
    ? { enablejsapi: '1', playsinline: '1', rel: '0', origin: window.location.origin, ...(start ? { start: String(start) } : {}) }
    : { dnt: '1', ...(props.video.hash ? { h: props.video.hash } : {}) })
  return `${home}${youtube ? '/embed/' : '/video/'}${props.video.id}?${query}${!youtube && start ? `#t=${start}s` : ''}`
})

const say = (message: unknown) => frame.value?.contentWindow?.postMessage(JSON.stringify(message), home)
let heard = false
let duration = 0
let playing = false
const setPlaying = (on: boolean) => {
  if (on === playing) return
  playing = on
  emit('playing', on)
}
const onMessage = (event: MessageEvent) => {
  if (event.origin !== home || event.source !== frame.value?.contentWindow) return
  let data: any
  try {
    data = typeof event.data === 'string' ? JSON.parse(event.data) : event.data
  } catch {
    return
  }
  if (youtube) {
    heard = true
    const info = data?.info
    if (!info || typeof info !== 'object') return
    if (Number(info.duration) > 0) duration = Number(info.duration)
    if (typeof info.playerState === 'number') {
      if (info.playerState === 0) emit('ended')
      if (info.playerState !== 3) setPlaying(info.playerState === 1) // 3 = loading
    }
    if (typeof info.currentTime === 'number' && duration && playing) emit('time', info.currentTime, duration)
    return
  }
  if (data?.event === 'ready') {
    heard = true
    for (const value of ['play', 'pause', 'ended', 'timeupdate']) say({ method: 'addEventListener', value })
  } else if (data?.event === 'timeupdate') emit('time', Number(data.data?.seconds) || 0, Number(data.data?.duration) || 0)
  else if (data?.event === 'play') setPlaying(true)
  else if (data?.event === 'pause') setPlaying(false)
  else if (data?.event === 'ended') { setPlaying(false); emit('ended') }
}

// YouTube starts reporting once it is asked; it may still be loading, so ask until it answers.
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  window.addEventListener('message', onMessage)
  if (youtube) timer = setInterval(() => (heard ? clearInterval(timer) : say({ event: 'listening', id: 1, channel: 'widget' })), 500)
})
onBeforeUnmount(() => {
  window.removeEventListener('message', onMessage)
  clearInterval(timer)
})
</script>

<template>
  <iframe ref="frame" :src="src" :title="title" class="size-full border-0 bg-black" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
</template>
