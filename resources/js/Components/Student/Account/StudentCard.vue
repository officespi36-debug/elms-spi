<script setup lang="ts">
import { ref, watch } from 'vue'
import QRCode from 'qrcode'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import { glyph, say, t, when, type Text } from '@/Components/Student/Lab/work'

// The student card, front and back, in the size of a bank card. Its colours are its own, also in dark mode and on paper.
const props = defineProps<{ person: { name: string; name_kh: string; photo: string | null; code: string | null; major: Text | null; faculty: Text | null }; card: { number: string; link: string; issued_at: string | null; expires_at: string | null; state: 'active' | 'lost' } }>()
const code = ref('')
watch(() => props.card.link, async link => { code.value = await QRCode.toDataURL(link, { width: 480, margin: 0, errorCorrectionLevel: 'M', color: { dark: '#101b3b', light: '#ffffff' } }).catch(() => '') }, { immediate: true })
</script>

<template>
  <div class="card-pair grid gap-5 md:grid-cols-2" :class="card.state === 'lost' && 'opacity-45 grayscale'" data-card>
    <section class="student-card" :aria-label="t('ផ្នែកខាងមុខ', 'Front')">
      <header class="flex items-center gap-[3%] bg-[#13224a] px-[5%] py-[3.2%] text-white"><img :src="'/images/elms-logo.svg'" alt="" class="size-[13cqw] rounded-full bg-white object-contain" /><div class="min-w-0"><p class="font-medium text-[4.6cqw] leading-[1.55]">វិទ្យាស្ថាន សន្តប៉ូល</p><p class="text-[3.2cqw] leading-[1.5] text-[#c9d4f2]">Saint Paul Institute</p></div><p class="ml-auto text-right text-[3.2cqw] leading-[1.5] text-[#ffd98a]">កាតនិស្សិត<br />Student card</p></header>
      <div class="flex flex-1 items-center gap-[5%] px-[5%]">
        <PersonAvatar :src="person.photo" :name="person.name" class="size-[21cqw] rounded-[3cqw]! border-0! text-[8cqw]!" />
        <div class="min-w-0 flex-1"><p class="text-[5cqw] font-semibold leading-[1.4] [overflow-wrap:anywhere] line-clamp-2">{{ person.name_kh || person.name }}</p><p v-if="person.name_kh && person.name_kh !== person.name" class="truncate text-[3.7cqw] leading-[1.45]">{{ person.name }}</p><p class="mt-[.5cqw] truncate text-[3.2cqw] leading-[1.55] text-[#4a5674]">{{ say(person.major) }}</p><p class="truncate text-[3cqw] leading-[1.55] text-[#4a5674]">{{ say(person.faculty) }}</p></div>
      </div>
      <footer class="flex items-end justify-between border-t border-[#dfe4f0] px-[5%] py-[2.6%] text-[3.2cqw] leading-[1.5]"><span class="flex items-center gap-[2.4cqw]"><img :src="glyph('id-card')" alt="" class="size-[7.6cqw] shrink-0" /><span><span class="text-[#4a5674]">{{ t('លេខនិស្សិត', 'Student ID') }}</span><b class="block text-[4cqw] font-semibold tabular-nums">{{ person.code || '—' }}</b></span></span><span class="flex items-center gap-[2.4cqw]"><img :src="glyph('calendar')" alt="" class="size-[7.6cqw] shrink-0" /><span><span class="text-[#4a5674]">{{ t('មានសុពលភាពដល់', 'Valid until') }}</span><b class="block text-[3.6cqw] font-medium tabular-nums">{{ when(card.expires_at, false) }}</b></span></span></footer>
    </section>

    <section class="student-card" :aria-label="t('ផ្នែកខាងក្រោយ', 'Back')">
      <div class="flex flex-1 items-center gap-[5%] px-[6%]">
        <img v-if="code" :src="code" :alt="t('កូដ QR សម្រាប់ពិនិត្យកាត', 'QR code to check the card')" class="w-[37cqw] shrink-0" />
        <div class="min-w-0"><img :src="glyph('look')" alt="" class="mb-[1.5cqw] size-[9cqw]" /><p class="text-[4.4cqw] font-medium leading-[1.6]">{{ t('ស្កេនដើម្បីពិនិត្យកាត', 'Scan to check this card') }}</p><p class="mt-[1cqw] text-[3.2cqw] leading-[1.7] text-[#4a5674]">{{ t('បើរើសបានកាតនេះ សូមប្រគល់ឲ្យការិយាល័យសាលា។', 'If you find this card, please return it to the school office.') }}</p></div>
      </div>
      <footer class="flex items-end justify-between bg-[#13224a] px-[5%] py-[3%] text-[3.2cqw] leading-[1.5] text-[#c9d4f2]"><span class="flex items-center gap-[2.4cqw]"><img :src="glyph('qr')" alt="" class="size-[7.6cqw] shrink-0" /><span>{{ t('លេខកាត', 'Card number') }}<b class="block text-[3.8cqw] font-medium tabular-nums text-white">{{ card.number }}</b></span></span><span class="flex items-center gap-[2.4cqw]"><img :src="glyph('calendar')" alt="" class="size-[7.6cqw] shrink-0" /><span>{{ t('ថ្ងៃចេញ', 'Issued') }}<b class="block text-[3.6cqw] font-medium tabular-nums text-white">{{ when(card.issued_at, false) }}</b></span></span></footer>
    </section>
  </div>
</template>

<style scoped>
.student-card { container-type: inline-size; display: flex; flex-direction: column; aspect-ratio: 85.6 / 54; width: 100%; overflow: hidden; border-radius: 16px; border: 1px solid #cfd6e6; background: #fff; color: #101b3b; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
</style>
