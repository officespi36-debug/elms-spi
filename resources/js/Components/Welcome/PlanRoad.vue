<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import AiRobot from '@/Components/Student/Ai/AiRobot.vue'
import { planImage, type PlanCard } from '@/Components/Common/planCard'
import { i18n } from '@/Services/i18n'
import { talking } from '@/sound'

// The first steps as stops on one road that ends at the student's own goal. While the AI works the road and its
// empty stops are already there, and the AI's robot leaps from stop to stop; then it waits at the first one.
const props = defineProps<{ steps: PlanCard[]; size: number; working: boolean; goal: { km: string; en: string; image: string } | null }>()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

// Across the page on a computer, down the page on a phone.
const query = typeof window === 'undefined' ? null : window.matchMedia('(min-width: 1024px)')
const wide = ref(query?.matches ?? true)
const follow = () => { wide.value = !!query?.matches }
onMounted(() => query?.addEventListener('change', follow))
onUnmounted(() => query?.removeEventListener('change', follow))

const WIDTH = 1052
const ROW = 274
const DOWN = 116
const stops = computed(() => (props.working ? props.size : props.steps.length))
const total = computed(() => stops.value + (props.goal ? 1 : 0))
// More than six places make two rows, and the road turns back at the end of the first.
const columns = computed(() => (total.value > 6 ? Math.ceil(total.value / 2) : total.value))
// The turn needs room beside the words of the last stop.
const span = computed(() => (total.value > columns.value ? WIDTH - 80 : WIDTH))
const places = computed(() => Array.from({ length: total.value }, (_, i) => {
  if (!wide.value) return { x: i % 2 ? 84 : 46, y: i * DOWN + 50, row: 0 }
  const row = Math.floor(i / columns.value)
  const column = row % 2 ? columns.value - 1 - (i % columns.value) : i % columns.value
  return { x: ((column + 0.5) / columns.value) * span.value, y: row * ROW + 56 + (i % 2 ? 40 : 0), row }
}))
const height = computed(() => (wide.value ? (total.value > columns.value ? 2 : 1) * ROW : total.value * DOWN))
const road = computed(() => places.value.map((to, i) => {
  if (!i) return `M${to.x} ${to.y}`
  const from = places.value[i - 1]
  if (!wide.value) return `C${from.x} ${from.y + DOWN / 2} ${to.x} ${to.y - DOWN / 2} ${to.x} ${to.y}`
  if (from.row !== to.row) return `C${from.x + 178} ${from.y} ${to.x + 178} ${to.y} ${to.x} ${to.y}`
  const half = (to.x - from.x) / 2
  return `C${from.x + half} ${from.y} ${to.x - half} ${to.y} ${to.x} ${to.y}`
}).join(''))
// Where the robot stands: to the last stop and back again for as long as the AI works.
const spot = ref(0)
let way = 1
let timer: ReturnType<typeof setInterval> | undefined
const rest = () => { clearInterval(timer); timer = undefined }
const leap = () => {
  if (spot.value + way < 0 || spot.value + way >= props.size) way = -way
  spot.value = Math.min(Math.max(spot.value + way, 0), props.size - 1)
}
onMounted(() => { if (props.working) timer = setInterval(leap, 950) })
// Afterwards it waves now and then from the first stop.
const waves = ref(0)
const waving = setInterval(() => { if (!props.working) waves.value++ }, 4500)
onUnmounted(() => { rest(); clearInterval(waving) })
watch(() => props.working, working => { if (!working) { rest(); spot.value = 0 } })
const robot = computed(() => {
  const { x, y } = places.value[Math.min(spot.value, places.value.length - 1)]
  return { left: wide.value ? `${(x / WIDTH) * 100}%` : `${x}px`, top: `${y - (wide.value ? 42 : 34)}px` }
})
const at = (i: number) => {
  const { x, y } = places.value[i]
  return { left: wide.value ? `${(x / WIDTH) * 100}%` : '0', top: `${y}px`, '--x': `${x}px`, '--w': `${span.value / columns.value - 14}px`, '--turn': `${0.15 + i * 0.13}s` }
}
</script>

<template>
  <div class="road relative mx-auto w-full" :class="wide ? 'is-wide max-w-[1052px]' : 'max-w-[440px]'" :style="{ height: `${height}px` }" :aria-busy="working" data-road>
    <svg :viewBox="`0 0 ${wide ? WIDTH : 140} ${height}`" :width="wide ? '100%' : 140" :height="height" preserveAspectRatio="none" class="absolute left-0 top-0 overflow-visible" fill="none" stroke-linecap="round" aria-hidden="true">
      <path :d="road" stroke="var(--d-raised)" stroke-width="16" />
      <path :d="road" stroke="var(--d-line-strong)" stroke-width="2" stroke-dasharray="2 11" />
      <path v-if="!working" :key="road" :d="road" pathLength="100" class="road-drawn nav-motion" stroke="#9a78ff" stroke-width="4" />
    </svg>

    <ol :aria-label="t('ជំហានដំបូង', 'First steps')" data-steps>
      <template v-if="working">
        <li v-for="n in size" :key="`place-${n}`" class="stop" :class="n - 1 === spot && 'is-lit'" :style="at(n - 1)" aria-hidden="true"><span class="stop-disc text-[22px] font-light tabular-nums text-(color:--d-muted)">{{ n }}</span></li>
      </template>
      <template v-else>
        <li v-for="(step, index) in steps" :key="step.href" class="stop is-in nav-motion" :class="!index && 'is-first'" :style="at(index)">
          <Link :href="step.href" class="stop-link" :data-step="step.kind">
            <span class="stop-disc nav-motion"><img :src="planImage(step)" alt="" width="46" height="46" class="stop-image" /><span class="stop-no">{{ index + 1 }}</span></span>
            <span class="stop-words"><span class="block text-[15px] font-medium leading-[1.6] [overflow-wrap:anywhere]">{{ t(step.km, step.en) }}</span><span class="block text-balance text-[13px] leading-[1.6] text-(color:--d-muted)">{{ t(step.why.km, step.why.en) }}</span><span v-if="!index" class="stop-start">{{ t('ចាប់ផ្តើម', 'Start here') }}</span></span>
          </Link>
        </li>
      </template>
      <li v-if="goal" class="stop is-goal" :style="at(stops)" data-goal>
        <span class="stop-link"><span class="stop-disc"><img :src="`/images/duo/${goal.image}.svg`" alt="" width="52" height="52" class="stop-image" /></span>
          <span class="stop-words"><span class="block text-[13px] leading-[1.6] text-(color:--d-muted)">{{ t('គោលដៅរបស់អ្នក', 'Your goal') }}</span><span class="block text-balance text-[15px] font-medium leading-[1.6]">{{ t(goal.km, goal.en) }}</span></span></span>
      </li>
    </ol>

    <div class="robot-place nav-motion" :style="robot" aria-hidden="true" data-robot-place><div :key="`${spot}-${working}`" class="robot-leap nav-motion"><AiRobot :key="waves" :talking="talking" :mood="working ? 'thinking' : 'hello'" class="h-[58px] w-auto text-(color:--d-ink) lg:h-[72px]" /></div></div>
  </div>
</template>

<style scoped>
.stop { position: absolute; width: 100%; }
.stop-link { display: flex; align-items: center; gap: 16px; outline: none; }
.stop-disc { position: relative; display: grid; width: 76px; height: 76px; flex-shrink: 0; place-items: center; border: 2px solid var(--d-line-strong); border-radius: 50%; background: var(--d-panel); transition: transform .2s, border-color .2s; }
.stop > .stop-disc, .stop .stop-disc { margin-top: -38px; margin-left: calc(var(--x) - 38px); }
.stop-image { width: 42px; height: 42px; }
.stop-no { position: absolute; left: -6px; top: -4px; display: grid; width: 27px; height: 27px; place-items: center; border: 3px solid var(--d-canvas); border-radius: 50%; background: var(--d-ink); color: var(--d-canvas); font-size: 12px; font-weight: 600; font-variant-numeric: tabular-nums; }
.stop-words { min-width: 0; flex: 1; margin-top: -38px; }
.stop-start { display: inline-block; margin-top: 6px; border-radius: 99px; background: var(--d-accent-fill); padding: 3px 14px; color: var(--d-on-accent); font-size: 13px; font-weight: 500; line-height: 1.7; }
a.stop-link:hover .stop-disc { border-color: var(--d-accent); transform: translateY(-4px); }
a.stop-link:focus-visible .stop-disc { outline: 3px solid var(--d-accent); outline-offset: 3px; }
.is-first .stop-disc { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 14%, var(--d-panel)); box-shadow: 0 0 0 5px color-mix(in srgb, var(--d-accent) 24%, var(--d-canvas)); }
.is-first .stop-no { background: var(--d-accent-fill); color: var(--d-on-accent); }
.is-goal .stop-disc { border: 3px solid #22a455; background: color-mix(in srgb, #22a455 12%, var(--d-panel)); }
.is-in { animation: stop-in .5s cubic-bezier(.2, 1.3, .4, 1) var(--turn) backwards; }
.is-lit .stop-disc { border-color: #9a78ff; background: color-mix(in srgb, #9a78ff 14%, var(--d-panel)); }
.robot-place { position: absolute; z-index: 2; transform: translate(-50%, -100%); pointer-events: none; transition: left .5s cubic-bezier(.4, 0, .5, 1), top .5s cubic-bezier(.4, 0, .5, 1); }
.robot-leap { animation: robot-leap .5s ease-out; }
.road-drawn { stroke-dasharray: 100 200; animation: road-draw 1.1s ease-out backwards; }
.is-wide .stop { width: var(--w); transform: translateX(-50%); }
.is-wide .stop-link { flex-direction: column; gap: 12px; text-align: center; }
.is-wide .stop-disc { width: 92px; height: 92px; margin: -46px auto 0; }
.is-wide .stop-image { width: 50px; height: 50px; }
.is-wide .stop-words { margin-top: 0; }
.is-wide .is-goal .stop-disc { width: 104px; height: 104px; margin-top: -52px; }
.is-wide .is-goal .stop-link { gap: 6px; }
@keyframes stop-in { from { opacity: 0; scale: .6; } }
@keyframes robot-leap { 45% { transform: translateY(-34px); } }
@keyframes road-draw { from { stroke-dashoffset: 100; } }
</style>
