<script setup lang="ts">
import { computed, markRaw, nextTick, ref, shallowRef, useTemplateRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check, Circle, X } from 'lucide-vue-next'
import { glyph, say, t, type Text } from '@/Components/Student/Skill/skill'
import { prepare, type World, type WorldSpec } from '@/lab/shell'
import RichText from './RichText.vue'
import TermPane from './TermPane.vue'
import { LAB, type Path, type Track } from './lab'

// For a student who has not begun: choose a path, run two commands, then open the first lesson. Nothing here gives XP or is saved.
const props = defineProps<{ paths: Path[]; tracks: Track[] }>()
const emit = defineEmits<{ skip: []; path: [key: string] }>()

interface Step { text: Text; hint: Text; command: string; test: RegExp }
const both = (km: string, en: string): Text => ({ km, en })
const FIRST: Record<string, { start: string; spec: WorldSpec; intro: Text; steps: Step[] }> = {
  foundations: {
    start: 'server1', intro: both('អ្នកទើបចូល server មួយ។ មើលថាមានអ្វីនៅទីនោះ។', 'You have just entered a server. See what is there.'),
    spec: { hosts: { server1: { files: { '/home/student/notes.txt': 'Welcome to Linux!\nEvery expert began with ls.\n', '/home/student/photo.jpg': '' } } } },
    steps: [
      { text: both('បង្ហាញឯកសារក្នុងថតនេះ', 'List the files in this folder'), hint: both('បញ្ជា `ls` បង្ហាញអ្វីមានក្នុងថត។', 'The command `ls` lists a folder.'), command: 'ls', test: /^ls\b/ },
      { text: both('អានឯកសារ `notes.txt`', 'Read the file `notes.txt`'), hint: both('បញ្ជា `cat` បង្ហាញខ្លឹមសារឯកសារ។', 'The command `cat` shows what is in a file.'), command: 'cat notes.txt', test: /^(cat|less|more|head|tail)\b.*notes\.txt/ },
    ],
  },
  devops: {
    start: 'cluster1', intro: both('នេះជា cluster Kubernetes។ បើកកម្មវិធីដំបូងរបស់អ្នកលើវា។', 'This is a Kubernetes cluster. Start your first program on it.'),
    spec: { hosts: { cluster1: {} } },
    steps: [
      { text: both('មើលម៉ាស៊ីនក្នុង cluster', 'See the machines of the cluster'), hint: both('`kubectl get nodes` បង្ហាញ node ទាំងអស់។', '`kubectl get nodes` lists all nodes.'), command: 'kubectl get nodes', test: /^(kubectl|k) get (nodes?|no)\b/ },
      { text: both('បើក web server ឈ្មោះ `web`', 'Start a web server with the name `web`'), hint: both('`kubectl run` បើក pod មួយពី image។', '`kubectl run` starts one pod from an image.'), command: 'kubectl run web --image=nginx', test: /^(kubectl|k) run web\b/ },
    ],
  },
  network: {
    start: 'pc1', intro: both('កុំព្យូទ័រ `pc1` និង server នៅបណ្តាញផ្សេងគ្នា។ តើវានិយាយគ្នាបានទេ?', 'The computer `pc1` and the server are in different networks. Can they talk?'),
    spec: {
      hosts: {
        pc1: { ifaces: { eth0: { ip: '10.0.1.10/24' } }, routes: { '0.0.0.0/0': '10.0.1.1' } },
        r1: { os: 'router', ifaces: { 'GigabitEthernet0/0': { ip: '10.0.1.1/24' }, 'GigabitEthernet0/1': { ip: '10.0.2.1/24' } } },
        web1: { ifaces: { eth0: { ip: '10.0.2.10/24' } }, routes: { '0.0.0.0/0': '10.0.2.1' } },
      },
      cables: [['pc1:eth0', 'r1:GigabitEthernet0/0'], ['r1:GigabitEthernet0/1', 'web1:eth0']],
    },
    steps: [
      { text: both('មើល address របស់កុំព្យូទ័រនេះ', 'See the address of this computer'), hint: both('`ip addr` បង្ហាញ address របស់ម៉ាស៊ីន។', '`ip addr` shows the addresses of the machine.'), command: 'ip addr', test: /^ip a/ },
      { text: both('សួរ server `10.0.2.10` ថានៅទេ', 'Ask the server `10.0.2.10` if it is there'), hint: both('`ping -c 2` ផ្ញើសំណួរពីរដង។', '`ping -c 2` asks twice.'), command: 'ping -c 2 10.0.2.10', test: /^ping\b.*10\.0\.2\.10/ },
    ],
  },
}

const step = ref(1)
const chosen = ref(props.paths[0].key)
const path = computed(() => props.paths.find(row => row.key === chosen.value)!)
const lab = computed(() => FIRST[chosen.value] ?? FIRST.foundations)
const world = shallowRef<World | null>(null)
const tab = ref<'task' | 'hint'>('task')
const version = ref(0)
const results = ref<boolean[] | null>(null)
const pane = useTemplateRef<InstanceType<typeof TermPane>>('pane')
const first = computed(() => props.tracks.find(row => row.key === path.value.tracks[0])!.items[0])

const begin = async () => {
  world.value = markRaw(await prepare(lab.value.spec))
  results.value = null
  tab.value = 'task'
  step.value = 2
  await nextTick()
  pane.value?.focus()
}
const state = computed(() => (void version.value, lab.value.steps.map(row => !!world.value?.log.some(entry => entry.ok && row.test.test(entry.c.trim())))))
const check = () => {
  results.value = state.value
  if (state.value.every(Boolean)) step.value = 3
}
const run = (command: string) => { pane.value?.run(command); pane.value?.focus() }
</script>

<template>
  <section class="overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" :aria-label="t('Lab ដំបូងរបស់អ្នក', 'Your first lab')" data-first>
    <header class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-b border-(--d-line) px-5 py-4 sm:px-7">
      <h2 class="min-w-0 truncate text-[20px] font-light leading-[1.6]">{{ step === 1 ? t('តើអ្នកចង់រៀនអ្វី?', 'What do you want to learn?') : step === 2 ? t('សាក lab ដំបូងរបស់អ្នក', 'Try your first lab') : t('ធ្វើបានល្អ!', 'Well done!') }}</h2>
      <p class="flex items-center gap-3 text-[14px] text-(color:--d-muted)" data-step><span class="flex gap-1.5" aria-hidden="true"><span v-for="n in 3" :key="n" class="h-1.5 w-8 rounded-full" :class="n <= step ? 'bg-(--d-accent)' : 'bg-(--d-line-strong)'" /></span>{{ t(`ជំហាន ${step} នៃ 3`, `Step ${step} of 3`) }}</p>
    </header>

    <ul v-if="step === 1" class="grid gap-3 px-5 py-6 sm:px-7 md:grid-cols-3">
      <li v-for="row in paths" :key="row.key"><button type="button" class="pick" :class="chosen === row.key && 'is-on'" :aria-pressed="chosen === row.key" :data-pick="row.key" @click="chosen = row.key">
        <img :src="row.icon" alt="" width="44" height="44" class="size-11" /><span class="mt-3 block text-[17px] font-medium leading-relaxed">{{ say(row.name) }}</span><span class="mt-1 block text-[14.5px] leading-[1.8] text-(color:--d-muted)">{{ say(row.goal) }}</span>
        <span class="mt-auto flex gap-2.5 pt-4"><img v-for="key in row.tracks" :key="key" :src="tracks.find(track => track.key === key)!.icon" :title="say(tracks.find(track => track.key === key)!.name)" alt="" width="22" height="22" class="size-[22px]" /></span>
      </button></li>
    </ul>

    <div v-else-if="step === 2 && world" class="grid lg:h-[400px] lg:grid-rows-[minmax(0,1fr)] lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
      <div class="flex min-h-0 min-w-0 flex-col border-(--d-line) max-lg:border-b lg:border-r">
        <div class="flex gap-6 border-b border-(--d-line) px-5 sm:px-7" role="group" :aria-label="t('បង្ហាញ', 'Show')"><button v-for="row in ([['task', t('ភារកិច្ច', 'Task')], ['hint', t('ជំនួយ', 'Hint')]] as const)" :key="row[0]" type="button" class="tab" :class="tab === row[0] && 'is-on'" :aria-pressed="tab === row[0]" :data-first-tab="row[0]" @click="tab = row[0]">{{ row[1] }}</button></div>
        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-7">
          <template v-if="tab === 'task'">
            <p class="text-[15.5px] leading-[1.9]"><RichText :text="say(lab.intro)" /></p>
            <ul class="mt-3 divide-y divide-(--d-line)"><li v-for="(row, i) in lab.steps" :key="i" class="flex items-start gap-3 py-3 text-[15.5px] leading-[1.8]" :data-first-goal="state[i] ? 'ok' : 'open'"><span class="mt-1 grid size-5 shrink-0 place-items-center"><Check v-if="state[i]" class="size-5 text-(color:--d-done)" aria-hidden="true" /><X v-else-if="results" class="bad size-5" aria-hidden="true" /><Circle v-else class="size-4 text-(color:--d-muted)" aria-hidden="true" /></span><RichText :text="say(row.text)" /></li></ul>
            <p v-if="results && !state.every(Boolean)" class="mt-2 text-[14.5px] leading-relaxed text-(color:--d-muted)" role="status">{{ t('មិនទាន់គ្រប់ទេ។ បើក «ជំនួយ» បើត្រូវការ។', 'Not everything yet. Open “Hint” if you need it.') }}</p>
          </template>
          <ul v-else class="space-y-5"><li v-for="row in lab.steps" :key="row.command"><p class="flex items-start gap-3 text-[15.5px] leading-[1.8]"><img :src="glyph('hint')" alt="" width="22" height="22" class="mt-1 size-[22px] shrink-0"><RichText :text="say(row.hint)" /></p><button type="button" class="try mt-2" :title="t('ចុចដើម្បីដំណើរការ', 'Click to run it')" @click="run(row.command)">{{ row.command }}</button></li></ul>
        </div>
      </div>
      <div class="flex min-h-0 min-w-0 flex-col bg-[#11151c] max-lg:h-[300px]"><p class="shrink-0 border-b border-[#2a313d] px-4 py-2 font-mono text-[13px] text-[#e6e9ef]">{{ lab.start }}</p><div class="min-h-0 flex-1"><TermPane ref="pane" :key="chosen" :world="world" :host="lab.start" :label="t(`Terminal របស់ ${lab.start}`, `Terminal of ${lab.start}`)" :closed="false" @done="version++" /></div></div>
    </div>

    <div v-else class="flex items-center gap-5 px-5 py-9 sm:px-7" data-first-done>
      <img :src="glyph('present')" alt="" width="52" height="52" class="size-[52px] shrink-0" />
      <div class="min-w-0"><p class="text-[17px] leading-[1.8]">{{ t('អ្នកបានដំណើរការបញ្ជាដំបូងរបស់អ្នកហើយ។', 'You have run your first commands.') }}</p><p class="text-[15px] leading-[1.8] text-(color:--d-muted)">{{ t(`មេរៀនទីមួយនៃ «${say(path.name)}»៖ ${say(first.title)}`, `The first lesson of “${say(path.name)}”: ${say(first.title)}`) }}</p></div>
    </div>

    <footer class="flex flex-wrap items-center gap-3 border-t border-(--d-line) px-5 py-4 sm:px-7">
      <button v-if="step < 3" type="button" class="mr-auto min-h-11 cursor-pointer text-[15px] text-(color:--d-muted) underline-offset-4 hover:text-(color:--d-ink) hover:underline" data-skip @click="emit('skip')">{{ t('រំលងសិន', 'Skip for now') }}</button>
      <button v-if="step === 2" type="button" class="dash-outline h-11 cursor-pointer px-5 text-[15px]" data-back @click="step = 1">{{ t('ថយក្រោយ', 'Back') }}</button>
      <button v-if="step === 1" type="button" class="dash-solid h-11 cursor-pointer px-6 text-[15px]" data-first-next @click="begin">{{ t('បន្ត', 'Next') }}<ArrowRight class="size-4" aria-hidden="true" /></button>
      <button v-else-if="step === 2" type="button" class="dash-solid h-11 cursor-pointer px-6 text-[15px]" data-first-check @click="check">{{ t('ពិនិត្យ', 'Check') }}</button>
      <template v-else><Link :href="`${LAB}/${first.slug}`" class="dash-solid h-11 px-6 text-[15px]" data-first-go>{{ t('បើកមេរៀនទីមួយ', 'Open the first lesson') }}<ArrowRight class="size-4" aria-hidden="true" /></Link><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-[15px]" data-first-path @click="emit('path', chosen)">{{ t('មើលផ្លូវទាំងមូល', 'See the whole path') }}</button></template>
    </footer>
  </section>
</template>

<style scoped>
.pick { display: flex; flex-direction: column; align-items: flex-start; width: 100%; height: 100%; border: 1px solid var(--d-line-strong); border-radius: 24px; padding: 20px; text-align: left; cursor: pointer; }
.pick:hover { border-color: var(--d-ink); }
.pick.is-on { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 8%, transparent); box-shadow: inset 0 0 0 1px var(--d-accent); }
.tab { height: 46px; border-bottom: 2px solid transparent; font-size: 14.5px; color: var(--d-muted); cursor: pointer; }
.tab.is-on { border-color: var(--d-accent); color: var(--d-ink); }
.try { width: 100%; overflow-wrap: anywhere; border-radius: 999px; background: #11151c; padding: 7px 14px; text-align: left; font-family: Consolas, 'SFMono-Regular', Menlo, monospace; font-size: 13px; line-height: 1.7; color: #e6e9ef; cursor: pointer; }
.try:hover { background: #232a36; }
.bad { color: #c22744; }
:global(.dark [data-first] .bad) { color: #ff8b9c; }
</style>
