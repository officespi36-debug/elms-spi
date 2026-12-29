<script setup lang="ts">
// The left side of E-LMS AI: a new chat, search, the workspaces, the chats kept, saved answers and settings.
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import { ChevronDown, Ellipsis, LoaderCircle, Pin, Search, X } from 'lucide-vue-next'
import { glyph, t } from '@/Components/Student/Lab/work'
import type { Conversation, Mode } from './chat'
import type { Workspace } from './modes'

const props = defineProps<{ spaces: Workspace[]; mode: Mode; list: Conversation[]; openId: number | null; loading: number | null; finding: boolean; saved: number; view: 'chat' | 'saved' }>()
const find = defineModel<string>('find', { required: true })
const emit = defineEmits<{ fresh: []; pick: [mode: Mode]; show: [row: Conversation]; remove: [row: Conversation]; change: [row: Conversation, what: { title?: string; pinned?: boolean }]; share: [row: Conversation]; saved: []; settings: [] }>()

const searching = ref(false)
const input = useTemplateRef<HTMLInputElement>('input')
const openSearch = async () => { searching.value = true; await nextTick(); input.value?.focus() }
const closeSearch = () => { searching.value = false; find.value = '' }

// The chats by age, the pinned ones first. Each part folds, and stays so on this computer.
const FOLDED = 'elms_ai_folded'
const folded = ref<string[]>([])
try { const kept = JSON.parse(localStorage.getItem(FOLDED) ?? '[]'); if (Array.isArray(kept)) folded.value = kept } catch { /* nothing kept */ }
const fold = (key: string) => {
  folded.value = folded.value.includes(key) ? folded.value.filter(row => row !== key) : [...folded.value, key]
  try { localStorage.setItem(FOLDED, JSON.stringify(folded.value)) } catch { /* private window */ }
}
const parts = computed(() => {
  if (find.value) return [{ key: 'found', name: t('លទ្ធផលស្វែងរក', 'Search results'), rows: props.list }]
  const today = new Date().setHours(0, 0, 0, 0)
  const age = (row: Conversation) => { const at = row.last_message_at ? new Date(row.last_message_at).getTime() : 0; return at >= today ? 'today' : at >= today - 864e5 ? 'yesterday' : at >= today - 6 * 864e5 ? 'week' : 'older' }
  return [
    { key: 'pinned', name: t('បានខ្ទាស់', 'Pinned'), rows: props.list.filter(row => row.pinned) },
    ...[['today', t('ថ្ងៃនេះ', 'Today')], ['yesterday', t('ម្សិលមិញ', 'Yesterday')], ['week', t('៧ ថ្ងៃចុងក្រោយ', 'Last 7 days')], ['older', t('មុននេះ', 'Older')]].map(([key, name]) => ({ key, name, rows: props.list.filter(row => !row.pinned && age(row) === key) })),
  ].filter(part => part.rows.length)
})

// The menu of one chat drops down from its three dots.
const menu = ref<{ row: Conversation; style: Record<string, string>; sure: boolean } | null>(null)
const menuBox = useTemplateRef<HTMLElement>('menuBox')
let from: HTMLElement | null = null
const openMenu = async (row: Conversation, event: MouseEvent) => {
  if (menu.value?.row.id === row.id) { menu.value = null; return }
  from = event.currentTarget as HTMLElement
  const at = from.getBoundingClientRect()
  const up = window.innerHeight - at.bottom < 220
  menu.value = { row, sure: false, style: { left: `${Math.max(8, Math.min(at.right - 208, window.innerWidth - 216))}px`, ...(up ? { bottom: `${window.innerHeight - at.top + 6}px` } : { top: `${at.bottom + 6}px` }) } }
  await nextTick()
  menuBox.value?.querySelector('button')?.focus({ preventScroll: true })
}
const closeMenu = (back = false) => { if (!menu.value) return; menu.value = null; if (back) from?.focus() }
const step = (by: number) => { const all = Array.from(menuBox.value?.querySelectorAll('button') ?? []); all[(all.indexOf(document.activeElement as HTMLButtonElement) + by + all.length) % all.length]?.focus() }
const outside = (event: PointerEvent) => { const at = event.target as Node; if (!menuBox.value?.contains(at) && !from?.contains(at)) closeMenu() }
const act = (what: 'pin' | 'rename' | 'share' | 'remove') => {
  const open = menu.value
  if (!open) return
  if (what === 'remove' && !open.sure) { open.sure = true; return }
  closeMenu()
  if (what === 'pin') emit('change', open.row, { pinned: !open.row.pinned })
  else if (what === 'share') emit('share', open.row)
  else if (what === 'remove') emit('remove', open.row)
  else void rename(open.row)
}
const naming = ref<number | null>(null)
const name = ref('')
const rename = async (row: Conversation) => { naming.value = row.id; name.value = row.title; await nextTick(); const el = document.querySelector<HTMLInputElement>(`[data-name="${row.id}"]`); el?.focus(); el?.select() }
const keepName = (row: Conversation) => { if (naming.value !== row.id) return; naming.value = null; const title = name.value.trim(); if (title && title !== row.title) emit('change', row, { title }) }
const shut = () => closeMenu()
onMounted(() => { document.addEventListener('pointerdown', outside); window.addEventListener('resize', shut); for (const name of ['pin', 'correction', 'link', 'bin']) new Image().src = glyph(name) }) // the menu's icons are there when it opens
onBeforeUnmount(() => { document.removeEventListener('pointerdown', outside); window.removeEventListener('resize', shut) })
</script>

<template>
  <nav class="flex h-full min-h-0 flex-col" :aria-label="t('E-LMS AI', 'E-LMS AI')">
    <div class="space-y-0.5 p-2.5">
      <button type="button" class="item w-full font-medium" data-new @click="emit('fresh')"><img :src="glyph('correction')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('សន្ទនាថ្មី', 'New Chat') }}</button>
      <button v-if="!searching" type="button" class="item w-full" data-search @click="openSearch"><img :src="glyph('inspect')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('ស្វែងរកការសន្ទនា', 'Search Chats') }}</button>
      <label v-else class="relative block"><span class="sr-only">{{ t('ស្វែងរកការសន្ទនា', 'Search chats') }}</span><Search class="pointer-events-none absolute left-3 top-3 size-[18px] text-(color:--d-muted)" aria-hidden="true" /><input ref="input" v-model="find" type="search" :placeholder="t('ស្វែងរកការសន្ទនា', 'Search chats')" class="h-11 w-full rounded-full border border-(--d-line) bg-transparent pl-10 pr-10 text-[14.5px] outline-none placeholder:text-(color:--d-muted) focus:border-(--ai)" data-find @keydown.esc="closeSearch" /><button type="button" class="absolute right-1.5 top-1.5 grid size-8 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('បិទការស្វែងរក', 'Close search')" @click="closeSearch"><X class="size-4" aria-hidden="true" /></button></label>
    </div>

    <div class="fading custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-2.5 pb-5" @scroll.passive="shut">
      <template v-if="!find">
        <hr class="rule" />
        <h2><button type="button" class="label" :aria-expanded="!folded.includes('spaces')" data-fold="spaces" @click="fold('spaces')">{{ t('កន្លែងធ្វើការ AI', 'AI Workspace') }}<ChevronDown class="arrow nav-motion" :class="folded.includes('spaces') && 'is-shut'" aria-hidden="true" /></button></h2>
        <ul v-show="!folded.includes('spaces')" data-spaces>
          <li v-for="row in spaces" :key="row.key"><button type="button" class="item w-full" :class="view === 'chat' && mode === row.key && 'is-on'" :aria-current="view === 'chat' && mode === row.key ? 'true' : undefined" :data-space="row.key" @click="emit('pick', row.key)"><img :src="glyph(row.image)" alt="" width="22" height="22" class="size-[22px] shrink-0" /><span class="truncate">{{ row.name }}</span></button></li>
        </ul>
        <hr class="rule" />
      </template>
      <div data-talks>
        <section v-for="part in parts" :key="part.key" :data-part="part.key">
          <h2><button type="button" class="label" :aria-expanded="!!find || !folded.includes(part.key)" :disabled="!!find" :data-fold="part.key" @click="fold(part.key)">{{ part.name }}<ChevronDown v-if="!find" class="arrow nav-motion" :class="folded.includes(part.key) && 'is-shut'" aria-hidden="true" /></button></h2>
          <ul v-show="find || !folded.includes(part.key)">
            <li v-for="row in part.rows" :key="row.id" class="talk group" :class="[openId === row.id && view === 'chat' && 'is-on', menu?.row.id === row.id && 'is-open']">
              <input v-if="naming === row.id" v-model="name" type="text" maxlength="80" class="my-1 ml-1 mr-1 h-9 min-w-0 flex-1 rounded-full border border-(--ai) bg-transparent px-3 text-[14px] outline-none!" :aria-label="t('ឈ្មោះការសន្ទនា', 'Chat name')" :data-name="row.id" @keydown.enter.prevent="!$event.isComposing && keepName(row)" @keydown.esc.stop.prevent="naming = null" @blur="keepName(row)" />
              <template v-else>
                <button type="button" class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 rounded-full py-2 pl-3 text-left text-[14px] leading-relaxed" :title="row.title" :aria-current="openId === row.id ? 'true' : undefined" :data-talk="row.id" @click="emit('show', row)"><Pin v-if="row.pinned" class="size-3.5 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span class="truncate">{{ row.title }}</span></button>
                <LoaderCircle v-if="loading === row.id" class="mr-2.5 size-4 shrink-0 animate-spin text-(color:--d-muted)" aria-hidden="true" />
                <button v-else type="button" class="dots" :aria-label="t('ជម្រើសសម្រាប់ការសន្ទនានេះ', 'Options for this chat')" aria-haspopup="menu" :aria-expanded="menu?.row.id === row.id" data-more @click="openMenu(row, $event)"><Ellipsis class="size-[18px]" aria-hidden="true" /></button>
              </template>
            </li>
          </ul>
        </section>
        <p v-if="finding" class="flex items-center gap-2 px-3 py-3 text-[13.5px] text-(color:--d-muted)"><LoaderCircle class="size-4 animate-spin" aria-hidden="true" />{{ t('កំពុងស្វែងរក…', 'Searching…') }}</p>
        <p v-else-if="!list.length" class="px-3 py-3 text-[13.5px] leading-relaxed text-(color:--d-muted)">{{ find ? t('រកមិនឃើញ', 'Nothing found') : t('ការសន្ទនារបស់អ្នកនឹងរក្សាទុកនៅទីនេះ', 'Your chats are kept here') }}</p>
      </div>
    </div>

    <div class="space-y-0.5 border-t border-(--d-line) p-2.5">
      <button type="button" class="item w-full" :class="view === 'saved' && 'is-on'" data-saved @click="emit('saved')"><img :src="glyph('saved')" alt="" width="22" height="22" class="size-[22px] shrink-0" /><span class="flex-1 truncate text-left">{{ t('ចម្លើយដែលបានរក្សាទុក', 'Saved Answers') }}</span><span class="tabular-nums text-[13px] text-(color:--d-muted)">{{ saved }}</span></button>
      <button type="button" class="item w-full" data-settings @click="emit('settings')"><img :src="glyph('gear')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('ការកំណត់', 'Settings') }}</button>
    </div>

    <div v-if="menu" ref="menuBox" class="menu" :style="menu.style" role="menu" data-menu @keydown.esc.stop.prevent="closeMenu(true)" @keydown.down.prevent="step(1)" @keydown.up.prevent="step(-1)">
      <button type="button" role="menuitem" data-act="pin" @click="act('pin')"><img :src="glyph('pin')" alt="" width="20" height="20" />{{ menu.row.pinned ? t('ដោះខ្ទាស់', 'Unpin') : t('ខ្ទាស់នៅខាងលើ', 'Pin to top') }}</button>
      <button type="button" role="menuitem" data-act="rename" @click="act('rename')"><img :src="glyph('correction')" alt="" width="20" height="20" />{{ t('ប្តូរឈ្មោះ', 'Rename') }}</button>
      <button type="button" role="menuitem" data-act="share" @click="act('share')"><img :src="glyph('link')" alt="" width="20" height="20" />{{ t('ចែករំលែក', 'Share') }}</button>
      <button type="button" role="menuitem" class="is-remove" data-act="remove" @click="act('remove')"><img :src="glyph('bin')" alt="" width="20" height="20" />{{ menu.sure ? t('ចុចម្តងទៀតដើម្បីលុប', 'Press again to delete') : t('លុប', 'Delete') }}</button>
    </div>
  </nav>
</template>

<style scoped>
/* The list fades out at its edges instead of cutting a line of text in two. */
.fading { mask-image: linear-gradient(transparent, #000 14px, #000 calc(100% - 26px), transparent); }
.item { display: flex; min-height: 39px; cursor: pointer; align-items: center; gap: 12px; border-radius: 999px; padding: 0 12px; font-size: 15px; line-height: 1.6; color: var(--d-ink); text-align: left; transition: background-color .12s; }
.item:hover, .talk:hover { background: color-mix(in srgb, var(--d-raised) 60%, transparent); }
.item.is-on, .talk.is-on { background: var(--d-raised); }
.talk { display: flex; align-items: center; border-radius: 999px; color: color-mix(in srgb, var(--d-ink) 88%, transparent); }
.rule { margin: 10px 4px; border-color: var(--d-line); }
.talk.is-open { background: color-mix(in srgb, var(--d-raised) 60%, transparent); }
.dots { display: grid; width: 32px; height: 32px; flex: none; margin-right: 4px; cursor: pointer; place-items: center; border-radius: 999px; color: var(--d-muted); opacity: 0; }
.dots:hover { background: var(--d-raised); color: var(--d-ink); }
.talk:hover .dots, .dots:focus-visible, .is-open .dots { opacity: 1; }
@media (pointer: coarse) { .dots { opacity: 1; } }
.menu { position: fixed; z-index: 60; width: 208px; border: 1px solid var(--d-line-strong); border-radius: 22px; background: var(--d-panel); padding: 5px; box-shadow: 0 10px 28px rgb(0 0 0 / .22); }
.menu button { display: flex; width: 100%; min-height: 40px; cursor: pointer; align-items: center; gap: 11px; border-radius: 999px; padding: 0 11px; font-size: 14.5px; line-height: 1.6; text-align: left; color: var(--d-ink); }
.menu button:hover, .menu button:focus-visible { background: var(--d-raised); outline: none !important; }
.menu .is-remove { color: #dc2626; }
.dark .menu .is-remove { color: #ff8a80; }
.arrow { width: 15px; height: 15px; transition: transform .2s; }
.arrow.is-shut { transform: rotate(-90deg); }
.label:disabled { cursor: default; }
.label:not(:disabled):hover { color: var(--d-ink); }
[data-part] + [data-part] { margin-top: 8px; }
.label { display: flex; width: 100%; cursor: pointer; align-items: center; justify-content: space-between; border-radius: 999px; text-align: left;
  padding: 6px 12px 4px; font-size: 12.5px; letter-spacing: .05em; text-transform: uppercase; color: var(--d-muted); }
</style>
