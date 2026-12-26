<script setup lang="ts">
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { field, isKm, label, looks, outline, problem, solid, t, type CourseOption, type Look } from './desk'

const props = defineProps<{ courses: CourseOption[]; look: Look; to: string }>()
const emit = defineEmits<{ close: [] }>()
const form = useForm({ course_id: props.courses.length === 1 ? props.courses[0].id : ('' as number | ''), title: '', content: '' })
watch(() => form.data(), (now, before) => { for (const key of Object.keys(now) as (keyof typeof now)[]) if (now[key] !== before[key]) form.clearErrors(key) })
const save = () => form.post(props.to, { preserveScroll: true, onSuccess: () => emit('close') })
</script>

<template>
  <form :class="[looks[look].card, 'p-4 sm:p-6']" novalidate @submit.prevent="save">
    <h2 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('ប្រធានបទថ្មី', 'New topic') }}</h2>
    <div class="mt-4 max-w-3xl space-y-4">
      <div><label for="tp-course" :class="label">{{ t('វគ្គសិក្សា', 'Course') }}</label>
        <select id="tp-course" v-model="form.course_id" :class="[field, looks[look].focus]"><option value="" disabled>{{ t('ជ្រើសវគ្គ', 'Choose a course') }}</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ isKm() ? c.title_kh : c.title }}</option></select>
        <p v-if="form.errors.course_id" role="alert" :class="problem">{{ form.errors.course_id }}</p></div>
      <div><label for="tp-title" :class="label">{{ t('ចំណងជើង', 'Title') }}</label><input id="tp-title" v-model="form.title" maxlength="200" :class="[field, looks[look].focus]" /><p v-if="form.errors.title" role="alert" :class="problem">{{ form.errors.title }}</p></div>
      <div><label for="tp-text" :class="label">{{ t('ខ្លឹមសារ', 'Message') }}</label><textarea id="tp-text" v-model="form.content" rows="4" maxlength="5000" :class="[field, looks[look].focus]"></textarea><p v-if="form.errors.content" role="alert" :class="problem">{{ form.errors.content }}</p></div>
      <div class="flex flex-wrap gap-3"><button type="submit" :disabled="form.processing" :class="[solid, looks[look].solid]">{{ t('បង្ហោះប្រធានបទ', 'Post topic') }}</button><button type="button" :class="outline" @click="emit('close')">{{ t('បោះបង់', 'Cancel') }}</button></div>
    </div>
  </form>
</template>
