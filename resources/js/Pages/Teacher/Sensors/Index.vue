<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { ArrowLeft, Check, ChevronRight, Copy, Download, KeyRound, LoaderCircle, Plus, RotateCcw, Trash2 } from 'lucide-vue-next'
import OnlineMark from '@/Components/Sensors/OnlineMark.vue'
import SensorHistory from '@/Components/Sensors/SensorHistory.vue'
import SensorNow from '@/Components/Sensors/SensorNow.vue'
import { ago, withUnit, type OwnDevice } from '@/Components/Sensors/sensors'
import { usePolling } from '@/Components/Sensors/usePolling'
import { bad, field, good, heading, label, panel, plain, primary, text } from '@/Components/Student/Lab/Tools/ui'
import { glyph, t } from '@/Components/Student/Lab/work'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import { request } from '@/lab/api'

const props = defineProps<{ devices: OwnDevice[] }>()
const devices = ref(props.devices)
const asked = Number(new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search).get('sensor'))
const chosen = ref<number | null>(props.devices.some(row => row.id === asked) ? asked : null)
const device = computed(() => devices.value.find(row => row.id === chosen.value))
const adding = ref(false)
const busy = ref('')
const problem = ref('')
const done = ref('')
// The program holds the device's key. It lives on this page only; the server keeps no copy.
const programs = reactive<Record<number, string>>({})

const MINUTES = [1, 5, 10, 30, 60]
const form = reactive({ name: '', place: '', minutes: 10, low: '' as number | '' })
const fill = (row?: OwnDevice) => Object.assign(form, { name: row?.name ?? '', place: row?.place ?? '', minutes: row?.minutes ?? 10, low: row?.low ?? '' })
if (device.value) fill(device.value)
const go = (id: number | null, add = false) => {
  chosen.value = id
  adding.value = add
  problem.value = done.value = ''
  fill(device.value)
  const url = new URL(window.location.href)
  id ? url.searchParams.set('sensor', String(id)) : url.searchParams.delete('sensor')
  window.history.replaceState(window.history.state, '', url)
  window.scrollTo({ top: 0 })
  again() // a device in setup is asked much more often
}
const put = (row: OwnDevice) => { devices.value = devices.value.some(old => old.id === row.id) ? devices.value.map(old => (old.id === row.id ? row : old)) : [...devices.value, row] }

type Answer = { device: OwnDevice; sketch?: string }
const act = async (name: string, path: string, method: 'POST' | 'PUT', body?: unknown) => {
  if (busy.value) return
  busy.value = name
  problem.value = done.value = ''
  try {
    const answer = await request<Answer>(`/teacher/sensors${path}`, method, body)
    put(answer.device)
    if (answer.sketch) programs[answer.device.id] = answer.sketch
    again()
    return answer.device
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = '' }
}
const body = () => ({ name: form.name.trim(), place: form.place.trim() || null, minutes: form.minutes, low: form.low === '' ? null : form.low })
const create = async () => { const made = await act('create', '', 'POST', body()); if (made) go(made.id) }
const save = async () => { if (await act('save', `/${chosen.value}`, 'PUT', body())) done.value = t('បានរក្សាទុក', 'Saved') }
const point = async (which: 'dry' | 'wet') => { const row = await act(which, `/${chosen.value}/point`, 'POST', { point: which }); if (row && !row.in_setup) done.value = t('កំណត់រួចរាល់ ឧបករណ៍ចាប់ផ្តើមវាស់ហើយ', 'All set. The device is measuring now') }
const newKey = () => { if (!device.value!.seen || confirm(t('កម្មវិធីចាស់ក្នុងឧបករណ៍នឹងឈប់ផ្ញើទិន្នន័យ។ បន្ត?', 'The program now on the device will stop working. Go on?'))) void act('key', `/${chosen.value}/key`, 'POST') }
const setup = () => { if (confirm(t('ឧបករណ៍នឹងឈប់រក្សាទុកទិន្នន័យ រហូតដល់កំណត់រួច។ បន្ត?', 'The device stops saving readings until this is finished. Go on?'))) void act('setup', `/${chosen.value}/setup`, 'POST') }
const remove = async () => {
  if (busy.value || !confirm(t(`លុប «${device.value!.name}» និងទិន្នន័យទាំងអស់របស់វា?`, `Delete “${device.value!.name}” and all its readings?`))) return
  busy.value = 'remove'
  try {
    await request(`/teacher/sensors/${chosen.value}`, 'DELETE')
    devices.value = devices.value.filter(row => row.id !== chosen.value)
    go(null)
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = '' }
}

const download = () => {
  const url = URL.createObjectURL(new Blob([programs[chosen.value!]], { type: 'text/plain;charset=utf-8' }))
  Object.assign(document.createElement('a'), { href: url, download: 'field-sensor.ino' }).click()
  URL.revokeObjectURL(url)
}
const copied = ref(false)
const copy = async () => {
  try { await navigator.clipboard.writeText(programs[chosen.value!]); copied.value = true; window.setTimeout(() => { copied.value = false }, 2000) } catch { problem.value = t('ចម្លងមិនបាន សូមទាញយកជំនួសវិញ', 'Could not copy. Download it instead') }
}

const { now, again } = usePolling(async () => {
  const id = chosen.value
  if (!id || busy.value) return
  const answer = await request<Answer>(`/teacher/sensors/${id}`)
  if (!busy.value) put(answer.device)
}, () => (device.value?.in_setup ? 4000 : 30000))

const WIRES = computed(() => [
  { name: t('សេនស័រដី', 'Soil probe'), glyph: 'soil', pins: [['VCC', '3V3'], ['GND', 'GND'], ['AOUT', 'GPIO 34']] },
  { name: t('DHT22 (សីតុណ្ហភាព និងសំណើម)', 'DHT22 (temperature and humidity)'), glyph: 'weather', pins: [['VCC', '3V3'], ['GND', 'GND'], ['DATA', 'GPIO 4']] },
])
const states = computed(() => Object.fromEntries(devices.value.map(row => [row.id, row.in_setup ? (row.seen ? t('រង់ចាំកំណត់សេនស័រដី', 'Soil probe not set yet') : t('រង់ចាំការតភ្ជាប់ដំបូង', 'Waiting for the first connection')) : ago(row.at, now.value)])))
</script>

<template>
  <TeacherLayout :title="t('សេនស័រចម្ការ', 'Field Sensors')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-teacher-sensors>
      <header class="flex flex-wrap items-center justify-between gap-4 pb-5">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('chip')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><h1 class="min-w-0 text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('សេនស័រចម្ការ', 'Field sensors') }}</h1></div>
        <button v-if="!device && !adding && devices.length" type="button" :class="primary" data-add @click="go(null, true)"><Plus class="size-4" aria-hidden="true" />{{ t('បន្ថែមឧបករណ៍', 'Add a device') }}</button>
        <button v-else-if="device || adding" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" data-back @click="go(null)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('ឧបករណ៍ទាំងអស់', 'All devices') }}</button>
      </header>
      <p v-if="problem && !device?.in_setup" role="alert" :class="['pb-4 text-[15px] leading-relaxed', bad]" data-problem>{{ problem }}</p><p v-else-if="done" role="status" :class="['pb-4 text-[15px] leading-relaxed', good]" data-done>{{ done }}</p>

      <template v-if="!device && !adding">
        <ul v-if="devices.length" class="divide-y divide-(--d-line) overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)" data-rows>
          <li v-for="row in devices" :key="row.id"><button type="button" class="flex w-full min-w-0 cursor-pointer items-center gap-4 px-5 py-4 text-left hover:bg-(--d-raised)/50" :data-row="row.id" @click="go(row.id)">
            <img :src="glyph('chip')" alt="" width="36" height="36" class="size-9 shrink-0" />
            <span class="min-w-0 flex-1"><span class="block truncate text-[16px] leading-relaxed">{{ row.name }}<span v-if="row.place" class="ml-2 text-[14px] text-(color:--d-muted)">{{ row.place }}</span></span><OnlineMark :online="row.online" :note="states[row.id]" class="max-w-full" /></span>
            <span v-if="!row.in_setup" class="hidden whitespace-nowrap text-[15px] tabular-nums text-(color:--d-muted) md:block">{{ [withUnit(row.soil, '%'), withUnit(row.temperature, '°C'), withUnit(row.humidity, '%')].join(' · ') }}</span>
            <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
          </button></li>
        </ul>
        <div v-else class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-empty><p class="text-lg leading-relaxed">{{ t('មិនទាន់មានឧបករណ៍ទេ', 'No device yet') }}</p><p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ត្រូវការ ESP32 មួយ សេនស័រដី (capacitive) មួយ និង DHT22 មួយ', 'You need an ESP32, a capacitive soil probe and a DHT22') }}</p><button type="button" :class="primary" class="mt-5" data-add @click="go(null, true)"><Plus class="size-4" aria-hidden="true" />{{ t('បន្ថែមឧបករណ៍', 'Add a device') }}</button></div>
      </template>

      <div v-else class="grid items-start gap-5" :class="device && 'xl:grid-cols-[minmax(0,1fr)_340px]'">
        <div v-if="device" class="min-w-0 space-y-5">
          <template v-if="device.in_setup || programs[device.id]">
            <section :class="panel" data-step="wires">
              <h2 :class="heading">{{ t('1. ភ្ជាប់ខ្សែ', '1. Connect the wires') }}</h2>
              <div class="mt-4 grid gap-4 md:grid-cols-2"><div v-for="part in WIRES" :key="part.name" class="min-w-0 rounded-[14px] border border-(--d-line) p-4"><p class="flex min-w-0 items-center gap-2.5 text-[15px] leading-relaxed"><img :src="glyph(part.glyph)" alt="" width="26" height="26" class="size-[26px] shrink-0" /><span class="truncate">{{ part.name }}</span></p><dl class="mt-2 divide-y divide-(--d-line) text-[15px]"><div v-for="[from, to] in part.pins" :key="from" class="flex justify-between gap-4 py-2"><dt class="text-(color:--d-muted)">{{ from }}</dt><dd>ESP32 {{ to }}</dd></div></dl></div></div>
              <p :class="text" class="mt-4">{{ t('ប្រើ 3V3 កុំប្រើ 5V ព្រោះអាចខូចជើង ESP32។ DHT22 ដែលគ្មានបន្ទះត្រូវការ resistor 10 kΩ រវាង DATA និង 3V3។', 'Use 3V3, not 5V, which can damage the ESP32. A bare DHT22 without a board also needs a 10 kΩ resistor between DATA and 3V3.') }}</p>
            </section>
            <section :class="panel" data-step="program">
              <h2 :class="heading">{{ t('2. ដាក់កម្មវិធីចូល ESP32', '2. Put the program on the ESP32') }}</h2>
              <ol class="mt-3 list-decimal space-y-1.5 pl-5" :class="text">
                <li>{{ t('ក្នុង Arduino IDE ដំឡើង Board «esp32» និង Library «DHT sensor library» (Adafruit)', 'In Arduino IDE install the board “esp32” and the library “DHT sensor library” (Adafruit)') }}</li>
                <li>{{ t('បើកកម្មវិធីនេះ ហើយសរសេរឈ្មោះ និងពាក្យសម្ងាត់ Wi-Fi (2.4 GHz)', 'Open this program and write the name and password of your Wi-Fi (2.4 GHz)') }}</li>
                <li>{{ t('ជ្រើស Board «ESP32 Dev Module» រួចចុច Upload', 'Choose the board “ESP32 Dev Module” and press Upload') }}</li>
              </ol>
              <div class="mt-4 flex flex-wrap gap-2.5">
                <template v-if="programs[device.id]"><button type="button" :class="primary" data-download @click="download"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយកកម្មវិធី', 'Download the program') }}</button><button type="button" :class="plain" data-copy @click="copy"><Check v-if="copied" class="size-4" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" />{{ copied ? t('បានចម្លង', 'Copied') : t('ចម្លង', 'Copy') }}</button></template>
                <button v-else type="button" :class="plain" :disabled="!!busy" data-key @click="newKey"><LoaderCircle v-if="busy === 'key'" class="size-4 animate-spin" aria-hidden="true" /><KeyRound v-else class="size-4" aria-hidden="true" />{{ t('យកកម្មវិធីថ្មី', 'Get a new program') }}</button>
              </div>
              <p v-if="programs[device.id]" :class="text" class="mt-3" data-once>{{ t('កម្មវិធីនេះមានសោរបស់ឧបករណ៍ ហើយបង្ហាញតែម្តង។ សូមទាញយកមុនចាកចេញពីទំព័រ ហើយកុំចែករំលែក។', 'It holds the key of this device and is shown only once. Download it before you leave this page and do not share it.') }}</p>
            </section>
          </template>
          <section v-if="device.in_setup" :class="panel" data-step="probe">
            <h2 :class="heading">{{ t('3. កំណត់សេនស័រដី', '3. Set the soil probe') }}</h2>
            <p v-if="!device.fresh" class="mt-3 flex items-center gap-3" :class="text" role="status" data-waiting><LoaderCircle class="size-5 shrink-0 animate-spin text-(color:--d-accent)" aria-hidden="true" />{{ device.seen ? t('រង់ចាំឧបករណ៍ភ្ជាប់ម្តងទៀត…', 'Waiting for the device to connect again…') : t('រង់ចាំឧបករណ៍ភ្ជាប់លើកដំបូង…', 'Waiting for the device to connect for the first time…') }}</p>
            <template v-else>
              <div class="mt-3 flex flex-wrap items-baseline gap-x-8 gap-y-2" data-live><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('តម្លៃសេនស័រដី', 'Soil probe value') }} <b class="ml-1.5 text-[28px] font-light tabular-nums text-(color:--d-ink)" data-raw>{{ device.raw ?? '—' }}</b></p><p class="text-[15px] leading-relaxed text-(color:--d-muted)">DHT22 <b class="ml-1.5 font-normal text-(color:--d-ink)">{{ withUnit(device.temperature, '°C') }} · {{ withUnit(device.humidity, '%') }}</b></p></div>
              <p v-if="device.raw === null" class="mt-1 text-[15px] leading-relaxed" :class="bad">{{ t('រកមិនឃើញសេនស័រដី។ សូមពិនិត្យខ្សែ AOUT ទៅ GPIO 34។', 'No soil probe found. Check the wire from AOUT to GPIO 34.') }}</p>
              <p v-if="device.temperature === null" class="mt-1 text-[15px] leading-relaxed" :class="bad">{{ t('DHT22 មិនឆ្លើយតប។ សូមពិនិត្យខ្សែ DATA ទៅ GPIO 4។', 'The DHT22 does not answer. Check the wire from DATA to GPIO 4.') }}</p>
              <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div v-for="row in [{ key: 'dry' as const, value: device.new_dry, title: t('ស្ងួត', 'Dry'), how: t('ទុកសេនស័រក្នុងខ្យល់ ជូតឲ្យស្ងួត', 'Hold the probe in the air, wiped dry'), button: t('កត់ត្រាតម្លៃស្ងួត', 'Save the dry value') }, { key: 'wet' as const, value: device.new_wet, title: t('សើម', 'Wet'), how: t('ដាក់ក្នុងកែវទឹក ត្រឹមបន្ទាត់លើសេនស័រ', 'Stand it in a glass of water, up to the line on the probe'), button: t('កត់ត្រាតម្លៃសើម', 'Save the wet value') }]" :key="row.key" class="rounded-[14px] border border-(--d-line) p-4">
                  <p class="flex items-center justify-between gap-3 text-[16px] leading-relaxed">{{ row.title }}<span v-if="row.value !== null" class="inline-flex items-center gap-1.5 text-[15px] tabular-nums" :class="good" :data-set="row.key"><Check class="size-4" aria-hidden="true" />{{ row.value }}</span></p><p :class="text">{{ row.how }}</p>
                  <button type="button" :class="plain" class="mt-3 w-full" :disabled="!!busy || device.raw === null" :data-point="row.key" @click="point(row.key)"><LoaderCircle v-if="busy === row.key" class="size-4 animate-spin" aria-hidden="true" />{{ row.button }}</button>
                </div>
              </div>
              <p v-if="problem" role="alert" :class="['mt-3 text-[15px] leading-relaxed', bad]" data-problem>{{ problem }}</p>
              <p :class="text" class="mt-3">{{ t('តម្លៃថ្មីមករៀងរាល់ 10 វិនាទី។ រង់ចាំឲ្យវានឹងសិន មុនចុច។', 'A new value comes every 10 seconds. Wait until it is steady before you press.') }}</p>
            </template>
            <p v-if="problem && !device.fresh" role="alert" :class="['mt-3 text-[15px] leading-relaxed', bad]" data-problem>{{ problem }}</p>
            <button v-if="device.seen" type="button" class="mt-2 min-h-10 cursor-pointer text-[15px] text-(color:--d-muted) underline underline-offset-4 hover:text-(color:--d-ink)" :disabled="!!busy" data-start @click="act('start', `/${device.id}/start`, 'POST')">{{ device.soil_set ? t('រក្សាការកំណត់ចាស់', 'Keep the earlier setting') : t('បន្តដោយមិនប្រើសេនស័រដី', 'Go on without the soil probe') }}</button>
          </section>
          <template v-else>
            <section :class="panel"><div class="mb-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-1"><h2 class="min-w-0 truncate text-[18px] font-medium leading-relaxed">{{ device.name }}<span v-if="device.place" class="ml-2 text-[15px] font-normal text-(color:--d-muted)">{{ device.place }}</span></h2><OnlineMark :online="device.online" :note="ago(device.at, now)" /></div><SensorNow :device="device" /></section>
            <SensorHistory :device="device" base="/teacher/sensors" />
          </template>
        </div>

        <aside class="min-w-0 space-y-5" :class="device ? 'xl:sticky xl:top-[84px]' : 'max-w-xl'">
          <form :class="panel" class="space-y-4" @submit.prevent="device ? save() : create()">
            <h2 :class="heading">{{ device ? t('ការកំណត់', 'Settings') : t('ឧបករណ៍ថ្មី', 'New device') }}</h2>
            <div><label for="sn-name" :class="label">{{ t('ឈ្មោះ', 'Name') }}</label><input id="sn-name" v-model="form.name" required maxlength="80" :placeholder="t('ឧ. ចម្ការបន្លែ', 'e.g. Vegetable plot')" :class="field" /></div>
            <div><label for="sn-place" :class="label">{{ t('ទីតាំង (មិនចាំបាច់)', 'Place (optional)') }}</label><input id="sn-place" v-model="form.place" maxlength="120" :class="field" /></div>
            <div><label for="sn-minutes" :class="label">{{ t('វាស់រៀងរាល់', 'Measure every') }}</label><select id="sn-minutes" v-model="form.minutes" :class="field"><option v-for="n in MINUTES" :key="n" :value="n">{{ t(`${n} នាទី`, `${n} min`) }}</option></select></div>
            <div><label for="sn-low" :class="label">{{ t('ត្រូវស្រោចពេលសំណើមដីក្រោម (%)', 'Needs water when the soil is below (%)') }}</label><input id="sn-low" v-model.number="form.low" type="number" min="1" max="99" inputmode="numeric" :class="field" /></div>
            <button type="submit" :class="primary" class="w-full" :disabled="!!busy || !form.name.trim()" data-save><LoaderCircle v-if="busy === 'create' || busy === 'save'" class="size-4 animate-spin" aria-hidden="true" />{{ device ? t('រក្សាទុក', 'Save') : t('បង្កើត និងយកកម្មវិធី', 'Create and get the program') }}</button>
          </form>
          <div v-if="device" class="grid gap-1 px-2 text-[15px]">
            <button v-if="!device.in_setup" type="button" class="side" :disabled="!!busy" data-setup @click="setup"><RotateCcw class="size-4" aria-hidden="true" />{{ t('កំណត់សេនស័រដីម្តងទៀត', 'Set the soil probe again') }}</button>
            <button v-if="!device.in_setup && !programs[device.id]" type="button" class="side" :disabled="!!busy" data-key @click="newKey"><KeyRound class="size-4" aria-hidden="true" />{{ t('យកកម្មវិធីថ្មី', 'Get a new program') }}</button>
            <button type="button" class="side hover:text-[#c22744]! dark:hover:text-[#ff8b9c]!" :disabled="!!busy" data-delete @click="remove"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុបឧបករណ៍', 'Delete the device') }}</button>
          </div>
        </aside>
      </div>
    </div>
  </TeacherLayout>
</template>

<style scoped>
.side { display: flex; min-height: 40px; cursor: pointer; align-items: center; gap: 10px; color: var(--d-muted); text-align: left; }
.side:hover { color: var(--d-ink); }
</style>
