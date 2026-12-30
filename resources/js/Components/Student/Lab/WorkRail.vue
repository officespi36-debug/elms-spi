<script setup lang="ts">
// Beside every lab: the work handed in with the teacher's answer, the saved work and the runs.
import { computed, ref } from 'vue'
import { FilePlus2, LoaderCircle, Undo2 } from 'lucide-vue-next'
import RunList from './RunList.vue'
import StatusMark from './StatusMark.vue'
import { points, say, t, when, type Run, type Sent } from './work'

const props = defineProps<{ runs: Run[]; sent?: Sent; saved: { id: number; title: string }[]; open: number | null; busy: boolean; busyRun: number | null }>()
const emit = defineEmits<{ run: [run: Run]; work: [id: number]; fresh: []; withdraw: [sent: Sent] }>()
const all = ref(false)
const shown = computed(() => (all.value ? props.runs : props.runs.slice(0, 6)))
const card = 'overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)'
</script>

<template>
  <aside class="min-w-0 space-y-4" :aria-label="t('ការងាររបស់ខ្ញុំ', 'My work')">
    <section v-if="sent" :class="[card, 'p-5']" data-sent>
      <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-[17px] font-medium leading-relaxed">{{ t('ការដាក់ស្នើ', 'Submission') }}</h2><StatusMark :status="sent.status" :score="null" class="[&_b]:hidden" /></div>
      <p v-if="sent.status === 'graded'" class="mt-2 text-[40px] font-light leading-tight tabular-nums" data-score>{{ points(sent.score) }}<span class="text-lg text-(color:--d-muted)">/100</span></p>
      <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ say(sent.course) }} · {{ when(sent.at) }}</p>
      <p v-if="sent.feedback" class="mt-3 whitespace-pre-line border-l-2 border-(--d-accent) pl-3.5 text-[15px] leading-relaxed [overflow-wrap:anywhere]" data-feedback>{{ sent.feedback }}</p>
      <p v-if="sent.status === 'returned'" class="mt-3 text-sm leading-relaxed text-(color:--d-muted)">{{ t('កែការងារ រក្សាទុក ហើយប្រគល់ម្តងទៀត។', 'Correct your work, save it and hand it in again.') }}</p>
      <button v-if="sent.status === 'submitted'" type="button" class="mt-3 inline-flex min-h-9 cursor-pointer items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" :disabled="busy" data-withdraw @click="emit('withdraw', sent)"><Undo2 class="size-4" aria-hidden="true" />{{ t('ដកការដាក់ស្នើ', 'Take it back') }}</button>
    </section>

    <section :class="card" data-saved>
      <div class="flex items-center justify-between gap-2 px-5 pb-1 pt-4"><h2 class="text-[17px] font-medium leading-relaxed">{{ t('ការងារបានរក្សាទុក', 'Saved work') }}</h2><button v-if="open" type="button" class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" data-new @click="emit('fresh')"><FilePlus2 class="size-4" aria-hidden="true" />{{ t('ថ្មី', 'New') }}</button></div>
      <ul v-if="saved.length" class="max-h-64 overflow-y-auto pb-2">
        <li v-for="item in saved" :key="item.id"><button type="button" class="flex w-full min-w-0 cursor-pointer items-center gap-3 px-5 py-2.5 text-left text-[15px] leading-relaxed hover:bg-(--d-raised)/50" :aria-current="item.id === open || undefined" :disabled="busy" :data-work="item.id" @click="emit('work', item.id)"><span class="size-2 shrink-0 rounded-full" :class="item.id === open ? 'bg-(--d-accent)' : 'bg-(--d-line-strong)'" aria-hidden="true" /><span class="truncate">{{ item.title }}</span></button></li>
      </ul>
      <p v-else class="px-5 pb-5 text-sm leading-relaxed text-(color:--d-muted)">{{ t('មិនទាន់មានទេ', 'Nothing saved yet') }}</p>
    </section>

    <section :class="card" data-history>
      <h2 class="flex items-center gap-2 px-5 pb-1 pt-4 text-[17px] font-medium leading-relaxed">{{ t('ប្រវត្តិដំណើរការ', 'Run history') }}<LoaderCircle v-if="busyRun" class="size-4 animate-spin text-(color:--d-muted)" aria-hidden="true" /></h2>
      <RunList v-if="runs.length" :runs="shown" :busy="busyRun" @open="emit('run', $event)" />
      <p v-else class="px-5 pb-5 text-sm leading-relaxed text-(color:--d-muted)">{{ t('មិនទាន់ដំណើរការទេ', 'No runs yet') }}</p>
      <button v-if="runs.length > 6" type="button" class="h-11 w-full cursor-pointer border-t border-(--d-line) text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" @click="all = !all">{{ all ? t('បង្ហាញតិច', 'Show fewer') : t(`បង្ហាញទាំង ${runs.length}`, `Show all ${runs.length}`) }}</button>
    </section>
  </aside>
</template>
