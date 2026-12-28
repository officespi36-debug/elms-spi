<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import Overview from './Overview.vue'
import WeeklyProgress from './WeeklyProgress.vue'
import AchievementsBadges from './AchievementsBadges.vue'

const props = defineProps<{
  activeTab?: string
}>()

const currentTab = ref(props.activeTab || 'overview')

onMounted(() => {
  const urlParams = new URLSearchParams(window.location.search)
  const tabParam = urlParams.get('tab')
  if (tabParam && ['overview', 'weekly', 'achievements'].includes(tabParam)) {
    currentTab.value = tabParam
  }
})

watch(() => props.activeTab, (newTab) => {
  if (newTab) currentTab.value = newTab
})
</script>

<template>
  <div>
    <Overview v-if="currentTab === 'overview'" />
    <WeeklyProgress v-else-if="currentTab === 'weekly'" />
    <AchievementsBadges v-else-if="currentTab === 'achievements'" />
    <Overview v-else />
  </div>
</template>
