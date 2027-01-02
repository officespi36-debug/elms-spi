<script setup lang="ts">
import { computed, useTemplateRef } from 'vue'
import { useLanguage } from '@/Services/i18n'

// Asks once before a student joins a course of another program, so that programs are not mixed by a wrong click.
const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const box = useTemplateRef<HTMLDialogElement>('box')
let join: () => void = () => {}
const open = (go: () => void) => {
  join = go
  box.value?.showModal()
}
const yes = () => {
  box.value?.close()
  join()
}
defineExpose({ open })
</script>

<template>
  <dialog ref="box" class="m-auto w-[min(440px,calc(100vw-32px))] rounded-[28px] border border-(--d-line) bg-(--d-panel) p-6 text-(color:--d-ink) backdrop:bg-black/50" aria-labelledby="other-program" data-other-program @click="$event.target === box && box?.close()">
    <h2 id="other-program" class="text-lg font-medium leading-relaxed">{{ km ? 'វគ្គនេះជារបស់ជំនាញផ្សេង' : 'This course belongs to another program' }}</h2>
    <p class="mt-2 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'បើចុះឈ្មោះ វគ្គនេះនឹងបង្ហាញក្នុងផ្ទាំងគ្រប់គ្រង និងវគ្គសិក្សារបស់អ្នក។' : 'If you enroll, it will appear on your dashboard and in your courses.' }}</p>
    <div class="mt-6 flex flex-wrap justify-end gap-2.5">
      <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" data-join @click="yes">{{ km ? 'ចុះឈ្មោះ' : 'Enroll' }}</button>
      <button type="button" autofocus class="dash-solid h-11 cursor-pointer px-5 text-sm" @click="box?.close()">{{ km ? 'មិនចុះឈ្មោះ' : 'Do not enroll' }}</button>
    </div>
  </dialog>
</template>
