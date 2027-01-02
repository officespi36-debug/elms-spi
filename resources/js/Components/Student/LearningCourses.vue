<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import CourseMark from './CourseMark.vue'
import { learningCourses, loadLearningCourses } from './learningFull'

// The courses not finished yet, started or not, under the learning menu: one click opens the next lesson.
defineProps<{ lang: string }>()
defineEmits<{ go: [href: string] }>()
const page = usePage<any>()
const openId = computed(() => Number(page.url.match(/^\/student\/(?:my-courses|courses|learn)\/(\d+)/)?.[1] || 0))
onMounted(() => { void loadLearningCourses(Number(page.props.auth?.user?.id || 0)) })
</script>

<template>
  <section v-if="learningCourses.length" class="mt-4 border-t border-(color:--d-line) pt-4" aria-labelledby="studying-title" data-studying>
    <h2 id="studying-title" class="mb-1 px-3 text-sm font-medium leading-relaxed text-(color:--d-muted)">{{ lang === 'km' ? 'វគ្គមិនទាន់រៀនចប់' : 'Courses to finish' }}</h2>
    <ul class="space-y-0.5">
      <li v-for="c in learningCourses" :key="c.id">
        <Link :href="c.href" prefetch="hover" cache-for="30s" :title="lang === 'km' ? c.titleKh : c.title" class="nav-motion flex min-h-11 items-center gap-3 rounded-full px-3 text-[15px] leading-relaxed transition-colors hover:bg-(--d-raised)" :class="openId === c.id ? 'font-medium text-(color:--d-accent)' : 'text-(color:--d-ink)'" @click="$emit('go', c.href)">
          <CourseMark :title="c.title" :major="c.major" class="size-5 shrink-0" />
          <span class="min-w-0 flex-1 truncate">{{ lang === 'km' ? c.titleKh : c.title }}</span>
          <span class="shrink-0 text-[13px] tabular-nums text-(color:--d-muted)" :aria-label="lang === 'km' ? `${c.done} នៃ ${c.total} មេរៀន` : `${c.done} of ${c.total} lessons`">{{ c.done }}/{{ c.total }}</span>
        </Link>
      </li>
    </ul>
  </section>
</template>
