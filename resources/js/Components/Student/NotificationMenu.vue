<script setup lang="ts">
import { computed, ref, type Component } from 'vue'
import { router } from '@inertiajs/vue3'
import { Bell, BookOpen, Bot, ClipboardCheck, MessagesSquare } from 'lucide-vue-next'
import AppButton from '@/Components/Student/AppButton.vue'
import IconButton from '@/Components/Student/IconButton.vue'
import StateMessage from '@/Components/Student/StateMessage.vue'
import { useDisclosure } from '@/composables/useDisclosure'
import { playNotificationSound } from '@/composables/useTheme'
import type { StudentNotification } from '@/composables/useStudentNotifications'

const props = defineProps<{ lang: string; items: StudentNotification[]; unread: number }>()
const emit = defineEmits<{ read: [id: number]; readAll: [] }>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)
const { open, root } = useDisclosure()
const tab = ref<'all' | 'unread'>('all')
const shown = computed(() => (tab.value === 'unread' ? props.items.filter(n => !n.read) : props.items))

const tabs = computed(() => [
  { key: 'all' as const, label: t('ទាំងអស់', 'All'), count: props.items.length },
  { key: 'unread' as const, label: t('មិនទាន់អាន', 'Unread'), count: props.unread },
])

const ICONS: Record<string, Component> = { ai: Bot, lesson: BookOpen, quiz: ClipboardCheck, discussion: MessagesSquare }

const toggle = () => {
  playNotificationSound()
  open.value = !open.value
}
const openItem = (item: StudentNotification) => {
  emit('read', item.id)
  open.value = false
  if (item.link) router.visit(item.link)
}
</script>

<template>
  <div ref="root" class="relative">
    <IconButton
      data-topbar="notifications"
      :icon="Bell"
      :label="unread ? t(`ការជូនដំណឹង (មិនទាន់អាន ${unread})`, `Notifications (${unread} unread)`) : t('ការជូនដំណឹង', 'Notifications')"
      :dot="unread > 0"
      :active="open"
      :aria-expanded="open"
      @click="toggle"
    />
    <Transition name="ds-menu">
      <div
        v-if="open"
        data-topbar="notifications-panel"
        class="ds fixed inset-x-3 top-topbar z-50 mt-1 overflow-hidden rounded-card border border-line bg-surface shadow-menu sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-96"
      >
        <div class="flex items-center justify-between gap-3 px-4 pt-2">
          <h2 class="text-body font-semibold">{{ t('ការជូនដំណឹង', 'Notifications') }}</h2>
          <AppButton variant="ghost" class="-mr-2" :disabled="!unread" @click="emit('readAll')">{{ t('អានទាំងអស់', 'Mark all read') }}</AppButton>
        </div>

        <div class="flex gap-4 border-b border-line px-4">
          <button
            v-for="option in tabs"
            :key="option.key"
            type="button"
            :aria-pressed="tab === option.key"
            :class="['-mb-px flex h-control items-center gap-2 border-b-2 text-label transition-colors duration-hover ease-ui', tab === option.key ? 'border-accent text-ink' : 'border-transparent text-ink-muted hover:text-ink']"
            @click="tab = option.key"
          >
            {{ option.label }} <span class="text-ink-muted">{{ option.count }}</span>
          </button>
        </div>

        <ul v-if="shown.length" class="max-h-96 divide-y divide-line overflow-y-auto overscroll-contain">
          <li v-for="item in shown" :key="item.id">
            <button
              type="button"
              class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors duration-hover ease-ui hover:bg-hover focus-visible:-outline-offset-2!"
              @click="openItem(item)"
            >
              <span class="flex size-tile shrink-0 items-center justify-center rounded-control bg-fill text-ink-soft">
                <component :is="ICONS[item.type] ?? Bell" aria-hidden="true" />
              </span>
              <span class="min-w-0 flex-1">
                <span class="flex items-baseline justify-between gap-3">
                  <span :class="['truncate text-label', item.read ? 'font-normal text-ink-muted' : 'text-ink']">{{ t(item.title_km, item.title_en) }}</span>
                  <span class="shrink-0 text-caption text-ink-muted">{{ t(item.time_km, item.time_en) }}</span>
                </span>
                <span class="line-clamp-2 text-caption text-ink-muted">{{ t(item.desc_km, item.desc_en) }}</span>
              </span>
              <span v-if="!item.read" class="mt-2 size-2 shrink-0 rounded-full bg-accent">
                <span class="sr-only">{{ t('មិនទាន់អាន', 'Unread') }}</span>
              </span>
            </button>
          </li>
        </ul>
        <StateMessage v-else :icon="Bell" :text="tab === 'unread' ? t('អ្នកបានអានទាំងអស់ហើយ', 'You have read everything') : t('មិនទាន់មានការជូនដំណឹងទេ', 'No notifications yet')" />

        <div class="flex justify-center border-t border-line p-1">
          <AppButton variant="ghost" class="w-full" href="/student/notifications">{{ t('មើលការជូនដំណឹងទាំងអស់', 'View all notifications') }}</AppButton>
        </div>
      </div>
    </Transition>
  </div>
</template>
