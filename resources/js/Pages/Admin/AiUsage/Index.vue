<script setup lang="ts">
// How many questions a student may ask the AI in a day, and what was really asked in the last seven days.
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { card, field, t } from '@/Components/Attendance/attendance'
import { i18n } from '@/Services/i18n'
import { dayName, shortDate, weekday } from '@/Components/Calendar/dates'
import { ownWords } from '@/lab/api'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps<{ limit: number; days: { date: string; answers: number }[]; students: number; reached: number; spent: boolean; share: number; paid: 'on' | 'off' | 'key' | 'credit' }>()
const warning = 'rounded-2xl border border-amber-400 bg-amber-50 p-4 text-sm leading-relaxed text-amber-950 dark:border-amber-600 dark:bg-amber-950/40 dark:text-amber-100'
const form = useForm({ limit: props.limit })
const save = () => form.post('/admin/ai-usage', { preserveScroll: true, onSuccess: () => form.defaults() })
const km = computed(() => i18n.locale.value === 'km')
const today = computed(() => props.days.at(-1)?.answers ?? 0)
const most = computed(() => Math.max(1, ...props.days.map(day => day.answers)))
const facts = computed(() => [
  { name: t('សំណួរដែល AI ឆ្លើយថ្ងៃនេះ', 'Questions the AI answered today'), value: today.value },
  { name: t('អ្នកប្រើថ្ងៃនេះ', 'People who asked today'), value: props.students },
  { name: t('អ្នកដែលអស់ចំនួនថ្ងៃនេះ', 'People with none left today'), value: props.reached },
])
</script>

<template>
  <AdminLayout plain :title="t('ចំនួនសំណួរ AI', 'AI Usage')">
    <div class="max-w-[960px] space-y-5 pb-8">
      <div><h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ t('ចំនួនសំណួរ AI', 'AI Usage') }}</h1><p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('កំណត់ថានិស្សិតម្នាក់អាចសួរ AI ប៉ុន្មានសំណួរក្នុងមួយថ្ងៃ។ ចំនួនរាប់ឡើងវិញនៅម៉ោង ១២ យប់។', 'Set how many questions a student may ask the AI in a day. Counting starts again at midnight.') }}</p></div>

      <p v-if="spent && paid !== 'on'" role="status" :class="warning" data-spent>{{ t('ចំនួន AI ឥតគិតថ្លៃរបស់គណនី Cloudflare អស់សម្រាប់ថ្ងៃនេះហើយ។ AI នឹងឆ្លើយវិញនៅម៉ោង ៧ ព្រឹក ឬភ្លាមៗពេលប្ដូរគណនីទៅ Workers Paid ឬពេល OpenAI មាន credit។', 'The free AI allowance of the Cloudflare account is used up for today. The AI answers again at 7 in the morning, or as soon as the account is on Workers Paid or OpenAI has credit.') }}</p>
      <p v-else-if="spent" role="status" :class="[card, 'p-4 text-sm leading-relaxed text-slate-700 dark:text-slate-200']" data-paid-now>{{ t('ចំនួនឥតគិតថ្លៃថ្ងៃនេះអស់ហើយ។ OpenAI កំពុងឆ្លើយជំនួស ហើយគិតលុយពី credit របស់សាលា។', 'Today’s free allowance is used up. OpenAI answers instead, paid from the school’s credit.') }}</p>
      <p v-if="paid === 'credit' || paid === 'key'" role="status" :class="warning" data-paid-problem>{{ paid === 'credit' ? t('OpenAI បដិសេធ ព្រោះអស់ credit ឬដល់កម្រិតចំណាយ។ សូមបន្ថែម credit នៅ platform.openai.com។', 'OpenAI refused: no credit left, or the spending limit is reached. Add credit at platform.openai.com.') : t('OpenAI បដិសេធ API key។ សូមពិនិត្យ OPENAI_API_KEY ក្នុង Render។', 'OpenAI refused the API key. Check OPENAI_API_KEY in Render.') }}</p>

      <form :class="[card, 'p-4 md:p-5']" @submit.prevent="save">
        <label for="ai-limit" class="block font-medium text-slate-900 dark:text-white">{{ t('សំណួរក្នុងមួយថ្ងៃ សម្រាប់និស្សិតម្នាក់', 'Questions a day for each student') }}</label>
        <div class="mt-2 flex flex-wrap items-center gap-3">
          <input id="ai-limit" v-model.number="form.limit" type="number" min="10" max="500" step="1" required inputmode="numeric" :class="[field, 'w-32!']" :aria-invalid="!!form.errors.limit" aria-describedby="ai-limit-note" />
          <button type="submit" :disabled="form.processing || !form.isDirty" class="min-h-11 cursor-pointer rounded-full bg-blue-600 px-6 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-default disabled:opacity-50">{{ form.processing ? t('កំពុងរក្សាទុក…', 'Saving…') : t('រក្សាទុក', 'Save') }}</button>
        </div>
        <p v-if="form.errors.limit" role="alert" class="mt-2 text-sm text-rose-700 dark:text-rose-400">{{ ownWords(form.errors.limit, km) }}</p>
        <p id="ai-limit-note" class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('ពី 10 ដល់ 500។ សំណួរអំពីពិន្ទុ កិច្ចការ និងវគ្គសិក្សារបស់និស្សិត ឆ្លើយដោយ E-LMS ផ្ទាល់ មិនរាប់ទេ។', 'From 10 to 500. Questions about a student’s own scores, deadlines and courses are answered by the E-LMS itself and are not counted.') }}</p>
      </form>

      <section v-if="paid !== 'on'" :class="[card, 'p-4 md:p-5']" data-share>
        <div class="flex items-baseline justify-between gap-3"><h2 class="font-medium text-slate-900 dark:text-white">{{ t('AI ឥតគិតថ្លៃរបស់សាលាថ្ងៃនេះ', 'The school’s free AI today') }}</h2><span class="tabular-nums text-slate-900 dark:text-white">{{ t('ប្រហែល', 'about') }} {{ share }}%</span></div>
        <div class="mt-3 h-2.5 rounded-full bg-slate-100 dark:bg-slate-700/60"><span class="block h-full rounded-full" :class="share >= 80 ? 'bg-amber-500' : 'bg-blue-600'" :style="{ width: `${share}%` }"></span></div>
        <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('រាប់ឡើងវិញនៅម៉ោង ៧ ព្រឹក។ ពី 50% ឈប់ណែនាំពាក្យពេលសរសេរ ហើយពី 80% ឈប់គូររូប និង Deep research ដើម្បីទុកសម្រាប់សំណួរ។', 'Counting starts again at 7 in the morning. From 50% words are no longer suggested while typing, and from 80% drawing and Deep research pause, to keep the rest for questions.') }}</p>
      </section>

      <dl class="grid gap-3 sm:grid-cols-3"><div v-for="fact in facts" :key="fact.name" :class="[card, 'p-4']"><dt class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ fact.name }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-900 dark:text-white">{{ fact.value }}</dd></div></dl>

      <section :class="[card, 'p-4 md:p-5']">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ t('៧ ថ្ងៃចុងក្រោយ', 'The last 7 days') }}</h2>
        <ul role="list" class="mt-3 space-y-2.5">
          <li v-for="day in days" :key="day.date" class="grid grid-cols-[7.5rem_1fr_3rem] items-center gap-3 text-sm">
            <span class="truncate text-slate-600 dark:text-slate-300">{{ dayName(weekday(day.date), true) }} {{ shortDate(day.date) }}</span>
            <span class="h-2.5 rounded-full bg-slate-100 dark:bg-slate-700/60"><span class="block h-full rounded-full bg-blue-600" :style="{ width: `${(day.answers / most) * 100}%` }"></span></span>
            <span class="text-right tabular-nums text-slate-900 dark:text-white">{{ day.answers }}</span>
          </li>
        </ul>
      </section>
    </div>
  </AdminLayout>
</template>
