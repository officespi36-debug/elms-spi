<script setup lang="ts">
import { ref, nextTick, onMounted, onUnmounted } from 'vue'
import { SendHorizontal, Loader2 } from 'lucide-vue-next'

const props = withDefaults(defineProps<{
  modelValue: string
  placeholder?: string
  disabled?: boolean
  loading?: boolean
  showSend?: boolean
  sendLabel?: string
  maxlength?: number
  minLength?: number
}>(), {
  placeholder: 'Aa',
  disabled: false,
  loading: false,
  showSend: true,
  sendLabel: 'ផ្ញើ',
  maxlength: 1000,
  minLength: 1,
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void
  (e: 'submit'): void
}>()

const EMOJIS = [
  '😀', '😂', '😊', '😍', '🤔', '😎', '🥳', '🙏',
  '👍', '👏', '🔥', '❤️', '💯', '✨', '🎉', '✅',
  '📚', '💻', '📝', '💡', '🚀', '🎯', '⭐', '🤝',
  '😅', '😮', '😢', '🙌', '👌', '📌', '🎓', '🧠',
]

const rootRef = ref<HTMLElement | null>(null)
const inputRef = ref<HTMLInputElement | null>(null)
const isEmojiOpen = ref(false)

const focus = () => {
  inputRef.value?.focus()
}

defineExpose({ focus })

const canSubmit = () => {
  if (props.disabled || props.loading) return false
  return (props.modelValue || '').trim().length >= props.minLength
}

const onInput = (e: Event) => {
  const val = (e.target as HTMLInputElement).value
  emit('update:modelValue', val)
}

const handleSubmit = () => {
  if (!canSubmit()) return
  isEmojiOpen.value = false
  emit('submit')
}

const insertEmoji = async (emoji: string) => {
  if (props.disabled) return
  const el = inputRef.value
  const current = props.modelValue || ''
  if (!el) {
    emit('update:modelValue', current + emoji)
    isEmojiOpen.value = false
    return
  }

  const start = el.selectionStart ?? current.length
  const end = el.selectionEnd ?? current.length
  const nextVal = current.slice(0, start) + emoji + current.slice(end)
  emit('update:modelValue', nextVal)
  isEmojiOpen.value = false

  await nextTick()
  const caret = start + emoji.length
  el.focus()
  try {
    el.setSelectionRange(caret, caret)
  } catch {
    // Ignore selection errors on unsupported types
  }
}

const handleDocumentClick = (e: MouseEvent) => {
  if (!isEmojiOpen.value) return
  if (rootRef.value && !rootRef.value.contains(e.target as Node)) {
    isEmojiOpen.value = false
  }
}

const handleKeyDown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && isEmojiOpen.value) {
    isEmojiOpen.value = false
    inputRef.value?.focus()
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  document.addEventListener('keydown', handleKeyDown)
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick)
  document.removeEventListener('keydown', handleKeyDown)
})
</script>

<template>
  <form
    ref="rootRef"
    @submit.prevent="handleSubmit"
    class="relative flex items-center gap-2 w-full"
  >
    <!-- Rounded Messenger-style Pill Input -->
    <div
      class="flex-1 flex items-center gap-1.5 pl-4 pr-1.5 py-1.5 rounded-full bg-[#f0f2f5] dark:bg-[#2a2c2f] border border-slate-200/80 dark:border-white/10 focus-within:border-purple-400 dark:focus-within:border-purple-500/70 focus-within:bg-white dark:focus-within:bg-[#222428] focus-within:ring-2 focus-within:ring-purple-500/20 transition-all min-w-0"
      :class="{ 'opacity-60 cursor-not-allowed': disabled }"
    >
      <input
        ref="inputRef"
        type="text"
        :value="modelValue"
        @input="onInput"
        :placeholder="placeholder"
        :disabled="disabled"
        :maxlength="maxlength"
        class="flex-1 min-w-0 bg-transparent text-xs sm:text-[13px] text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none py-1 disabled:cursor-not-allowed"
      />

      <!-- Smiley Emoji Trigger -->
      <button
        type="button"
        @click="isEmojiOpen = !isEmojiOpen"
        :disabled="disabled"
        aria-label="ជ្រើសរើស Emoji"
        :aria-expanded="isEmojiOpen"
        class="w-7 h-7 rounded-full flex items-center justify-center text-[#262626] dark:text-slate-200 hover:bg-black/8 dark:hover:bg-white/10 transition-all active:scale-95 cursor-pointer shrink-0 disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
      >
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-3.5 7.5a1.4 1.4 0 1 1 0 2.8 1.4 1.4 0 0 1 0-2.8zm7 0a1.4 1.4 0 1 1 0 2.8 1.4 1.4 0 0 1 0-2.8zM12 18c-2.66 0-4.91-1.56-5.73-3.78-.18-.49.18-1.02.71-1.02h10.04c.53 0 .89.53.71 1.02C16.91 16.44 14.66 18 12 18z" />
        </svg>
      </button>
    </div>

    <!-- Emoji Picker Popover -->
    <div
      v-if="isEmojiOpen"
      role="dialog"
      aria-label="បញ្ជី Emoji"
      class="absolute bottom-full right-0 mb-2 z-50 w-64 p-2.5 rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#34373a] shadow-2xl grid grid-cols-8 gap-1"
    >
      <button
        v-for="emoji in EMOJIS"
        :key="emoji"
        type="button"
        @click="insertEmoji(emoji)"
        class="w-7 h-7 rounded-lg flex items-center justify-center text-base hover:bg-slate-100 dark:hover:bg-[#2c2e33] transition-colors cursor-pointer"
      >
        {{ emoji }}
      </button>
    </div>

    <!-- Circular Purple Send Button -->
    <button
      v-if="showSend"
      type="submit"
      :disabled="!canSubmit()"
      :aria-label="sendLabel"
      :title="sendLabel"
      class="w-9 h-9 rounded-full bg-gradient-to-r from-[#7045F5] to-[#7c3aed] hover:opacity-95 text-white flex items-center justify-center shadow-sm transition-all active:scale-95 disabled:opacity-40 cursor-pointer shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
    >
      <Loader2 v-if="loading" class="w-4 h-4 animate-spin" aria-hidden="true" />
      <SendHorizontal v-else class="w-4 h-4" aria-hidden="true" />
    </button>
  </form>
</template>
