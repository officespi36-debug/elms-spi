<script setup lang="ts">
import { computed } from 'vue'
import { linked, type Host, type World } from '@/lab/shell'
import { glyph, t } from '@/Components/Student/Skill/skill'

// The machines and their cables. A click opens the terminal of a machine.
const props = defineProps<{ world: World; version: number; active: string }>()
defineEmits<{ open: [host: string] }>()

const image = (name: string, host: Host) => glyph(host.os === 'router' ? 'router' : host.os === 'switch' ? 'switch' : /^(server|web|dns)/.test(name) ? 'server' : 'computer')
const short = (name: string) => name.replace('GigabitEthernet', 'g').replace('FastEthernet', 'f')
const nodes = computed(() => (void props.version, Object.entries(props.world.hosts).map(([name, host]) => ({
  name, x: host.x, y: host.y, image: image(name, host),
  lines: host.os === 'switch' ? [] : Object.entries(host.ifaces).map(([i, card]) => `${host.os === 'router' ? `${short(i)} ` : ''}${card.ip ? `${card.ip}/${card.len}` : t('គ្មាន IP', 'no IP')}`),
}))))
const cables = computed(() => (void props.version, props.world.cables.map(ends => {
  const [a, b] = ends.map(end => { const at = end.indexOf(':'); return { host: end.slice(0, at), port: end.slice(at + 1) } })
  const [p, q] = [props.world.hosts[a.host], props.world.hosts[b.host]]
  return { id: ends.join(), x1: p.x, y1: p.y, x2: q.x, y2: q.y, live: linked(props.world, a.host, a.port), about: `${a.host} ${short(a.port)} – ${b.host} ${short(b.port)}` }
})))
</script>

<template>
  <div class="h-full overflow-x-auto overflow-y-hidden" data-map>
    <div class="relative h-full min-h-[190px] min-w-[520px]">
      <svg class="absolute inset-0 size-full" aria-hidden="true"><line v-for="c in cables" :key="c.id" :x1="`${c.x1}%`" :y1="`${c.y1}%`" :x2="`${c.x2}%`" :y2="`${c.y2}%`" class="cable" :class="!c.live && 'is-off'" :data-cable="c.live ? 'up' : 'down'" /></svg>
      <ul class="sr-only"><li v-for="c in cables" :key="c.id">{{ c.about }}: {{ c.live ? t('ភ្ជាប់', 'connected') : t('ដាច់', 'not connected') }}</li></ul>
      <button v-for="n in nodes" :key="n.name" type="button" class="node" :class="active === n.name && 'is-on'" :style="{ left: `${n.x}%`, top: `${n.y}%` }" :aria-pressed="active === n.name" :data-node="n.name" :title="t(`បើក terminal របស់ ${n.name}`, `Open the terminal of ${n.name}`)" @click="$emit('open', n.name)">
        <img :src="n.image" alt="" width="36" height="36" class="size-9" />
        <span class="tag"><b>{{ n.name }}</b><span v-for="row in n.lines" :key="row">{{ row }}</span></span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.cable { stroke: var(--d-done); stroke-width: 2; }
.cable.is-off { stroke: #e0566b; stroke-dasharray: 5 6; }
.node { position: absolute; display: grid; width: 60px; height: 60px; place-items: center; transform: translate(-50%, -50%); border: 1px solid var(--d-line-strong); border-radius: 16px; background: var(--d-panel); cursor: pointer; transition: border-color .15s; }
.node:hover { border-color: var(--d-ink); }
.node.is-on { border-color: var(--d-accent); box-shadow: 0 0 0 1px var(--d-accent); }
.tag { position: absolute; top: calc(100% + 4px); left: 50%; display: grid; transform: translateX(-50%); white-space: nowrap; text-align: center; font-size: 11.5px; line-height: 1.35; color: var(--d-muted); font-variant-numeric: tabular-nums; pointer-events: none; }
.tag b { font-size: 13px; font-weight: 500; color: var(--d-ink); }
</style>
