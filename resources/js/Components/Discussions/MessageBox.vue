<script setup lang="ts">
import { SendHorizontal } from 'lucide-vue-next'
import { field, looks, problem, solid, t, type Look } from './desk'

// One box to write a message. Ctrl+Enter sends.
const text = defineModel<string>({ required: true })
withDefaults(defineProps<{ look?: Look; name: string; button?: string; busy?: boolean; error?: string; max?: number }>(), { look: 'student', button: '', error: '', max: 2000 })
const emit = defineEmits<{ send: [] }>()
const submit = () => { if (text.value.trim()) emit('send') }
</script>

<template>
  <form class="flex flex-col gap-2 sm:flex-row sm:items-end" @submit.prevent="submit">
    <div class="min-w-0 flex-1">
      <textarea v-model="text" rows="2" :maxlength="max" :aria-label="name" :placeholder="name" :class="[field, looks[look].focus, 'block resize-y']" @keydown.ctrl.enter.prevent="submit"></textarea>
      <p v-if="error" role="alert" :class="problem">{{ error }}</p>
    </div>
    <button type="submit" :disabled="busy || !text.trim()" :class="[solid, looks[look].solid]"><SendHorizontal class="size-4" aria-hidden="true" />{{ button || t('ផ្ញើ', 'Send') }}</button>
  </form>
</template>
