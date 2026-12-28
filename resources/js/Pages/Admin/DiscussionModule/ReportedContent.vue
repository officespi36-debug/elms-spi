<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ChevronRight, LoaderCircle, Trash2 } from 'lucide-vue-next'
import { reasonName, type Report } from '@/Components/Messages/types'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, t, when } from '@/Components/Student/Lab/work'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ownWords } from '@/lab/api'

interface Row extends Report { by: string; message: boolean }
const props = defineProps<{ reports: Row[] }>()
const tab = ref<'waiting' | 'decided'>('waiting')
const lists = computed(() => ({ waiting: props.reports.filter(row => row.state === 'waiting'), decided: props.reports.filter(row => row.state !== 'waiting') }))
const openId = ref(0)
const opened = computed(() => props.reports.find(row => row.id === openId.value) ?? null)
const answer = ref('')
const busy = ref('')
const problem = ref('')
const said = ref('')
watch(openId, () => { answer.value = ''; problem.value = '' })
const stateName = (row: Row) => ({ waiting: t('រង់ចាំ', 'Waiting'), removed: t('បានលុប', 'Removed'), kept: t('បានរក្សាទុក', 'Kept') })[row.state]
const decide = (decision: 'hide' | 'keep') => {
  busy.value = decision
  router.post(`/admin/discussions/reports/${openId.value}`, { decision, answer: answer.value }, {
    preserveScroll: true, preserveState: true, onFinish: () => { busy.value = '' },
    onSuccess: (page: any) => { openId.value = 0; said.value = page.props.flash?.success ? ownWords(page.props.flash.success, isKm()) : '' },
    onError: errors => { problem.value = ownWords(String(Object.values(errors)[0]), isKm()) },
  })
}
</script>

<template>
  <AdminLayout plain :title="t('មាតិកាត្រូវបានរាយការណ៍', 'Reported Content')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-reports>
      <header class="flex items-center gap-4 pb-5"><img :src="glyph('flag')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('មាតិកាត្រូវបានរាយការណ៍', 'Reported content') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សារដែលនិស្សិត ឬគ្រូស្នើឲ្យពិនិត្យ', 'Messages students and teachers asked you to look at') }}</p></div></header>
      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-8 border-b border-(--d-line)"><button v-for="key in (['waiting', 'decided'] as const)" :key="key" type="button" :aria-pressed="tab === key" :data-tab="key" class="-mb-px h-12 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = key">{{ key === 'waiting' ? t('រង់ចាំ', 'Waiting') : t('បានសម្រេច', 'Decided') }} <span class="ml-0.5 tabular-nums" :class="tab === key && 'text-(color:--d-accent)'">{{ lists[key].length }}</span></button></div>
      <p v-if="said" role="status" class="mt-4 text-sm leading-relaxed text-(color:--d-done)" data-said>{{ said }}</p>
      <section class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4">
        <ul v-if="lists[tab].length" class="divide-y divide-(--d-line)"><li v-for="row in lists[tab]" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-report="row.id" @click="openId = row.id"><span class="grid min-w-0 flex-1 gap-x-6 gap-y-1 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_7rem] lg:items-center"><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ row.text }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('សរសេរដោយ', 'Written by') }} {{ row.author }}</span></span><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ reasonName(row.reason) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.by }} · {{ when(row.at) }}</span></span><span class="text-sm" :class="row.state === 'waiting' ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ stateName(row) }}</span></span><ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
        <p v-else class="px-3 py-12 text-center text-[15px] leading-relaxed text-(color:--d-muted)" data-none>{{ tab === 'waiting' ? t('គ្មានអ្វីរង់ចាំពិនិត្យទេ។', 'Nothing is waiting.') : t('មិនទាន់មានការសម្រេចទេ។', 'Nothing has been decided yet.') }}</p>
      </section>

      <PanelDialog :open="!!opened" :title="opened ? reasonName(opened.reason) : ''" :note="opened ? `${opened.code} · ${when(opened.at)}` : ''" :image="glyph('flag')" @close="openId = 0">
        <template v-if="opened">
          <p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('សរសេរដោយ', 'Written by') }} {{ opened.author }}</p>
          <p class="mt-1.5 whitespace-pre-line rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ opened.text }}</p>
          <p class="mt-3 text-[15px] leading-relaxed">{{ t('រាយការណ៍ដោយ', 'Reported by') }} {{ opened.by }}</p>
          <template v-if="opened.state === 'waiting'"><label for="report-answer" class="mb-1.5 mt-5 block text-[14px] text-(color:--d-muted)">{{ t('ចម្លើយទៅអ្នករាយការណ៍ (មិនចាំបាច់)', 'Answer to the person who reported it (optional)') }}</label><textarea id="report-answer" v-model="answer" rows="2" maxlength="500" :class="field"></textarea></template>
          <p v-else class="mt-3 text-[15px] leading-relaxed"><span class="font-medium">{{ stateName(opened) }}</span><span v-if="opened.answer" class="block">{{ opened.answer }}</span></p>
          <p v-if="problem" role="alert" class="mt-2.5 text-sm" :class="bad">{{ problem }}</p>
        </template>
        <template v-if="opened?.state === 'waiting'" #actions><button v-if="opened.message" type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="!!busy" data-hide @click="decide('hide')"><LoaderCircle v-if="busy === 'hide'" class="size-4 animate-spin" aria-hidden="true" /><Trash2 v-else class="size-4" aria-hidden="true" />{{ t('លុបសារនេះ', 'Remove the message') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="!!busy" data-keep @click="decide('keep')">{{ t('រក្សាទុក', 'Keep it') }}</button></template>
      </PanelDialog>
    </div>
  </AdminLayout>
</template>
