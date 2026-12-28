<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import Messenger from '@/Components/Messages/Messenger.vue'
import type { Desk } from '@/Components/Messages/types'
import { glyph, t } from '@/Components/Student/Lab/work'
import StudentLayout from '@/Layouts/StudentLayout.vue'

defineProps<{ desk: Desk }>()
</script>

<template>
  <StudentLayout :title="t('ទំនាក់ទំនង', 'Communication')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 text-(color:--d-ink) notranslate" translate="no">
      <header class="flex items-center justify-between gap-4 pb-4 pt-1">
        <div class="flex min-w-0 items-center gap-3.5"><img :src="glyph('message')" alt="" width="52" height="52" class="size-10 shrink-0 sm:size-[52px]" /><h1 class="text-[26px] font-light leading-[1.5] sm:text-[36px]">{{ t('ទំនាក់ទំនង', 'Communication') }}</h1></div>
        <Link href="/student/discussions/my-questions" class="dash-outline h-11 shrink-0 px-4 text-sm"><img :src="glyph('discussion')" alt="" width="20" height="20" class="size-5" /><span class="max-sm:sr-only">{{ t('សំណួរ និងប្រធានបទ', 'Questions and topics') }}</span></Link>
      </header>
      <Messenger :desk="desk" base="/student/messages" role="student" />
    </div>
  </StudentLayout>
</template>
