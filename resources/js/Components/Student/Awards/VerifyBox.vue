<script setup lang="ts">
import { computed } from 'vue'
import { t } from '@/Components/Student/Lab/work'
import type { Verified } from './awards'

// What the register says about a number. Used by the student page, the office and the public page.
const props = defineProps<{ result: Verified }>()
const facts = computed(() => {
  const r = props.result
  return [
    [t('ឈ្មោះ', 'Name'), t(r.student_name_kh || r.student_name || '', r.student_name || '')],
    [t('លេខនិស្សិត', 'Student ID'), r.student_id],
    [r.is_student_id ? t('កំពុងរៀន', 'Studying') : t('វគ្គសិក្សា', 'Course'), r.course_name],
    [t('ជំនាញ', 'Major'), r.major_name],
    [t('និទ្ទេស', 'Grade'), r.grade ? [r.grade, r.score != null && `${r.score}%`].filter(Boolean).join(' · ') : null],
    [r.is_student_id ? t('ចុះឈ្មោះថ្ងៃ', 'Registered') : t('ថ្ងៃចេញ', 'Issued'), r.issued_at],
    [t('លេខវិញ្ញាបនបត្រ', 'Certificate number'), r.is_student_id ? null : r.certificate_number],
    [t('ថ្ងៃដកហូត', 'Revoked on'), r.revoked_at],
    [t('មូលហេតុ', 'Reason'), r.revocation_reason],
  ].filter(([, value]) => value) as [string, string][]
})
const look = computed(() => ({
  valid: { image: 'present', title: props.result.is_student_id ? t('និស្សិតនេះមានក្នុងបញ្ជីសាលា', 'This student is registered at the school') : t('វិញ្ញាបនបត្រនេះត្រឹមត្រូវ', 'This certificate is genuine') },
  revoked: { image: 'absent', title: t('វិញ្ញាបនបត្រនេះត្រូវបានដកហូត', 'This certificate was revoked') },
  not_found: { image: 'inspect', title: t('រកមិនឃើញលេខនេះទេ', 'This number was not found') },
  idle: { image: 'inspect', title: '' },
})[props.result.status])
</script>

<template>
  <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" role="status" :data-result="result.status">
    <h2 class="flex items-center gap-3.5 text-xl leading-relaxed text-(color:--d-ink)"><img :src="`/images/glyphs/${look.image}.svg`" alt="" width="36" height="36" class="size-9 shrink-0" />{{ look.title }}</h2>
    <dl v-if="facts.length" class="mt-5 grid gap-x-8 gap-y-4 sm:grid-cols-2"><div v-for="[name, value] in facts" :key="name" class="min-w-0"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ name }}</dt><dd class="text-[15px] leading-relaxed text-(color:--d-ink) [overflow-wrap:anywhere]">{{ value }}</dd></div></dl>
    <p v-else class="mt-2 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សូមពិនិត្យលេខម្តងទៀត។ ឧទាហរណ៍៖ ELMS-2026-000012', 'Check the number again. Example: ELMS-2026-000012') }}</p>
  </section>
</template>
