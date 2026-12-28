<script setup lang="ts">
// One answer: the text, the lessons it comes from, and the student's opinion of it.
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowUpRight, Bookmark, BrainCircuit, Check, Copy, Database, Info, ThumbsDown, ThumbsUp } from 'lucide-vue-next'
import { request } from '@/lab/api'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t } from '@/Components/Student/Lab/work'
import { engineOf, piecesOf, type Message } from './chat'

const props = defineProps<{ message: Message }>()
const emit = defineEmits<{ saved: [on: boolean, count: number] }>()
const pieces = computed(() => piecesOf(props.message, source => `${say(source)} · ${say(source.course)}`))
const maker = computed(() => {
  if (props.message.provider === 'elms') return { name: 'E-LMS AI', engine: t('ពីទិន្នន័យក្នុង E-LMS', 'from E-LMS records') }
  return engineOf(props.message)
})

const copied = ref('')
const copy = async (text: string, key: string) => {
  try { await navigator.clipboard.writeText(text) } catch { return }
  copied.value = key
  setTimeout(() => { if (copied.value === key) copied.value = '' }, 1800)
}
// Links inside the answer: a lesson opens here, anything else in a new tab.
const follow = (event: MouseEvent) => {
  const link = (event.target as HTMLElement).closest('a')
  if (!link || event.ctrlKey || event.metaKey) return
  event.preventDefault()
  if (link.classList.contains('cite') || link.origin === window.location.origin) router.visit(link.href)
  else window.open(link.href, '_blank', 'noopener')
}

const rating = ref(props.message.my_rating)
const asking = ref(false)
const note = ref('')
const problem = ref('')
const thanked = ref(false)
const REASONS = computed(() => [t('មិនត្រឹមត្រូវ', 'Not correct'), t('មិនត្រូវនឹងសំណួរ', 'Does not answer my question'), t('ពិបាកយល់', 'Hard to understand'), t('ភាសាខ្មែរមិនល្អ', 'Poor Khmer')])
const rate = async (value: 'up' | 'down', reason?: string) => {
  const before = rating.value
  rating.value = value
  problem.value = ''
  asking.value = value === 'down' && reason === undefined
  try {
    await request(`/student/ai/messages/${props.message.id}/feedback`, 'POST', { rating: value, note: reason || undefined })
    thanked.value = value === 'up' || reason !== undefined
  } catch (error) { rating.value = before; asking.value = false; problem.value = (error as Error).message }
}
// Keeping an answer for later: shown at once, put back if the server says no.
const kept = ref(!!props.message.saved)
const keep = async () => {
  const on = !kept.value
  kept.value = on
  problem.value = ''
  try {
    const done = await request<{ count: number }>(`/student/ai/messages/${props.message.id}/save`, 'POST', { saved: on })
    emit('saved', on, done.count)
  } catch (error) { kept.value = !on; problem.value = (error as Error).message }
}
const small = 'grid size-9 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)'
</script>

<template>
  <article class="flex gap-3.5" data-answer>
    <img :src="glyph('ai')" alt="" width="32" height="32" class="mt-0.5 size-8 shrink-0 max-sm:hidden" />
    <div class="min-w-0 flex-1">
      <div class="answer" @click="follow">
        <template v-for="(piece, i) in pieces" :key="i">
          <div v-if="piece.code" class="my-3 overflow-hidden rounded-xl border border-(--d-line) bg-(--d-canvas)"><div class="flex h-10 items-center justify-between border-b border-(--d-line) pl-4 pr-1.5 text-[13px] text-(color:--d-muted)"><span>{{ piece.language || 'code' }}</span><button type="button" class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg px-2.5 hover:text-(color:--d-ink)" @click.stop="copy(piece.content, `c${i}`)"><Check v-if="copied === `c${i}`" class="size-3.5" aria-hidden="true" /><Copy v-else class="size-3.5" aria-hidden="true" />{{ copied === `c${i}` ? t('បានចម្លង', 'Copied') : t('ចម្លង', 'Copy') }}</button></div><pre class="overflow-x-auto px-4 py-3 text-[13.5px] leading-relaxed"><code>{{ piece.content }}</code></pre></div>
          <div v-else v-html="piece.content"></div>
        </template>
      </div>

      <section v-if="message.sources?.length" class="mt-4" :aria-label="t('ប្រភព', 'Sources')" data-sources>
        <h3 class="mb-2 text-[13px] text-(color:--d-muted)">{{ t('ប្រភពពីមេរៀនរបស់អ្នក', 'Sources in your lessons') }}</h3>
        <ul class="grid gap-2 sm:grid-cols-2">
          <li v-for="source in message.sources" :key="source.no"><Link :href="source.href" class="group flex h-full min-w-0 gap-3 rounded-xl border border-(--d-line) px-3.5 py-3 transition-colors hover:border-(--d-line-strong)" :data-source="source.lesson_id"><span class="cite mt-0.5">{{ source.no }}</span><span class="min-w-0 flex-1"><span class="block truncate text-[14.5px] leading-relaxed">{{ say(source) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ say(source.course) }}</span><span class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ source.excerpt }}</span></span><ArrowUpRight class="size-4 shrink-0 text-(color:--d-muted) group-hover:text-(color:--d-ink)" aria-hidden="true" /></Link></li>
        </ul>
      </section>
      <p v-else-if="message.sources" class="mt-3 flex items-start gap-2.5 rounded-xl border border-(--d-line) bg-(--d-raised)/40 px-3.5 py-2.5 text-[13.5px] leading-relaxed" data-general><Info class="mt-0.5 size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span><span class="font-medium">{{ t('ចំណេះដឹងទូទៅ', 'General knowledge') }}</span><span class="text-(color:--d-muted)"> — {{ t('ចម្លើយនេះមិនបានយកពីមេរៀនរបស់អ្នកទេ។ សូមផ្ទៀងផ្ទាត់មុនប្រើ។', 'not taken from your lessons. Check it before you rely on it.') }}</span></span></p>

      <div class="mt-2 flex flex-wrap items-center gap-0.5 text-[13px] text-(color:--d-muted)">
        <button type="button" :class="small" :title="t('ចម្លងចម្លើយ', 'Copy answer')" :aria-label="t('ចម្លងចម្លើយ', 'Copy answer')" @click="copy(message.body, 'all')"><Check v-if="copied === 'all'" class="size-4" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" /></button>
        <button type="button" :class="[small, kept && 'text-(color:--d-accent)!']" :title="kept ? t('បានរក្សាទុក', 'Saved') : t('រក្សាទុកចម្លើយ', 'Save answer')" :aria-label="t('រក្សាទុកចម្លើយ', 'Save answer')" :aria-pressed="kept" data-keep @click="keep"><Bookmark class="size-4" :fill="kept ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button type="button" :class="[small, rating === 'up' && 'text-(color:--d-done)!']" :title="t('មានប្រយោជន៍', 'Helpful')" :aria-label="t('មានប្រយោជន៍', 'Helpful')" :aria-pressed="rating === 'up'" data-up @click="rate('up')"><ThumbsUp class="size-4" :fill="rating === 'up' ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <button type="button" :class="[small, rating === 'down' && 'text-(color:--d-accent)!']" :title="t('មិនល្អ', 'Not helpful')" :aria-label="t('មិនល្អ', 'Not helpful')" :aria-pressed="rating === 'down'" data-down @click="rate('down')"><ThumbsDown class="size-4" :fill="rating === 'down' ? 'currentColor' : 'none'" aria-hidden="true" /></button>
        <span class="ml-2 inline-flex h-7 max-w-full items-center gap-1.5 rounded-full border border-(--d-line) px-2.5 text-[12.5px]" data-maker><component :is="message.provider === 'elms' ? Database : BrainCircuit" class="size-3.5 shrink-0 text-(color:--ai)" aria-hidden="true" /><span class="truncate text-(color:--d-ink)">{{ maker.name }}</span><span v-if="maker.engine" class="truncate">· {{ maker.engine }}</span></span><span v-if="thanked" role="status" class="ml-2">· {{ t('បានកត់ត្រា', 'Noted') }}</span>
      </div>
      <form v-if="asking" class="mt-2 rounded-xl border border-(--d-line) p-3.5" data-why @submit.prevent="rate('down', note.trim())">
        <p class="text-sm leading-relaxed">{{ t('មានបញ្ហាអ្វី?', 'What was wrong?') }}</p>
        <div class="mt-2 flex flex-wrap gap-2"><button v-for="reason in REASONS" :key="reason" type="button" class="h-9 cursor-pointer rounded-lg border border-(--d-line-strong) px-3 text-[13px] hover:border-(--d-ink)" data-reason @click="rate('down', reason)">{{ reason }}</button></div>
        <div class="mt-2.5 flex gap-2"><input v-model="note" type="text" maxlength="300" :class="field" :aria-label="t('សរសេរមូលហេតុ', 'Write the reason')" :placeholder="t('ឬសរសេរមូលហេតុ', 'Or write the reason')" /><button type="submit" class="dash-outline h-11 shrink-0 cursor-pointer px-4 text-sm" :disabled="!note.trim()">{{ t('ផ្ញើ', 'Send') }}</button></div>
      </form>
      <p v-if="problem" role="alert" :class="['mt-2 text-sm leading-relaxed', bad]">{{ problem }}</p>
    </div>
  </article>
</template>

<style scoped>
.answer { font-size: 15.5px; line-height: 1.85; overflow-wrap: anywhere; }
.answer :deep(p) { margin: 0 0 .7em; }
.answer :deep(ul), .answer :deep(ol) { margin: .4em 0 .8em; padding-left: 1.4em; }
.answer :deep(ul) { list-style: disc; }
.answer :deep(ol) { list-style: decimal; }
.answer :deep(li) { margin: .25em 0; }
.answer :deep(:is(h1, h2, h3, h4)) { margin: 1em 0 .4em; font-size: 17px; font-weight: 500; line-height: 1.6; }
.answer > :deep(div:first-child > :first-child) { margin-top: 0; }
.answer :deep(strong) { font-weight: 600; }
.answer :deep(p code), .answer :deep(li code), .answer :deep(td code) { border-radius: 5px; background: var(--d-raised); padding: .1em .4em; font-size: .88em; }
.answer :deep(blockquote) { margin: .7em 0; border-left: 2px solid var(--d-line-strong); padding-left: 1em; color: var(--d-muted); }
.answer :deep(table) { display: block; max-width: 100%; overflow-x: auto; margin: .8em 0; border-collapse: collapse; font-size: 14.5px; }
.answer :deep(:is(th, td)) { border: 1px solid var(--d-line); padding: .5em .8em; text-align: left; vertical-align: top; }
.answer :deep(th) { font-weight: 500; background: var(--d-raised); }
.answer :deep(a) { color: var(--d-accent); text-decoration: underline; text-underline-offset: 3px; }
.cite, .answer :deep(a.cite) { display: inline-grid; min-width: 20px; height: 20px; place-items: center; border-radius: 6px; background: var(--d-raised); padding: 0 5px; font-size: 12px; line-height: 1; color: var(--d-ink); text-decoration: none; font-variant-numeric: tabular-nums; }
.answer :deep(a.cite) { margin: 0 1px; vertical-align: 2px; }
.answer :deep(a.cite:hover) { background: var(--d-accent-fill); color: var(--d-on-accent); }
</style>
