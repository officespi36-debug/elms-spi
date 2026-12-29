<script setup lang="ts">
// The AI's settings: the parts on the left, one setting to a row on the right. Kept in this browser by the page.
import { computed, ref, useTemplateRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight, Check, Cpu, Database, Gauge, Languages, PenLine, Search, X } from 'lucide-vue-next'
import { models, type ModelKey } from './modes'
import type { Quota } from './chat'
import { glyph, isKm, t } from '@/Components/Student/Lab/work'

export interface AiSettings { model: ModelKey; lang: 'km' | 'en'; voice: 'km-KH' | 'en-US'; enter: boolean; suggest: boolean }
const settings = defineModel<AiSettings>({ required: true })
const props = defineProps<{ quota: Quota; saved: number; google: boolean; spent: boolean }>()
const emit = defineEmits<{ saved: [] }>()

type Part = 'model' | 'language' | 'writing' | 'usage' | 'data'
const box = useTemplateRef<HTMLDialogElement>('box')
const body = useTemplateRef<HTMLElement>('body')
const part = ref<Part>('model')
const find = ref('')
const parts = computed(() => [
  { key: 'model' as Part, icon: Cpu, name: t('ម៉ូដែល AI', 'AI model'), words: modelList.value.map(row => `${row.name} ${row.engine}`).join(' ') },
  { key: 'language' as Part, icon: Languages, name: t('ភាសា', 'Language'), words: t('ភាសានៃចម្លើយ ភាសាពេលនិយាយ មីក្រូហ្វូន ខ្មែរ', 'Answer language voice speaking microphone Khmer English') },
  { key: 'writing' as Part, icon: PenLine, name: t('ការសរសេរ', 'Writing'), words: t('ចុច Enter ដើម្បីផ្ញើ ណែនាំពាក្យពេលសរសេរ Tab', 'Enter sends suggest words while typing Tab') },
  { key: 'usage' as Part, icon: Gauge, name: t('ការប្រើប្រាស់', 'Usage'), words: t('សំណួរថ្ងៃនេះ នៅសល់ ចំនួន', 'questions left today limit') },
  { key: 'data' as Part, icon: Database, name: t('ទិន្នន័យ', 'Your data'), words: t('ការសន្ទនា ឯកសារ ចម្លើយដែលរក្សាទុក Database', 'chats files saved answers database browser') },
])
const modelList = computed(() => models(props.google, props.spent))
// A search shows every part that has the word; otherwise one part at a time.
const wanted = computed(() => find.value.trim().toLowerCase())
const shown = computed(() => parts.value.filter(row => (wanted.value ? `${row.name} ${row.words}`.toLowerCase().includes(wanted.value) : row.key === part.value)))
const has = (key: Part) => shown.value.some(row => row.key === key)
const go = (key: Part) => { find.value = ''; part.value = key; body.value?.scrollTo({ top: 0 }) }
const share = computed(() => Math.min(100, Math.round((props.quota.used / Math.max(1, props.quota.limit)) * 100)))
const again = computed(() => new Date(props.quota.resets_at).toLocaleTimeString(isKm() ? 'km-KH' : 'en-GB', { hour: '2-digit', minute: '2-digit' }))
const close = () => box.value?.close()
defineExpose({ show: () => { find.value = ''; box.value?.showModal() } })
</script>

<template>
  <dialog ref="box" class="ai-root settings m-auto rounded-[24px] border border-(--d-line-strong) bg-(--d-panel) p-0 text-(color:--d-ink) backdrop:bg-black/60" :aria-label="t('ការកំណត់ AI', 'AI settings')" data-settings-box @click="$event.target === box && close()">
    <div class="flex h-full flex-col">
      <header class="flex h-14 shrink-0 items-center justify-between border-b border-(--d-line) pl-5 pr-2.5">
        <h2 class="text-[16.5px] leading-relaxed">{{ t('ការកំណត់ AI', 'AI settings') }}</h2>
        <button type="button" class="grid size-10 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" data-settings-close @click="close"><X class="size-5" aria-hidden="true" /></button>
      </header>

      <div class="flex min-h-0 flex-1 max-sm:flex-col">
        <aside class="flex shrink-0 flex-col border-(--d-line) p-3 max-sm:border-b max-sm:pb-2 sm:w-[232px] sm:border-r">
          <label class="search"><Search class="size-4 shrink-0" aria-hidden="true" /><input v-model="find" type="search" class="w-full min-w-0 bg-transparent text-[14.5px] text-(color:--d-ink) outline-none! placeholder:text-(color:--d-muted)" :placeholder="t('ស្វែងរក', 'Search')" :aria-label="t('ស្វែងរកការកំណត់', 'Search the settings')" data-settings-find /></label>
          <nav class="mt-2.5 flex gap-1 max-sm:-mx-3 max-sm:overflow-x-auto max-sm:px-3 max-sm:pb-1 sm:flex-col" :aria-label="t('ផ្នែកនៃការកំណត់', 'Settings parts')">
            <button v-for="row in parts" :key="row.key" type="button" class="part" :class="!wanted && part === row.key && 'is-on'" :aria-current="!wanted && part === row.key ? 'true' : undefined" :autofocus="row.key === 'model'" :data-part="row.key" @click="go(row.key)"><component :is="row.icon" class="size-[18px] shrink-0 max-sm:hidden" :stroke-width="1.7" aria-hidden="true" />{{ row.name }}</button>
          </nav>
          <Link href="/student/settings" class="mt-auto flex min-h-10 items-center justify-between rounded-full px-2.5 text-[14px] text-(color:--d-muted) hover:text-(color:--d-ink) max-sm:hidden" data-account>{{ t('ការកំណត់គណនី', 'Account settings') }}<ArrowUpRight class="size-4" aria-hidden="true" /></Link>
        </aside>

        <div ref="body" class="min-h-0 flex-1 overflow-y-auto px-5 pb-6 pt-1 sm:px-6" data-settings-body>
          <p v-if="!shown.length" class="py-10 text-center text-[14.5px] leading-relaxed text-(color:--d-muted)" role="status">{{ t('រកមិនឃើញការកំណត់នេះទេ', 'No setting has that word') }}</p>

          <section v-if="has('model')" data-section="model">
            <h3>{{ t('ម៉ូដែល AI', 'AI model') }}</h3>
            <button v-for="row in modelList" :key="row.key" type="button" class="row w-full cursor-pointer text-left" :aria-pressed="settings.model === row.key" :data-set-model="row.key" @click="settings.model = row.key">
              <img :src="glyph(row.image)" alt="" width="24" height="24" class="size-6 shrink-0" />
              <span class="min-w-0 flex-1">{{ row.name }}<small>{{ row.engine.split(' · ')[0] }}</small></span>
              <span class="mark" :class="settings.model === row.key && 'is-on'"><Check v-if="settings.model === row.key" class="size-3.5" :stroke-width="3" aria-hidden="true" /></span>
            </button>
          </section>

          <section v-if="has('language')" data-section="language">
            <h3>{{ t('ភាសា', 'Language') }}</h3>
            <div class="row"><span class="min-w-0 flex-1">{{ t('ភាសានៃចម្លើយ', 'Answer language') }}<small>{{ t('AI ឆ្លើយជាភាសានេះ', 'The AI answers in this language') }}</small></span>
              <span class="pick" role="group" :aria-label="t('ភាសានៃចម្លើយ', 'Answer language')"><button v-for="row in ([['km', 'ខ្មែរ'], ['en', 'English']] as const)" :key="row[0]" type="button" :class="settings.lang === row[0] && 'is-on'" :aria-pressed="settings.lang === row[0]" :data-set-lang="row[0]" @click="settings.lang = row[0]">{{ row[1] }}</button></span></div>
            <div class="row"><span class="min-w-0 flex-1">{{ t('ភាសាពេលនិយាយ', 'Voice input language') }}<small>{{ t('សម្រាប់ប៊ូតុងមីក្រូហ្វូន', 'For the microphone button') }}</small></span>
              <span class="pick" role="group" :aria-label="t('ភាសាពេលនិយាយ', 'Voice input language')"><button v-for="row in ([['km-KH', 'ខ្មែរ'], ['en-US', 'English']] as const)" :key="row[0]" type="button" :class="settings.voice === row[0] && 'is-on'" :aria-pressed="settings.voice === row[0]" :data-set-voice="row[0]" @click="settings.voice = row[0]">{{ row[1] }}</button></span></div>
          </section>

          <section v-if="has('writing')" data-section="writing">
            <h3>{{ t('ការសរសេរ', 'Writing') }}</h3>
            <label class="row cursor-pointer"><span class="min-w-0 flex-1">{{ t('ចុច Enter ដើម្បីផ្ញើ', 'Enter sends the question') }}<small>{{ settings.enter ? t('Shift+Enter ចុះបន្ទាត់', 'Shift+Enter starts a new line') : t('Ctrl+Enter ផ្ញើ ហើយ Enter ចុះបន្ទាត់', 'Ctrl+Enter sends, Enter starts a new line') }}</small></span><input v-model="settings.enter" type="checkbox" role="switch" class="switch" data-set-enter /></label>
            <label class="row cursor-pointer"><span class="min-w-0 flex-1">{{ t('ណែនាំពាក្យពេលសរសេរ', 'Suggest words while typing') }}<small>{{ t('ចុច Tab ដើម្បីយក។ អ្វីដែលកំពុងសរសេរ ត្រូវផ្ញើទៅ AI', 'Tab takes them. What you are typing is sent to the AI') }}</small></span><input v-model="settings.suggest" type="checkbox" role="switch" class="switch" data-set-suggest /></label>
          </section>

          <section v-if="has('usage')" data-section="usage">
            <h3>{{ t('ការប្រើប្រាស់', 'Usage') }}</h3>
            <div class="row flex-wrap"><span class="min-w-0 flex-1">{{ t('សំណួររបស់អ្នកថ្ងៃនេះ', 'Your questions today') }}<small>{{ t(`ចាប់ផ្តើមថ្មីនៅម៉ោង ${again}`, `Starts again at ${again}`) }}</small></span><span class="shrink-0 tabular-nums" data-left>{{ t(`នៅសល់ ${quota.remaining}/${quota.limit}`, `${quota.remaining} of ${quota.limit} left`) }}</span>
              <span class="h-1.5 w-full overflow-hidden rounded-full bg-(--d-raised)" role="progressbar" :aria-valuenow="share" aria-valuemin="0" aria-valuemax="100" :aria-label="t('សំណួរដែលបានប្រើ', 'Questions used')"><span class="block h-full rounded-full bg-(--ai)" :style="{ width: `${share}%` }"></span></span></div>
            <div class="row"><span class="min-w-0 flex-1">{{ t('ចំនួន AI រួមរបស់សាលា', "The school's shared AI allowance") }}<small>{{ t('សិស្សទាំងអស់ប្រើរួមគ្នា ហើយអាចអស់មុនចំនួនរបស់អ្នក។ ចាប់ផ្តើមថ្មីរៀងរាល់ថ្ងៃ ម៉ោង ៧ ព្រឹក', 'All students share it, so it can run out before your own number does. It starts again every day at 7 in the morning') }}</small></span></div>
          </section>

          <section v-if="has('data')" data-section="data">
            <h3>{{ t('ទិន្នន័យ', 'Your data') }}</h3>
            <div class="row"><span class="min-w-0 flex-1">{{ t('ចម្លើយដែលបានរក្សាទុក', 'Saved answers') }}<small>{{ t(`${saved} ចម្លើយ`, `${saved} ${saved === 1 ? 'answer' : 'answers'}`) }}</small></span><button type="button" class="button" data-open-saved @click="close(); emit('saved')">{{ t('មើល', 'View') }}</button></div>
            <div class="row"><span class="min-w-0 flex-1">{{ t('ការសន្ទនា និងឯកសារ', 'Chats and files') }}<small>{{ t('រក្សាទុកក្នុង Database របស់ E-LMS', 'Kept in the E-LMS database') }}</small></span></div>
            <div class="row"><span class="min-w-0 flex-1">{{ t('ការកំណត់ទាំងនេះ', 'These settings') }}<small>{{ t('រក្សាទុកក្នុងកម្មវិធីរុករកនេះ', 'Kept in this browser') }}</small></span></div>
          </section>
        </div>
      </div>
    </div>
  </dialog>
</template>

<style scoped>
.settings { width: min(880px, 94vw); height: min(620px, 88dvh); max-width: none; max-height: none; overflow: hidden; }
@media (max-width: 639px) { .settings { height: min(640px, 90dvh); } }

.search { display: flex; height: 40px; flex-shrink: 0; align-items: center; gap: 9px; border: 1px solid transparent; border-radius: 999px; background: var(--d-raised); padding: 0 11px; color: var(--d-muted); }
.search:focus-within { border-color: var(--ai); }
.part { display: flex; min-height: 40px; flex-shrink: 0; cursor: pointer; align-items: center; gap: 11px; border-radius: 999px; padding: 0 11px; font-size: 14.5px; line-height: 1.7; white-space: nowrap; text-align: left; }
.part:hover { background: color-mix(in srgb, var(--d-raised) 60%, transparent); }
.part.is-on { background: var(--d-raised); }
@media (max-width: 639px) { .part { padding: 0 9px; font-size: 14px; } }
section + section { margin-top: 14px; }
h2, h3 { font-family: inherit; }
h3 { padding: 16px 0 8px; font-size: 16px; line-height: 1.7; }
.row { display: flex; min-height: 64px; align-items: center; gap: 14px; border-bottom: 1px solid var(--d-line); padding: 11px 0; font-size: 14.5px; line-height: 1.7; }
section .row:last-child { border-bottom: 0; }
small { display: block; font-size: 13px; line-height: 1.7; color: var(--d-muted); }
.mark { display: grid; width: 22px; height: 22px; flex-shrink: 0; place-items: center; border: 1.5px solid var(--d-line-strong); border-radius: 50%; color: #fff; }
.mark.is-on { border-color: var(--ai); background: var(--ai); }
button.row:hover .mark:not(.is-on) { border-color: var(--ai); }
.pick { display: inline-flex; flex-shrink: 0; gap: 2px; border-radius: 999px; background: var(--d-raised); padding: 3px; }
.pick button { min-height: 34px; min-width: 68px; cursor: pointer; border-radius: 999px; padding: 0 12px; font-size: 14px; color: var(--d-muted); }
.pick button.is-on { background: var(--d-panel); color: var(--d-ink); box-shadow: 0 0 0 1px var(--d-line-strong); }
.switch { position: relative; width: 42px; height: 24px; flex-shrink: 0; cursor: pointer; appearance: none; border: 0; border-radius: 999px; background: var(--d-line-strong); transition: background-color .15s; }
.switch::before { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform .15s; }
.switch:checked { background: var(--ai); }
.switch:checked::before { transform: translateX(18px); }
.switch:focus-visible { outline: 2px solid var(--ai); outline-offset: 2px; }
.button { min-height: 36px; flex-shrink: 0; cursor: pointer; border-radius: 999px; background: var(--d-raised); padding: 0 14px; font-size: 14px; }
.button:hover { box-shadow: 0 0 0 1px var(--d-line-strong); }
</style>
