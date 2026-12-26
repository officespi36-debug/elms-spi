<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { outline, solid, t } from '@/Components/Discussions/desk'

defineProps<{ text: string; busy?: boolean }>()
defineEmits<{ yes: []; no: [] }>()
const no = ref<HTMLButtonElement>()
onMounted(() => no.value?.focus())
</script>

<template>
  <div role="alertdialog" :aria-label="text" class="flex flex-wrap items-center gap-3 rounded-xl bg-rose-50 px-4 py-3 dark:bg-rose-950/40" @keydown.esc="$emit('no')">
    <p class="min-w-48 flex-1 text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ text }}</p>
    <button type="button" data-yes :disabled="busy" :class="[solid, 'bg-rose-700 text-white hover:bg-rose-800']" @click="$emit('yes')">{{ t('លុប', 'Delete') }}</button>
    <button ref="no" type="button" :class="outline" @click="$emit('no')">{{ t('ទុកវិញ', 'Keep') }}</button>
  </div>
</template>
