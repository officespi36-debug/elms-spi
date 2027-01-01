<script setup lang="ts">
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import { Moon, Sun } from 'lucide-vue-next'
import { say, t, when, isKm, type Text } from '@/Components/Student/Lab/work'
import { useTheme } from '@/composables/useTheme'
import { i18n } from '@/Services/i18n'

// Anybody may open this page from the QR code on a student card.
const props = defineProps<{
  state: 'valid' | 'unknown' | 'lost' | 'closed' | 'expired'
  student: { name: Text; code: string | null; number: string; major: Text | null; issued_at: string | null; expires_at: string | null } | null
  checked_at: string
}>()
const { isDark, toggleTheme } = useTheme()
const look = computed(() => ({
  valid: { image: 'present', title: t('កាតនិស្សិតនេះត្រឹមត្រូវ', 'This student card is valid'), about: '' },
  unknown: { image: 'look', title: t('រកមិនឃើញកាតនេះទេ', 'This card was not found'), about: t('កូដនេះប្រហែលត្រូវបានប្តូរហើយ។ សូមឲ្យនិស្សិតបើកកាតពីគណនីរបស់ខ្លួន។', 'The code may have been replaced. Ask the student to open the card in their account.') },
  lost: { image: 'absent', title: t('កាតនេះត្រូវបានរាយការណ៍ថាបាត់', 'This card was reported lost'), about: t('សូមកុំទទួលយកកាតនេះ។ អាចជូនដំណឹងមកសាលា។', 'Do not accept it. Please tell the school.') },
  closed: { image: 'absent', title: t('កាតនេះលែងប្រើបាន', 'This card is no longer in use'), about: t('សូមទាក់ទងសាលា ដើម្បីដឹងបន្ថែម។', 'Contact the school to learn more.') },
  expired: { image: 'late', title: t('កាតនេះហួសសុពលភាព', 'This card has expired'), about: t('និស្សិតត្រូវស្នើកាតថ្មីពីការិយាល័យ។', 'The student has to ask the office for a new one.') },
})[props.state])
const facts = computed(() => (props.student ? [
  [t('លេខនិស្សិត', 'Student ID'), props.student.code],
  [t('ជំនាញ', 'Program'), say(props.student.major)],
  [t('លេខកាត', 'Card number'), props.student.number],
  [t('ថ្ងៃចេញ', 'Issued'), props.student.issued_at && when(props.student.issued_at, false)],
  [t('ប្រើបានដល់', 'Valid until'), props.student.expires_at && when(props.student.expires_at, false)],
].filter(([, value]) => value) as [string, string][] : []))
</script>

<template>
  <Head :title="t('ពិនិត្យកាតនិស្សិត', 'Check a student card')"><meta name="robots" content="noindex, nofollow" /></Head>
  <div class="calendar-shell min-h-dvh bg-(--d-canvas) text-(color:--d-ink) notranslate" translate="no">
    <header class="border-b border-(--d-line) bg-(--d-panel)"><div class="mx-auto flex h-16 max-w-[720px] items-center gap-3 px-4 sm:px-6"><a href="/" class="flex min-w-0 flex-1 items-center gap-3"><img :src="'/images/elms-logo.svg'" alt="" width="40" height="40" class="size-10 rounded-full" /><span class="truncate text-[15px] font-medium">Saint Paul Institute</span></a><button type="button" class="h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-(--d-raised)" @click="i18n.setLanguage(isKm() ? 'en' : 'km')">{{ isKm() ? 'English' : 'ខ្មែរ' }}</button><button type="button" class="grid size-10 cursor-pointer place-items-center rounded-lg hover:bg-(--d-raised)" :aria-label="t('ប្តូរពន្លឺ', 'Change theme')" @click="toggleTheme()"><Sun v-if="isDark" class="size-5" aria-hidden="true" /><Moon v-else class="size-5" aria-hidden="true" /></button></div></header>
    <main class="mx-auto max-w-[720px] px-4 pb-16 pt-10 sm:px-6 sm:pt-14">
      <p class="flex items-center gap-3 text-[16px] leading-relaxed text-(color:--d-muted)"><img :src="'/images/glyphs/id-card.svg'" alt="" width="32" height="32" class="size-8" />{{ t('ពិនិត្យកាតនិស្សិត', 'Student card check') }}</p>
      <section class="mt-5 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-6 sm:p-9" :data-card-state="state">
        <h1 class="flex items-center gap-4 text-[22px] font-light leading-[1.5] sm:text-[28px]"><img :src="`/images/glyphs/${look.image}.svg`" alt="" width="44" height="44" class="size-11 shrink-0" />{{ look.title }}</h1>
        <p v-if="look.about" class="mt-3 text-[16px] leading-relaxed text-(color:--d-muted)">{{ look.about }}</p>
        <template v-if="student">
          <p class="mt-7 text-[26px] font-medium leading-[1.5]">{{ student.name.km }}</p><p v-if="student.name.en !== student.name.km" class="text-[18px] leading-relaxed text-(color:--d-muted)">{{ student.name.en }}</p>
          <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-(--d-line) pt-6 sm:grid-cols-2"><div v-for="[name, value] in facts" :key="name" class="min-w-0"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ name }}</dt><dd class="text-[16px] leading-relaxed [overflow-wrap:anywhere]">{{ value }}</dd></div></dl>
        </template>
        <p class="mt-7 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('ពិនិត្យនៅ', 'Checked') }} {{ when(checked_at) }}</p>
      </section>
    </main>
  </div>
</template>
