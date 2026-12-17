<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, BookOpen, Bot, Camera, CirclePlay, LoaderCircle, LogOut, RefreshCw, UserRound, Wifi, WifiOff } from 'lucide-vue-next'
import StudentAvatar from '@/Components/Student/StudentAvatar.vue'
import { useDisclosure } from '@/composables/useDisclosure'

const props = defineProps<{
  lang: string
  student: { name: string; id: string; email?: string; avatar?: string | null }
  courseCount: number
  online: boolean
  refreshing: boolean
  uploading: boolean
}>()
const emit = defineEmits<{ support: []; tutorial: []; refresh: []; photo: []; logout: [] }>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)
const { open, root } = useDisclosure()
const run = (action: 'support' | 'tutorial' | 'photo' | 'logout') => {
  open.value = false
  emit(action as any)
}

const links = computed(() => [
  { href: '/student/profile?tab=personal', icon: UserRound, label: t('ការកំណត់គណនី', 'Profile settings'), count: null },
  { href: '/student/my-courses/enrolled', icon: BookOpen, label: t('វគ្គសិក្សារបស់ខ្ញុំ', 'My courses'), count: props.courseCount },
  { href: '/student/certificates/my-certificates', icon: Award, label: t('វិញ្ញាបនបត្ររបស់ខ្ញុំ', 'My certificates'), count: null },
])

// Connection: times a small request to the server whenever the menu opens or the row is pressed.
const check = ref<{ busy: boolean; ms: number | null; failed: boolean; at: string }>({ busy: false, ms: null, failed: false, at: '' })
const checkConnection = async () => {
  if (check.value.busy || !props.online) return
  check.value.busy = true
  const started = performance.now()
  const ctrl = new AbortController()
  const timer = setTimeout(() => ctrl.abort(), 8000)
  let ok = false
  try {
    ok = (await fetch(`/health?t=${Date.now()}`, { cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: ctrl.signal })).ok
  } catch {}
  clearTimeout(timer)
  check.value = {
    busy: false,
    ms: ok ? Math.round(performance.now() - started) : null,
    failed: !ok,
    at: new Date().toLocaleTimeString('en-GB'),
  }
}
watch([open, () => props.online], () => { if (open.value) checkConnection() })

const connection = computed(() => {
  if (!props.online) return { tone: 'text-danger', text: t('គ្មានអ៊ីនធឺណិត។ ការងារនឹងរក្សាទុកពេលភ្ជាប់វិញ', 'Offline. Your work will sync when you are back') }
  const { busy, ms, failed, at } = check.value
  if (busy && ms === null) return { tone: 'text-ink-muted', text: t('កំពុងពិនិត្យ...', 'Checking...') }
  if (failed) return { tone: 'text-danger', text: t('មិនអាចភ្ជាប់ Server', 'Server unreachable') }
  if (ms === null) return { tone: 'text-ink-muted', text: t('អនឡាញ', 'Online') }
  const speed = ms < 300 ? t('លឿន', 'fast') : ms < 1000 ? t('ធម្មតា', 'normal') : t('យឺត', 'slow')
  return { tone: ms < 1000 ? 'text-ink-muted' : 'text-warning', text: `${ms} ms (${speed}) · ${at}` }
})

const ROW = 'flex w-full items-center gap-3 min-h-control rounded-control px-2 py-1 text-left text-body text-ink transition-colors duration-hover ease-ui hover:bg-fill disabled:text-ink-disabled pointer-coarse:min-h-10 [&>.lucide]:text-ink-soft'
</script>

<template>
  <div ref="root" class="relative">
    <button
      type="button"
      data-topbar="profile"
      :title="student.name"
      :aria-label="t('គណនីរបស់ខ្ញុំ', 'My account')"
      :aria-expanded="open"
      class="ds flex size-control shrink-0 items-center justify-center rounded-full transition-colors duration-hover ease-ui hover:bg-fill pointer-coarse:size-10"
      :class="open ? 'bg-fill' : ''"
      @click="open = !open"
    >
      <StudentAvatar :src="student.avatar" :name="student.name" class="size-8" />
    </button>

    <Transition name="ds-menu">
      <div
        v-if="open"
        class="ds absolute right-0 top-full z-50 mt-2 max-h-[calc(100dvh-72px)] w-72 overflow-y-auto overscroll-contain rounded-card border border-line bg-surface shadow-menu"
      >
        <div class="flex items-center gap-3 border-b border-line p-4">
          <StudentAvatar :src="student.avatar" :name="student.name" class="size-10" />
          <div class="min-w-0">
            <p class="truncate text-body font-semibold">{{ student.name }}</p>
            <p class="truncate text-caption text-ink-muted">{{ student.id }}</p>
            <p v-if="student.email" class="truncate text-caption text-ink-muted">{{ student.email }}</p>
          </div>
        </div>

        <div class="border-b border-line p-2">
          <Link v-for="link in links" :key="link.href" :href="link.href" :class="ROW" @click="open = false">
            <component :is="link.icon" aria-hidden="true" />
            <span class="min-w-0 flex-1 truncate">{{ link.label }}</span>
            <span v-if="link.count !== null" class="text-caption text-ink-muted">{{ link.count }}</span>
          </Link>
          <button type="button" :class="ROW" :disabled="uploading" @click="run('photo')">
            <LoaderCircle v-if="uploading" class="animate-spin" aria-hidden="true" />
            <Camera v-else aria-hidden="true" />
            {{ t('ប្ដូររូបថត', 'Change photo') }}
          </button>
        </div>

        <div class="border-b border-line p-2">
          <button type="button" :class="ROW" @click="run('support')"><Bot aria-hidden="true" />{{ t('ជំនួយ AI', 'AI support') }}</button>
          <button type="button" :class="ROW" @click="run('tutorial')"><CirclePlay aria-hidden="true" />{{ t('ការណែនាំប្រើប្រាស់', 'Tutorial') }}</button>
          <button type="button" data-topbar="refresh" :class="ROW" :disabled="refreshing" @click="emit('refresh')">
            <RefreshCw :class="refreshing ? 'animate-spin' : ''" aria-hidden="true" />
            {{ refreshing ? t('កំពុងផ្ទុក...', 'Refreshing...') : t('ធ្វើបច្ចុប្បន្នភាពទិន្នន័យ', 'Refresh data') }}
          </button>
          <button type="button" data-topbar="connection" :class="[ROW, 'items-start!']" :title="t('ពិនិត្យម្តងទៀត', 'Check again')" @click="checkConnection">
            <component :is="online ? Wifi : WifiOff" class="mt-0.5" aria-hidden="true" />
            <span class="min-w-0">
              <span class="block">{{ t('ការតភ្ជាប់', 'Connection') }}</span>
              <span :class="['block text-caption', connection.tone]" aria-live="polite">{{ connection.text }}</span>
            </span>
          </button>
        </div>

        <div class="p-2">
          <button type="button" :class="[ROW, 'text-danger! hover:bg-danger-soft! [&>.lucide]:text-danger!']" @click="run('logout')"><LogOut aria-hidden="true" />{{ t('ចាកចេញ', 'Log out') }}</button>
        </div>
      </div>
    </Transition>
  </div>
</template>
