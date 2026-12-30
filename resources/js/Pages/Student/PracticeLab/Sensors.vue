<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, FlaskConical } from 'lucide-vue-next'
import OnlineMark from '@/Components/Sensors/OnlineMark.vue'
import SensorHistory from '@/Components/Sensors/SensorHistory.vue'
import SensorNow from '@/Components/Sensors/SensorNow.vue'
import { ago, type Device } from '@/Components/Sensors/sensors'
import { usePolling } from '@/Components/Sensors/usePolling'
import { panel } from '@/Components/Student/Lab/Tools/ui'
import { glyph, t } from '@/Components/Student/Lab/work'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { labRequest } from '@/lab/api'

const props = defineProps<{ devices: Device[] }>()
const devices = ref(props.devices)
const asked = Number(new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search).get('sensor'))
const chosen = ref(props.devices.some(row => row.id === asked) ? asked : (props.devices.find(row => row.online) ?? props.devices[0])?.id)
const device = computed(() => devices.value.find(row => row.id === chosen.value) ?? devices.value[0])
const choose = (id: number) => {
  chosen.value = id
  const url = new URL(window.location.href)
  url.searchParams.set('sensor', String(id))
  window.history.replaceState(window.history.state, '', url)
}
const { now } = usePolling(async () => { devices.value = (await labRequest<{ devices: Device[] }>('/sensors/now')).devices }, () => 30000)
</script>

<template>
  <StudentLayout :title="t('សេនស័រចម្ការ', 'Field Sensors')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-sensors>
      <header class="pb-6 pt-1">
        <Link href="/student/practice-lab/agronomy" class="inline-flex min-h-10 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('កសិកម្ម', 'Agriculture') }}</Link>
        <div class="mt-1 flex min-w-0 items-center gap-4"><img :src="glyph('chip')" alt="" width="48" height="48" class="size-11 shrink-0 sm:size-12" /><h1 class="min-w-0 text-[24px] font-light leading-[1.5] sm:text-[32px]">{{ t('សេនស័រចម្ការ', 'Field Sensors') }}</h1></div>
      </header>

      <div v-if="device" class="space-y-4">
        <div v-if="devices.length > 1" role="group" :aria-label="t('ជ្រើសចម្ការ', 'Choose a field')" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <button v-for="row in devices" :key="row.id" type="button" :aria-pressed="row.id === device.id" :data-device="row.id" class="min-w-0 cursor-pointer rounded-[22px] border bg-(--d-panel) px-4 py-3 text-left" :class="row.id === device.id ? 'border-(--d-accent)' : 'border-(--d-line) hover:border-(--d-line-strong)'" @click="choose(row.id)"><span class="block truncate text-[15px] leading-relaxed">{{ row.name }}</span><OnlineMark :online="row.online" /></button>
        </div>
        <section :class="panel">
          <div class="mb-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-1"><h2 class="min-w-0 truncate text-[18px] font-medium leading-relaxed">{{ device.name }}<span v-if="device.place" class="ml-2 text-[15px] font-normal text-(color:--d-muted)">{{ device.place }}</span></h2><OnlineMark :online="device.online" :note="ago(device.at, now)" /></div>
          <SensorNow :device="device" />
        </section>
        <SensorHistory :device="device" base="/student/practice-lab/sensors"><Link :href="`/student/practice-lab/tools/AG-L03?sensor=${device.id}`" class="dash-solid h-11 px-6 text-sm max-sm:w-full sm:ml-auto" data-use><FlaskConical class="size-4" aria-hidden="true" />{{ t('ប្រើក្នុងលំហាត់', 'Use in a lab') }}</Link></SensorHistory>
      </div>
      <div v-else class="rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-empty>
        <img :src="glyph('chip')" alt="" width="64" height="64" class="mx-auto size-16" />
        <p class="mt-4 text-lg leading-relaxed">{{ t('មិនទាន់មានសេនស័រនៅចម្ការទេ', 'No field sensor yet') }}</p>
        <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ទិន្នន័យនឹងបង្ហាញនៅទីនេះ ពេលគ្រូភ្ជាប់ឧបករណ៍រួច', 'Readings appear here once a teacher has connected a device') }}</p>
      </div>
    </div>
  </StudentLayout>
</template>
