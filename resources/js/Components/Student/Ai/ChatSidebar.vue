<script setup lang="ts">
// The left side of E-LMS AI: a new chat, search, the workspaces, the chats kept, saved answers and settings.
import { nextTick, ref, useTemplateRef } from 'vue'
import { LoaderCircle, Search, Trash2, X } from 'lucide-vue-next'
import { glyph, t } from '@/Components/Student/Lab/work'
import type { Conversation, Mode } from './chat'
import type { Workspace } from './modes'

defineProps<{ spaces: Workspace[]; mode: Mode; list: Conversation[]; openId: number | null; loading: number | null; finding: boolean; saved: number; view: 'chat' | 'saved' }>()
const find = defineModel<string>('find', { required: true })
const emit = defineEmits<{ fresh: []; pick: [mode: Mode]; show: [row: Conversation]; remove: [row: Conversation]; saved: []; settings: [] }>()

const searching = ref(false)
const input = useTemplateRef<HTMLInputElement>('input')
const openSearch = async () => { searching.value = true; await nextTick(); input.value?.focus() }
const closeSearch = () => { searching.value = false; find.value = '' }
</script>

<template>
  <nav class="flex h-full min-h-0 flex-col" :aria-label="t('E-LMS AI', 'E-LMS AI')">
    <div class="space-y-0.5 p-2.5">
      <button type="button" class="item w-full font-medium" data-new @click="emit('fresh')"><img :src="glyph('correction')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('សន្ទនាថ្មី', 'New Chat') }}</button>
      <button v-if="!searching" type="button" class="item w-full" data-search @click="openSearch"><img :src="glyph('inspect')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('ស្វែងរកការសន្ទនា', 'Search Chats') }}</button>
      <label v-else class="relative block"><span class="sr-only">{{ t('ស្វែងរកការសន្ទនា', 'Search chats') }}</span><Search class="pointer-events-none absolute left-3 top-3 size-[18px] text-(color:--d-muted)" aria-hidden="true" /><input ref="input" v-model="find" type="search" :placeholder="t('ស្វែងរកការសន្ទនា', 'Search chats')" class="h-11 w-full rounded-xl border border-(--d-line) bg-transparent pl-10 pr-10 text-[14.5px] outline-none placeholder:text-(color:--d-muted) focus:border-(--ai)" data-find @keydown.esc="closeSearch" /><button type="button" class="absolute right-1.5 top-1.5 grid size-8 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('បិទការស្វែងរក', 'Close search')" @click="closeSearch"><X class="size-4" aria-hidden="true" /></button></label>
    </div>

    <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-2.5 pb-2">
      <template v-if="!find">
        <hr class="rule" />
        <h2 class="label">{{ t('កន្លែងធ្វើការ AI', 'AI Workspace') }}</h2>
        <ul data-spaces>
          <li v-for="row in spaces" :key="row.key"><button type="button" class="item w-full" :class="view === 'chat' && mode === row.key && 'is-on'" :aria-current="view === 'chat' && mode === row.key ? 'true' : undefined" :data-space="row.key" @click="emit('pick', row.key)"><img :src="glyph(row.image)" alt="" width="22" height="22" class="size-[22px] shrink-0" /><span class="truncate">{{ row.name }}</span></button></li>
        </ul>
        <hr class="rule" />
      </template>
      <h2 class="label">{{ find ? t('លទ្ធផលស្វែងរក', 'Search results') : t('ប្រវត្តិសន្ទនា', 'Chat History') }}</h2>
      <ul data-talks>
        <li v-for="row in list" :key="row.id" class="talk group" :class="openId === row.id && view === 'chat' && 'is-on'">
          <button type="button" class="min-w-0 flex-1 cursor-pointer truncate py-2 pl-3 text-left text-[14px] leading-relaxed" :title="row.title" :aria-current="openId === row.id ? 'true' : undefined" :data-talk="row.id" @click="emit('show', row)">{{ row.title }}</button>
          <LoaderCircle v-if="loading === row.id" class="mr-2.5 size-4 shrink-0 animate-spin text-(color:--d-muted)" aria-hidden="true" />
          <button v-else type="button" class="mr-1 grid size-8 shrink-0 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) opacity-0 hover:text-(color:--d-ink) focus-visible:opacity-100 group-hover:opacity-100 max-lg:opacity-100" :aria-label="t('លុបការសន្ទនា', 'Delete chat')" data-remove @click="emit('remove', row)"><Trash2 class="size-4" aria-hidden="true" /></button>
        </li>
        <li v-if="finding" class="flex items-center gap-2 px-3 py-3 text-[13.5px] text-(color:--d-muted)"><LoaderCircle class="size-4 animate-spin" aria-hidden="true" />{{ t('កំពុងស្វែងរក…', 'Searching…') }}</li>
        <li v-else-if="!list.length" class="px-3 py-3 text-[13.5px] leading-relaxed text-(color:--d-muted)">{{ find ? t('រកមិនឃើញ', 'Nothing found') : t('ការសន្ទនារបស់អ្នកនឹងរក្សាទុកនៅទីនេះ', 'Your chats are kept here') }}</li>
      </ul>
    </div>

    <div class="space-y-0.5 border-t border-(--d-line) p-2.5">
      <button type="button" class="item w-full" :class="view === 'saved' && 'is-on'" data-saved @click="emit('saved')"><img :src="glyph('saved')" alt="" width="22" height="22" class="size-[22px] shrink-0" /><span class="flex-1 truncate text-left">{{ t('ចម្លើយដែលបានរក្សាទុក', 'Saved Answers') }}</span><span class="tabular-nums text-[13px] text-(color:--d-muted)">{{ saved }}</span></button>
      <button type="button" class="item w-full" data-settings @click="emit('settings')"><img :src="glyph('gear')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('ការកំណត់', 'Settings') }}</button>
    </div>
  </nav>
</template>

<style scoped>
.item { display: flex; min-height: 42px; cursor: pointer; align-items: center; gap: 12px; border-radius: 10px; padding: 0 12px; font-size: 15px; line-height: 1.6; color: var(--d-ink); text-align: left; transition: background-color .12s; }
.item:hover, .talk:hover { background: color-mix(in srgb, var(--d-raised) 60%, transparent); }
.item.is-on, .talk.is-on { background: var(--d-raised); }
.talk { display: flex; align-items: center; border-radius: 10px; color: color-mix(in srgb, var(--d-ink) 88%, transparent); }
.rule { margin: 10px 4px; border-color: var(--d-line); }
.label { padding: 6px 12px 4px; font-size: 12.5px; letter-spacing: .05em; text-transform: uppercase; color: var(--d-muted); }
</style>
