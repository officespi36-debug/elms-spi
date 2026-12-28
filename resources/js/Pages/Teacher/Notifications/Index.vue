<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Bell, ClipboardList, MessageCircleQuestion } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { useTeacherInbox } from '@/composables/useTeacherInbox'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'

const { items, unread, markRead, markAllRead, pendingGrading, pendingQuizzes, pendingPractice, openQuestions } = useTeacherInbox()
const isKm = computed(() => i18n.locale.value === 'km')
</script>

<template>
  <TeacherLayout :title="isKm ? 'ការជូនដំណឹង' : 'Notifications'">
    <div class="space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ isKm ? 'ការជូនដំណឹង' : 'Notifications' }}</h1>
          <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            {{ isKm
              ? `កិច្ចការរង់ចាំដាក់ពិន្ទុ ${pendingGrading + pendingQuizzes + pendingPractice} · សំណួររង់ចាំចម្លើយ ${openQuestions}`
              : `${pendingGrading + pendingQuizzes + pendingPractice} to grade · ${openQuestions} to answer` }}
          </p>
        </div>
        <button
          v-if="unread"
          type="button"
          @click="markAllRead"
          class="h-10 px-4 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors cursor-pointer"
        >{{ isKm ? 'អានទាំងអស់' : 'Mark all read' }}</button>
      </div>

      <ul v-if="items.length" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 divide-y divide-slate-100 dark:divide-slate-800 overflow-hidden">
        <li v-for="item in items" :key="item.id">
          <Link :href="item.link" @click="markRead([item.id])" class="flex items-start gap-4 p-4 sm:p-5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors">
            <img v-if="item.type === 'message' || item.type === 'certificate'" :src="`/images/glyphs/${item.type}.svg`" alt="" class="w-6 h-6 mt-0.5 shrink-0" />
            <component v-else :is="item.type === 'question' ? MessageCircleQuestion : ClipboardList" class="w-5 h-5 mt-0.5 shrink-0 text-blue-600 dark:text-blue-400" aria-hidden="true" />
            <span class="min-w-0 flex-1">
              <span :class="['block text-sm text-slate-900 dark:text-white', item.read ? 'font-normal' : 'font-semibold']">{{ item.title }}</span>
              <span class="block mt-0.5 text-sm text-slate-600 dark:text-slate-300 line-clamp-2">{{ item.desc }}</span>
              <span class="block mt-1 text-xs text-slate-500 dark:text-slate-400">{{ item.time }}</span>
            </span>
            <span v-if="!item.read" class="w-2 h-2 mt-2 rounded-full bg-blue-600 dark:bg-blue-400 shrink-0"></span>
          </Link>
        </li>
      </ul>
      <div v-else class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-6 py-14 text-center">
        <Bell class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ isKm ? 'មិនទាន់មានកិច្ចការ ឬសំណួរដែលរង់ចាំអ្នកទេ' : 'No work or questions are waiting for you' }}</p>
      </div>
    </div>
  </TeacherLayout>
</template>
