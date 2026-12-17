<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { LogOut, X } from 'lucide-vue-next'
import IconButton from '@/Components/Student/IconButton.vue'
import SidebarNav from '@/Components/Student/SidebarNav.vue'
import StudentAvatar from '@/Components/Student/StudentAvatar.vue'
import type { NavSection } from '@/Components/Student/studentNav'

// Navy in both themes. A fixed column from 1024px (248px wide, 64px when collapsed); below that, a drawer.
const props = defineProps<{
  sections: NavSection[]
  lang: string
  expanded: Record<string, boolean>
  isDirectActive: (href?: string) => boolean
  isSubActive: (href: string) => boolean
  collapsed: boolean
  drawerOpen: boolean
  student: { name: string; id: string; avatar?: string | null }
}>()

const emit = defineEmits<{
  'update:drawerOpen': [open: boolean]
  go: [href: string]
  toggle: [key: string, event: MouseEvent]
  peek: [href: string]
  peekModule: [key: string]
  logout: []
}>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)
// A constant, because the build would treat a fixed path in the template as an import.
const logoUrl = '/images/logo.png'
const closeDrawer = () => emit('update:drawerOpen', false)

// The drawer takes the focus while it is open and gives it back when it closes.
const drawer = ref<HTMLElement | null>(null)
let returnTo: HTMLElement | null = null
watch(() => props.drawerOpen, async (open) => {
  if (open) {
    returnTo = document.activeElement as HTMLElement | null
    await nextTick()
    drawer.value?.focus()
  } else {
    returnTo?.focus?.()
    returnTo = null
  }
})
const onKeydown = (e: KeyboardEvent) => {
  if (!props.drawerOpen) return
  if (e.key === 'Escape') closeDrawer()
  if (e.key !== 'Tab' || !drawer.value) return
  const stops = Array.from(drawer.value.querySelectorAll<HTMLElement>('a[href], button')).filter(el => el.tabIndex >= 0 && !(el as HTMLButtonElement).disabled)
  const edge = e.shiftKey ? stops[0] : stops[stops.length - 1]
  if (document.activeElement === edge || (e.shiftKey && document.activeElement === drawer.value)) {
    e.preventDefault()
    ;(e.shiftKey ? stops[stops.length - 1] : stops[0])?.focus()
  }
}
onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <aside
    style="view-transition-name: student-sidebar;"
    :class="[
      collapsed ? 'w-sidebar-rail overflow-visible' : 'w-sidebar',
      'ds fixed inset-y-0 left-0 z-50 hidden flex-col border-r border-nav-line bg-nav [--ds-ring:var(--ds-nav-accent)] transition-[width] duration-drawer ease-ui lg:flex',
    ]"
  >
    <Link
      href="/student/dashboard"
      :class="['flex h-topbar shrink-0 items-center gap-3 border-b border-nav-line', collapsed ? 'justify-center' : 'px-5']"
      :aria-label="t('E-LMS និស្សិត', 'E-LMS Student')"
    >
      <img :src="logoUrl" alt="" class="size-8 shrink-0 rounded-full object-cover" />
      <span v-if="!collapsed" class="truncate text-body font-semibold text-nav-ink">{{ t('E-LMS និស្សិត', 'E-LMS Student') }}</span>
    </Link>

    <SidebarNav
      id="desktop"
      :sections="sections"
      :lang="lang"
      :expanded="expanded"
      :collapsed="collapsed"
      :is-direct-active="isDirectActive"
      :is-sub-active="isSubActive"
      @go="emit('go', $event)"
      @toggle="(key, e) => emit('toggle', key, e)"
      @peek="emit('peek', $event)"
      @peek-module="emit('peekModule', $event)"
    />

    <div :class="['mt-auto flex shrink-0 items-center gap-1 border-t border-nav-line p-3', collapsed ? 'flex-col' : '']">
      <Link
        href="/student/profile"
        :title="collapsed ? student.name : t('ព័ត៌មានផ្ទាល់ខ្លួន', 'My profile')"
        :aria-label="t('ព័ត៌មានផ្ទាល់ខ្លួន', 'My profile')"
        :class="['flex min-w-0 items-center gap-3 rounded-control p-1 transition-colors duration-hover ease-ui hover:bg-nav-hover', collapsed ? '' : 'flex-1']"
      >
        <StudentAvatar :src="student.avatar" :name="student.name" class="size-8" />
        <span v-if="!collapsed" class="min-w-0">
          <span class="block truncate text-label text-nav-ink">{{ student.name }}</span>
          <span class="block truncate text-caption text-nav-ink-muted">{{ student.id }}</span>
        </span>
      </Link>
      <IconButton tone="nav" :icon="LogOut" :label="t('ចាកចេញ', 'Log out')" @click="emit('logout')" />
    </div>
  </aside>

  <Transition name="ds-fade">
    <div v-if="drawerOpen" class="fixed inset-0 z-[60] bg-scrim lg:hidden" aria-hidden="true" @click="closeDrawer"></div>
  </Transition>
  <Transition name="ds-drawer">
    <aside
      v-if="drawerOpen"
      ref="drawer"
      role="dialog"
      aria-modal="true"
      tabindex="-1"
      :aria-label="t('ម៉ឺនុយសិស្ស', 'Student menu')"
      class="ds fixed inset-y-0 left-0 z-[60] flex w-72 max-w-[85vw] flex-col bg-nav outline-none [--ds-ring:var(--ds-nav-accent)] lg:hidden"
    >
      <div class="flex h-topbar shrink-0 items-center justify-between gap-3 border-b border-nav-line pl-5 pr-3">
        <Link href="/student/dashboard" class="flex min-w-0 items-center gap-3" @click="closeDrawer">
          <img :src="logoUrl" alt="" class="size-8 shrink-0 rounded-full object-cover" />
          <span class="truncate text-body font-semibold text-nav-ink">{{ t('E-LMS និស្សិត', 'E-LMS Student') }}</span>
        </Link>
        <IconButton tone="nav" :icon="X" :label="t('បិទម៉ឺនុយ', 'Close menu')" @click="closeDrawer" />
      </div>

      <SidebarNav
        id="drawer"
        :sections="sections"
        :lang="lang"
        :expanded="expanded"
        :is-direct-active="isDirectActive"
        :is-sub-active="isSubActive"
        @go="emit('go', $event); closeDrawer()"
        @toggle="(key, e) => emit('toggle', key, e)"
      />

      <div class="flex shrink-0 items-center gap-1 border-t border-nav-line p-3">
        <Link href="/student/profile" class="flex min-w-0 flex-1 items-center gap-3 rounded-control p-1" @click="closeDrawer">
          <StudentAvatar :src="student.avatar" :name="student.name" class="size-8" />
          <span class="min-w-0">
            <span class="block truncate text-label text-nav-ink">{{ student.name }}</span>
            <span class="block truncate text-caption text-nav-ink-muted">{{ student.id }}</span>
          </span>
        </Link>
        <IconButton tone="nav" :icon="LogOut" :label="t('ចាកចេញ', 'Log out')" @click="closeDrawer(); emit('logout')" />
      </div>
    </aside>
  </Transition>
</template>
