<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import AskQuestion from './AskQuestion.vue'
import MyQuestions from './MyQuestions.vue'
import CourseDiscussions from './CourseDiscussions.vue'
import CourseFaq from './CourseFaq.vue'
import SupportTicket from './SupportTicket.vue'

const props = defineProps<{
  activeTab?: string
  courses?: Array<{ id: number; title: string; title_kh?: string | null; code?: string | null }>
  counts?: Record<string, number>
  questions?: any[]
  threads?: any[]
  faqs?: any[]
  tickets?: any[]
  summary?: any
  filters?: any
  currentUser?: any
}>()

const tabs = ['ask', 'my-questions', 'course-discussions', 'discussions', 'faq', 'tickets']

const normalize = (tab?: string | null) => (tab === 'discussions' ? 'course-discussions' : (tab || 'ask'))

const currentTab = ref(normalize(props.activeTab))

onMounted(() => {
  const tabParam = new URLSearchParams(window.location.search).get('tab')
  if (tabParam && tabs.includes(tabParam)) {
    currentTab.value = normalize(tabParam)
  }
})

watch(() => props.activeTab, (newTab) => {
  if (newTab) currentTab.value = normalize(newTab)
})
</script>

<template>
  <div>
    <AskQuestion
      v-if="currentTab === 'ask'"
      :courses="courses"
      :counts="counts"
    />
    <MyQuestions
      v-else-if="currentTab === 'my-questions'"
      :questions="questions"
      :summary="summary"
      :filters="filters"
      :courses="courses"
      :counts="counts"
    />
    <CourseDiscussions
      v-else-if="currentTab === 'course-discussions' || currentTab === 'discussions'"
      :threads="threads"
      :summary="summary"
      :filters="filters"
      :courses="courses"
      :current-user="currentUser"
      :counts="counts"
    />
    <CourseFaq
      v-else-if="currentTab === 'faq'"
      :faqs="faqs"
      :filters="filters"
      :courses="courses"
      :counts="counts"
    />
    <SupportTicket
      v-else-if="currentTab === 'tickets'"
      :tickets="tickets"
      :summary="summary"
      :filters="filters"
      :counts="counts"
    />
    <AskQuestion v-else :courses="courses" :counts="counts" />
  </div>
</template>
