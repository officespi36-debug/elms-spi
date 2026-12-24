<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

defineProps<{ icon: string; title: string; href?: string; linkLabel?: string }>()
</script>

<template>
  <div class="card-head">
    <img :src="icon" alt="" width="26" height="26" />
    <h2>{{ title }}</h2>
    <Link v-if="href" :href="href" prefetch="hover" cache-for="30s">{{ linkLabel }}</Link>
  </div>
</template>

<style scoped>
.card-head { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
h2 { flex: 1; min-width: 0; font-size: 20px; font-weight: 700; line-height: 1.6; color: var(--ink); }
a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  color: var(--link);
  font-size: 13px;
  font-weight: 600;
  text-decoration: underline !important;
  text-underline-offset: 3px;
}
a:hover { color: var(--ink); }
</style>
