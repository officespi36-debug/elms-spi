<script setup lang="ts">
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { CATEGORIES, categoryName, field, label, looks, outline, problem, solid, t } from '@/Components/Discussions/desk'

const emit = defineEmits<{ close: [] }>()
const form = useForm({ category: 'General', subject: '', message: '' })
watch(() => form.data(), (now, before) => { for (const key of Object.keys(now) as (keyof typeof now)[]) if (now[key] !== before[key]) form.clearErrors(key) })
const save = () => form.post('/student/discussions/tickets', { preserveScroll: true, onSuccess: () => emit('close') })
const input = [field, looks.student.focus]
</script>

<template>
  <form :class="[looks.student.card, 'p-4 sm:p-6']" novalidate @submit.prevent="save">
    <h2 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('ស្នើសុំជំនួយពីការិយាល័យ', 'Ask the support office') }}</h2>
    <div class="mt-4 max-w-3xl space-y-4">
      <div><label for="tk-kind" :class="label">{{ t('អំពីអ្វី', 'About') }}</label><select id="tk-kind" v-model="form.category" :class="input"><option v-for="(_, key) in CATEGORIES" :key="key" :value="key">{{ categoryName(key) }}</option></select></div>
      <div><label for="tk-subject" :class="label">{{ t('ប្រធានបទ', 'Subject') }}</label><input id="tk-subject" v-model="form.subject" maxlength="200" :class="input" /><p v-if="form.errors.subject" role="alert" :class="problem">{{ form.errors.subject }}</p></div>
      <div><label for="tk-text" :class="label">{{ t('ពន្យល់បញ្ហា', 'Describe the problem') }}</label><textarea id="tk-text" v-model="form.message" rows="4" maxlength="5000" :class="input"></textarea><p v-if="form.errors.message" role="alert" :class="problem">{{ form.errors.message }}</p></div>
      <div class="flex flex-wrap gap-3"><button type="submit" :disabled="form.processing" :class="[solid, looks.student.solid]">{{ t('ផ្ញើសំណើ', 'Send request') }}</button><button type="button" :class="outline" @click="emit('close')">{{ t('បោះបង់', 'Cancel') }}</button></div>
    </div>
  </form>
</template>
