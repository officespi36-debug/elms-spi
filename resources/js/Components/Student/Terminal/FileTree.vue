<script setup lang="ts">
import { computed, ref } from 'vue'
import { ChevronDown, ChevronRight, File, Folder } from 'lucide-vue-next'
import type { Host } from '@/lab/shell'
import { t } from '@/Components/Student/Skill/skill'

// The files of one machine. A click opens a file with nano, in the terminal.
const props = defineProps<{ host: Host; version: number; busy: boolean }>()
defineEmits<{ open: [path: string] }>()
const HIDDEN = ['/bin', '/usr', '/root']
const home = computed(() => props.host.users[props.host.user]?.home ?? '/')
const flipped = ref<Record<string, boolean>>({})
const isOpen = (path: string) => flipped.value[path] ?? (home.value === path || home.value.startsWith(`${path}/`) || path.startsWith(`${home.value}/`))
const rows = computed(() => {
  void props.version
  const list: Array<{ path: string; name: string; depth: number; folder: boolean }> = []
  const paths = Object.keys(props.host.files)
  const walk = (dir: string, depth: number) => {
    const lead = dir === '/' ? '/' : `${dir}/`
    paths.filter(p => p !== '/' && p.startsWith(lead) && !p.slice(lead.length).includes('/') && !HIDDEN.includes(p) && !/\/\.(git|terraform)$/.test(p))
      .map(path => ({ path, name: path.slice(lead.length), depth, folder: !!props.host.files[path].d }))
      .sort((a, b) => Number(b.folder) - Number(a.folder) || a.name.localeCompare(b.name))
      .forEach(row => { list.push(row); if (row.folder && isOpen(row.path)) walk(row.path, depth + 1) })
  }
  walk('/', 0)
  return list
})
</script>

<template>
  <ul class="h-full overflow-y-auto py-2" :aria-label="t('ឯកសារ', 'Files')" data-files>
    <li v-for="row in rows" :key="row.path">
      <button type="button" class="flex h-8 w-full cursor-pointer items-center gap-2 pr-3 text-left text-[13.5px] hover:bg-(--d-line) disabled:cursor-default disabled:opacity-60" :style="{ paddingLeft: `${14 + row.depth * 16}px` }" :aria-expanded="row.folder ? isOpen(row.path) : undefined" :disabled="busy && !row.folder" :data-path="row.path" @click="row.folder ? flipped = { ...flipped, [row.path]: !isOpen(row.path) } : $emit('open', row.path)">
        <component :is="isOpen(row.path) ? ChevronDown : ChevronRight" v-if="row.folder" class="size-3.5 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span v-else class="w-3.5 shrink-0" />
        <component :is="row.folder ? Folder : File" class="size-4 shrink-0" :class="row.folder ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'" aria-hidden="true" /><span class="truncate">{{ row.name }}</span>
      </button>
    </li>
  </ul>
</template>
