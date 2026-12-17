<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ChevronRight, Languages, Menu, Moon, PanelLeftClose, PanelLeftOpen, Search, Sun, WifiOff } from 'lucide-vue-next'
import AccountMenu from '@/Components/Student/AccountMenu.vue'
import IconButton from '@/Components/Student/IconButton.vue'
import NotificationMenu from '@/Components/Student/NotificationMenu.vue'
import type { StudentNotification } from '@/composables/useStudentNotifications'

// Left: menu button and breadcrumb. Middle: search. Right: language, theme, notifications, account.
// Everything else a student can do from here lives in the account menu and the command palette.
const props = defineProps<{
  lang: string
  crumbs: Array<{ label: string; href?: string }>
  collapsed: boolean
  dark: boolean
  online: boolean
  notifications: StudentNotification[]
  unread: number
  student: { name: string; id: string; email?: string; avatar?: string | null }
  courseCount: number
  refreshing: boolean
  uploading: boolean
}>()

const emit = defineEmits<{
  menu: []
  collapse: []
  search: []
  language: []
  theme: [event: MouseEvent]
  readNotification: [id: number]
  readAllNotifications: []
  support: []
  tutorial: []
  refresh: []
  photo: []
  logout: []
}>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)
const shortcut = ref('Ctrl K')
onMounted(() => { if (/Mac|iPhone|iPad/.test(navigator.platform)) shortcut.value = '⌘K' })
</script>

<template>
  <header
    style="view-transition-name: student-topbar;"
    :class="[collapsed ? 'lg:pl-sidebar-rail' : 'lg:pl-sidebar', 'ds sticky top-0 z-40 border-b border-line bg-surface transition-[padding] duration-drawer ease-ui']"
  >
    <div class="flex h-topbar items-center gap-2 px-3 sm:px-4">
      <div class="flex min-w-0 flex-1 basis-0 items-center gap-2">
        <IconButton class="lg:hidden!" data-topbar="menu" :icon="Menu" :label="t('ម៉ឺនុយ', 'Menu')" @click="emit('menu')" />
        <IconButton
          class="hidden! lg:inline-flex!"
          :icon="collapsed ? PanelLeftOpen : PanelLeftClose"
          :label="collapsed ? t('ពង្រីកម៉ឺនុយ', 'Expand sidebar') : t('បង្រួមម៉ឺនុយ', 'Collapse sidebar')"
          @click="emit('collapse')"
        />
        <!-- Narrow screens keep only the current page; its parent returns from 1400px and the full path from 1536px. -->
        <nav :aria-label="t('ទីតាំងទំព័រ', 'Breadcrumb')" class="min-w-0">
          <ol class="flex min-w-0 items-center gap-1 text-body">
            <li
              v-for="(crumb, i) in crumbs"
              :key="i"
              :class="['items-center gap-1', i === crumbs.length - 1 ? 'flex min-w-0' : i === crumbs.length - 2 ? 'hidden shrink-0 min-[1400px]:flex' : 'hidden shrink-0 2xl:flex']"
            >
              <span v-if="i === crumbs.length - 1" class="truncate font-medium text-ink" aria-current="page">{{ crumb.label }}</span>
              <template v-else>
                <Link v-if="crumb.href" :href="crumb.href" class="rounded-control text-ink-muted transition-colors duration-hover ease-ui hover:text-ink">{{ crumb.label }}</Link>
                <span v-else class="text-ink-muted">{{ crumb.label }}</span>
                <ChevronRight class="size-4! text-ink-muted" aria-hidden="true" />
              </template>
            </li>
          </ol>
        </nav>
      </div>

      <button
        type="button"
        data-topbar="search"
        class="hidden h-control w-full max-w-sm items-center gap-2 rounded-control bg-fill px-3 text-left text-ink-soft transition-colors duration-hover ease-ui hover:bg-fill-strong md:flex lg:max-w-xs xl:max-w-sm"
        @click="emit('search')"
      >
        <Search aria-hidden="true" />
        <span class="min-w-0 flex-1 truncate text-body">{{ t('ស្វែងរកវគ្គ មេរៀន ឯកសារ...', 'Search courses, lessons, files...') }}</span>
        <kbd class="font-[inherit] text-caption">{{ shortcut }}</kbd>
      </button>

      <div class="flex flex-1 basis-0 items-center justify-end gap-1">
        <span v-if="!online" role="status" class="mr-1 flex items-center gap-2 whitespace-nowrap text-label text-danger">
          <WifiOff aria-hidden="true" /><span class="max-lg:sr-only">{{ t('គ្មានអ៊ីនធឺណិត', 'Offline') }}</span>
        </span>
        <IconButton class="md:hidden!" :icon="Search" :label="t('ស្វែងរក', 'Search')" @click="emit('search')" />
        <IconButton data-topbar="language" :icon="Languages" :label="t('Switch to English', 'ប្ដូរទៅភាសាខ្មែរ')" @click="emit('language')" />
        <IconButton data-topbar="theme" :icon="dark ? Sun : Moon" :label="dark ? t('ប្ដូរទៅពន្លឺ', 'Switch to light') : t('ប្ដូរទៅងងឹត', 'Switch to dark')" @click="emit('theme', $event)" />
        <NotificationMenu :lang="lang" :items="notifications" :unread="unread" @read="emit('readNotification', $event)" @read-all="emit('readAllNotifications')" />
        <AccountMenu
          class="ml-1"
          :lang="lang"
          :student="student"
          :course-count="courseCount"
          :online="online"
          :refreshing="refreshing"
          :uploading="uploading"
          @support="emit('support')"
          @tutorial="emit('tutorial')"
          @refresh="emit('refresh')"
          @photo="emit('photo')"
          @logout="emit('logout')"
        />
      </div>
    </div>
  </header>
</template>
