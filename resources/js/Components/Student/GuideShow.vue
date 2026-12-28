<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check, Circle, Pause, Play } from 'lucide-vue-next'

// "How E-LMS works" on the Dashboard: four steps that play one after the other. The sentence types itself,
// then the student's own numbers appear under it. It plays only while it is on screen, and can be paused.
interface Course { title: string; lesson: string; href: string; progress: number }
interface Done { courses: number; lessons: number; quizzes: number; assignments: number; certificates: number }
const props = defineProps<{ km: boolean; course: Course | null; allowed: (href: string) => boolean }>()
const t = (kh: string, en: string) => (props.km ? kh : en)
const many = (n: number, one: string) => `${n} ${one}${n === 1 ? '' : 's'}`

const done = ref<Done | null>(null)
const load = async () => {
  try {
    const res = await fetch('/student/api/getting-started', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    if (res.ok) done.value = await res.json()
  } catch {
    // Offline: the steps play without the numbers.
  }
}

const steps = computed(() => {
  const d = done.value
  const c = props.course
  const fact = (n: number | undefined, yes: string, no: string) => (n === undefined ? [] : [{ ok: n > 0, text: n > 0 ? yes : no }])
  return [
    {
      name: t('ស្វែងរក', 'Find'), title: [t('ស្វែងរកវគ្គ', 'Find a course'), t('ក្នុងមួយពាក្យ។', 'with one word.')], place: t('ស្វែងរក', 'Search'),
      text: t('ចុច «ស្វែងរក» ខាងលើ ហើយវាយឈ្មោះវគ្គដែលចង់រៀន។ បើកវគ្គនោះ រួចចុច «ចុះឈ្មោះ»។', 'Press "Search" at the top and type the course you want. Open it, then press "Enroll".'),
      facts: [...fact(d?.courses, t(`អ្នកបានចុះឈ្មោះ ${d?.courses} វគ្គ`, `You are enrolled in ${many(d?.courses ?? 0, 'course')}`), t('អ្នកមិនទាន់ចុះឈ្មោះវគ្គណាមួយទេ', 'You have not enrolled in a course yet')), ...(c ? [{ ok: true, text: c.title }] : [])],
      go: t('ស្វែងរកវគ្គ', 'Browse courses'), href: '/student/browse',
    },
    {
      name: t('រៀន', 'Learn'), title: [t('រៀនបន្ត', 'Carry on'), t('ពីកន្លែងដែលបានឈប់។', 'where you stopped.')], place: t('មេរៀន', 'Lesson'),
      text: t('មើលវីដេអូ និងអានឯកសារតាមលំដាប់។ ចប់មេរៀនហើយ ចុច «សម្គាល់ថារៀនចប់»។', 'Watch the video and read the materials in order. At the end, press "Mark as done".'),
      facts: [...fact(d?.lessons, t(`អ្នកបានបញ្ចប់ ${d?.lessons} មេរៀន`, `You have finished ${many(d?.lessons ?? 0, 'lesson')}`), t('អ្នកមិនទាន់បញ្ចប់មេរៀនណាមួយទេ', 'You have not finished a lesson yet')), ...(c?.lesson && c.progress < 100 ? [{ ok: false, text: t(`បន្ទាប់៖ ${c.lesson}`, `Next: ${c.lesson}`) }] : [])],
      go: c ? t('បន្តរៀន', 'Continue learning') : t('វគ្គរបស់ខ្ញុំ', 'My courses'), href: c?.href || '/student/my-courses/enrolled',
    },
    {
      name: t('ធ្វើតេស្ត', 'Practise'), title: [t('ធ្វើតេស្ត', 'Test yourself'), t('ហើយមើលពិន្ទុ។', 'and see your score.')], place: t('កម្រងសំណួរ', 'Quizzes'),
      text: t('ធ្វើកម្រងសំណួរក្រោយមេរៀន ហើយដាក់កិច្ចការមុនថ្ងៃផុតកំណត់។ ពិន្ទុនៅក្នុង «លទ្ធផលរបស់ខ្ញុំ»។', 'Take the quiz after a lesson and hand in work before it is due. Scores are in "My Results".'),
      facts: [...fact(d?.quizzes, t(`អ្នកបានធ្វើ ${d?.quizzes} កម្រងសំណួរ`, `You have taken ${many(d?.quizzes ?? 0, 'quiz').replace('quizs', 'quizzes')}`), t('អ្នកមិនទាន់ធ្វើកម្រងសំណួរទេ', 'You have not taken a quiz yet')), ...fact(d?.assignments, t(`អ្នកបានដាក់ ${d?.assignments} កិច្ចការ`, `You have handed in ${many(d?.assignments ?? 0, 'assignment')}`), t('អ្នកមិនទាន់ដាក់កិច្ចការទេ', 'You have not handed in an assignment yet'))],
      go: t('បើកកម្រងសំណួរ', 'Open quizzes'), href: '/student/quizzes/practice',
    },
    {
      name: t('វិញ្ញាបនបត្រ', 'Certificate'), title: [t('រៀនចប់', 'Finish'), t('ទទួលវិញ្ញាបនបត្រ។', 'and get your certificate.')], place: t('វិញ្ញាបនបត្រ', 'Certificates'),
      text: t('រៀនចប់ និងប្រឡងជាប់ បន្ទាប់មកគ្រូស្នើ ហើយសាលាអនុម័ត។ រួចអ្នកទាញយកវិញ្ញាបនបត្រ។', 'Finish the course and pass. Your teacher nominates you, the school approves, and you download the certificate.'),
      facts: [...fact(d?.certificates, t(`អ្នកមានវិញ្ញាបនបត្រ ${d?.certificates}`, `You have ${many(d?.certificates ?? 0, 'certificate')}`), t('អ្នកមិនទាន់មានវិញ្ញាបនបត្រទេ', 'You have no certificate yet')), ...(c ? [{ ok: c.progress >= 100, text: `${c.title} · ${c.progress}%` }] : [])],
      go: t('មើលវិញ្ញាបនបត្រ', 'My certificates'), href: '/student/certificates/my-certificates',
    },
  ]
})

// Khmer vowels and subscripts belong to the letter before them, so the text is cut into whole letters.
const letters = (text: string) => ('Segmenter' in Intl ? [...new Intl.Segmenter('km').segment(text)].map(s => s.segment) : [...text])
const at = ref(0)
const typed = ref(0)
const shown = ref(0)
const playing = ref(true)
const visible = ref(false)
const cut = computed(() => letters(steps.value[at.value].text))
const typing = computed(() => typed.value < cut.value.length)

const root = ref<HTMLElement | null>(null)
let timer: ReturnType<typeof setTimeout> | undefined
const running = computed(() => playing.value && visible.value)
const tick = () => {
  clearTimeout(timer)
  if (!running.value) return
  const facts = steps.value[at.value].facts.length
  if (typing.value) { typed.value++; timer = setTimeout(tick, typing.value ? 38 : 450) }
  else if (shown.value <= facts) { shown.value++; timer = setTimeout(tick, shown.value > facts ? 4200 : 550) }
  else { show((at.value + 1) % steps.value.length); timer = setTimeout(tick, 500) }
}
const show = (step: number) => { at.value = step; typed.value = 0; shown.value = 0 }
const finish = () => { typed.value = cut.value.length; shown.value = 9 }
const pick = (step: number) => { show(step); if (playing.value) tick(); else finish() }
const toggle = () => { playing.value = !playing.value; if (!playing.value) finish() }
watch(running, tick)
watch(() => props.km, () => { if (!playing.value) finish() })

let watcher: IntersectionObserver | undefined
let near = false
const look = () => { visible.value = near && !document.hidden }
onMounted(() => {
  watcher = new IntersectionObserver(([entry]) => {
    near = entry.isIntersecting
    if (near && !done.value) load()
    look()
  }, { threshold: 0.3 })
  if (root.value) watcher.observe(root.value)
  document.addEventListener('visibilitychange', look)
})
onBeforeUnmount(() => {
  clearTimeout(timer)
  watcher?.disconnect()
  document.removeEventListener('visibilitychange', look)
})
</script>

<template>
  <section ref="root" class="show relative isolate overflow-hidden rounded-[20px] px-3 pb-3 pt-10 sm:px-10 sm:pb-12 sm:pt-14" :aria-label="km ? 'របៀបប្រើ E-LMS' : 'How E-LMS works'">
    <div class="sky" aria-hidden="true"></div>
    <div class="frame relative mx-auto max-w-[1080px] rounded-[16px] px-4 pb-5 pt-5 sm:px-12 sm:pb-10 sm:pt-6">
      <button type="button" class="nav-motion absolute right-2 top-2 grid size-11 cursor-pointer place-items-center rounded-full text-[#a4a7ae] transition-colors hover:bg-white/10 hover:text-white sm:right-3 sm:top-3" :title="playing ? (km ? 'ផ្អាក' : 'Pause') : (km ? 'ចាក់' : 'Play')" :aria-label="playing ? (km ? 'ផ្អាក' : 'Pause') : (km ? 'ចាក់' : 'Play')" @click="toggle">
        <component :is="playing ? Pause : Play" class="size-4" aria-hidden="true" />
      </button>

      <ol class="flex flex-wrap items-center justify-center pr-10 sm:px-12">
        <li v-for="(s, i) in steps" :key="i" class="flex items-center">
          <ArrowRight v-if="i" class="hidden size-3.5 sm:block" :class="i <= at ? 'text-[#ff7a45]' : 'text-[#74777e]'" aria-hidden="true" />
          <button type="button" class="nav-motion min-h-11 cursor-pointer whitespace-nowrap px-2 text-[13px] leading-relaxed transition-colors hover:text-white sm:px-3 sm:text-sm" :class="i === at ? 'font-medium text-[#ff7a45]' : i < at ? 'text-[#d9d3c9]' : 'text-[#8d9097]'" :aria-current="i === at ? 'step' : undefined" @click="pick(i)">{{ s.name }}</button>
        </li>
      </ol>

      <!-- Every step sits in the same place, so the height never changes while it plays. -->
      <div class="grid">
        <div v-for="(s, i) in steps" :key="i" class="scene nav-motion col-start-1 row-start-1 flex min-w-0 flex-col" :class="i === at ? 'is-on' : 'invisible opacity-0'" :data-scene="i">
          <h2 class="mt-4 text-center text-[26px] font-normal leading-[1.6] text-[#ffe3cc] sm:mt-6 sm:text-[44px] sm:leading-[1.5]">{{ s.title[0] }} <span class="text-[#ff7a45]">{{ s.title[1] }}</span></h2>
          <div class="window mt-6 flex flex-1 flex-col rounded-[14px] border-[5px] border-[#3a3533] bg-black sm:mt-9">
            <p class="flex h-10 shrink-0 items-center gap-2 border-b border-white/10 px-4 text-xs text-[#a4a7ae]">
              <span v-for="n in 3" :key="n" class="size-2.5 rounded-full bg-[#33302e]" aria-hidden="true"></span>
              <span class="ml-2 truncate">E-LMS · {{ s.place }}</span>
            </p>
            <div class="flex flex-1 flex-col p-4 sm:p-7">
              <p class="grid border-l-[3px] border-[#ff7a45] pl-4 text-[15px] leading-[1.9] text-[#f4f3f1] sm:pl-5 sm:text-lg sm:leading-[1.9]">
                <span class="col-start-1 row-start-1 opacity-0">{{ s.text }}</span>
                <span v-if="i === at" class="col-start-1 row-start-1" aria-hidden="true">{{ cut.slice(0, typed).join('') }}<span v-if="typing" class="ml-0.5 inline-block h-[1.1em] w-0.5 translate-y-[0.2em] bg-[#ff7a45]"></span></span>
              </p>
              <ul class="mt-5 min-h-[4.5rem] space-y-2.5 sm:mt-6">
                <li v-for="(f, n) in s.facts" :key="n" class="fact nav-motion flex items-start gap-3 text-sm leading-relaxed text-[#d6d7d9] sm:text-[15px]" :class="{ 'is-shown': i === at && shown > n }">
                  <component :is="f.ok ? Check : Circle" class="mt-1 size-4 shrink-0" :class="f.ok ? 'text-[#6fcf9f]' : 'text-[#8d9097]'" :stroke-width="f.ok ? 2.4 : 1.8" aria-hidden="true" />
                  <span class="min-w-0">{{ f.text }}</span>
                </li>
              </ul>
              <Link v-if="allowed(s.href)" :href="s.href" class="nav-motion mt-6 inline-flex h-11 items-center gap-2 self-start rounded-[10px] border border-white/25 px-5 text-sm text-[#f4f3f1] transition-colors hover:border-[#ff7a45] hover:text-[#ff9a70]">{{ s.go }}<ArrowRight class="size-4" aria-hidden="true" /></Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.show { background: #0b0a0e; }
/* A bow of light behind the frame: brightest along its lower edge, fading upwards. */
.sky {
  position: absolute;
  inset: 0;
  z-index: -1;
  background: linear-gradient(90deg, #ff6a3a, #c767c9 32%, #3f7fe0 58%, #3fae6b 80%, #ffa04d);
  mask: radial-gradient(95% 26rem at 50% 34rem, transparent 99.4%, #000 100%, #0009 125%, #0004 165%);
}
.sky::after { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(90deg, #0002 0 1px, transparent 1px 4px); }
.frame {
  border: 1px solid #ff7a45;
  background: radial-gradient(34rem 22rem at 92% 0, #3a1330, transparent 75%), #0e0803;
  box-shadow: 0 0 34px #9a6bff80;
}
/* Only the step coming in fades; its parts must not wait for a visibility transition of their own. */
.scene, .scene :deep(*) { transition-property: none; }
.scene.is-on { transition: opacity .35s ease-out; }
.scene.is-on :deep(a) { transition: color .18s, border-color .18s; }
.fact { opacity: 0; transform: translateY(6px); }
.fact.is-shown { opacity: 1; transform: none; transition: opacity .35s ease-out, transform .35s cubic-bezier(.22, 1, .36, 1); }
</style>
