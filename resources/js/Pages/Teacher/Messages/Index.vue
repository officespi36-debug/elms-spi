<script setup lang="ts">
import Messenger from '@/Components/Messages/Messenger.vue'
import type { Desk } from '@/Components/Messages/types'
import { glyph, t } from '@/Components/Student/Lab/work'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'

defineProps<{ desk: Desk }>()
</script>

<template>
  <TeacherLayout :title="t('សារ', 'Messages')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 text-(color:--d-ink) notranslate" translate="no">
      <header class="flex items-center gap-4 pb-4"><img :src="glyph('message')" alt="" width="52" height="52" class="size-10 shrink-0 sm:size-[48px]" /><h1 class="text-2xl font-semibold leading-[1.5]">{{ t('សារ', 'Messages') }}</h1></header>
      <Messenger :desk="desk" base="/teacher/messages" role="teacher" />
    </div>
  </TeacherLayout>
</template>
