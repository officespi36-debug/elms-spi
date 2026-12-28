<script setup lang="ts">
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { ChevronRight, LoaderCircle, Plus, Trash2 } from 'lucide-vue-next'
import { CATEGORIES, categoryName } from '@/Components/Discussions/desk'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, field, label, plain, primary, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, type Text } from '@/Components/Student/Lab/work'
import { ownWords } from '@/lab/api'

// The common questions on the students' help page.
export interface Faq { id: number; category: string; published: boolean; question: Text; answer: Text }
defineProps<{ rows: Faq[] }>()
const quietly = { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' } }
const openId = ref<number | null>(null) // 0: a new one
const removing = ref(false)
const form = useForm({ category: 'General', question_km: '', question_en: '', answer_km: '', answer_en: '', published: true })
const open = (row?: Faq) => {
  removing.value = false
  form.clearErrors()
  Object.assign(form, row
    ? { category: row.category, question_km: row.question.km, question_en: row.question.en === row.question.km ? '' : row.question.en, answer_km: row.answer.km, answer_en: row.answer.en === row.answer.km ? '' : row.answer.en, published: row.published }
    : { category: 'General', question_km: '', question_en: '', answer_km: '', answer_en: '', published: true })
  openId.value = row?.id ?? 0
}
const close = () => { openId.value = null }
const save = () => (openId.value ? form.put(`/admin/discussions/tickets/faqs/${openId.value}`, { ...quietly, onSuccess: close }) : form.post('/admin/discussions/tickets/faqs', { ...quietly, onSuccess: close }))
const remove = () => router.delete(`/admin/discussions/tickets/faqs/${openId.value}`, { ...quietly, onSuccess: close })
const wrong = (key: 'question_km' | 'answer_km') => (form.errors[key] ? ownWords(form.errors[key]!, isKm()) : '')
</script>

<template>
  <div class="calendar-shell text-(color:--d-ink) notranslate" translate="no" data-help-faqs>
    <div class="flex flex-wrap items-center gap-4"><p class="min-w-0 flex-1 basis-64" :class="quiet">{{ t('សំណួរទាំងនេះបង្ហាញលើទំព័រជំនួយរបស់និស្សិត។', 'These questions appear on the students’ help page.') }}</p><button type="button" :class="primary" data-add-faq @click="open()"><Plus class="size-4" aria-hidden="true" />{{ t('បន្ថែមសំណួរ', 'Add a question') }}</button></div>
    <section class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4">
      <ul v-if="rows.length" class="divide-y divide-(--d-line)"><li v-for="row in rows" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-faq="row.id" @click="open(row)"><span class="min-w-0 flex-1"><span class="block text-[15px] font-medium leading-relaxed">{{ say(row.question) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ categoryName(row.category) }} · {{ say(row.answer) }}</span></span><span v-if="!row.published" class="shrink-0 text-sm text-(color:--d-muted)">{{ t('លាក់', 'Hidden') }}</span><ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
      <p v-else class="px-3 py-12 text-center" :class="quiet">{{ t('មិនទាន់មានសំណួរ', 'No questions yet') }}</p>
    </section>
    <PanelDialog :open="openId !== null" :title="openId ? t('កែសំណួរ', 'Edit the question') : t('សំណួរថ្មី', 'A new question')" :image="glyph('help')" @close="close">
      <form id="faq-form" class="space-y-4" novalidate @submit.prevent="save">
        <div><label for="faq-kind" :class="label">{{ t('ប្រភេទ', 'Kind') }}</label><select id="faq-kind" v-model="form.category" :class="field"><option v-for="(_, key) in CATEGORIES" :key="key" :value="key">{{ categoryName(key) }}</option></select></div>
        <div><label for="faq-qk" :class="label">{{ t('សំណួរ (ខ្មែរ)', 'Question (Khmer)') }}</label><input id="faq-qk" v-model="form.question_km" maxlength="250" lang="km" :class="field" :aria-invalid="!!wrong('question_km')" /><p v-if="wrong('question_km')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('question_km') }}</p></div>
        <div><label for="faq-ak" :class="label">{{ t('ចម្លើយ (ខ្មែរ)', 'Answer (Khmer)') }}</label><textarea id="faq-ak" v-model="form.answer_km" rows="4" maxlength="3000" lang="km" :class="field" :aria-invalid="!!wrong('answer_km')"></textarea><p v-if="wrong('answer_km')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('answer_km') }}</p></div>
        <div><label for="faq-qe" :class="label">{{ t('សំណួរ (អង់គ្លេស បើមាន)', 'Question (English, optional)') }}</label><input id="faq-qe" v-model="form.question_en" maxlength="250" lang="en" :class="field" /></div>
        <div><label for="faq-ae" :class="label">{{ t('ចម្លើយ (អង់គ្លេស បើមាន)', 'Answer (English, optional)') }}</label><textarea id="faq-ae" v-model="form.answer_en" rows="4" maxlength="3000" lang="en" :class="field"></textarea></div>
        <label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px]"><input v-model="form.published" type="checkbox" class="size-5 accent-(--d-accent)" />{{ t('បង្ហាញឲ្យនិស្សិតឃើញ', 'Show it to students') }}</label>
        <p v-if="removing" role="alert" class="text-[15px] leading-relaxed" :class="bad">{{ t('លុបសំណួរនេះជារៀងរហូត?', 'Delete this question for good?') }}</p>
      </form>
      <template #actions><template v-if="removing"><button type="button" :class="primary" data-delete-faq @click="remove">{{ t('បាទ/ចាស លុប', 'Yes, delete') }}</button><button type="button" :class="plain" @click="removing = false">{{ t('ទេ', 'No') }}</button></template><template v-else><button type="submit" form="faq-form" :class="primary" :disabled="form.processing" data-save-faq><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button><button v-if="openId" type="button" :class="plain" @click="removing = true"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button></template></template>
    </PanelDialog>
  </div>
</template>
