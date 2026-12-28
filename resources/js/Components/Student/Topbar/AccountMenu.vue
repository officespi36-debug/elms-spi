<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Camera, LoaderCircle } from 'lucide-vue-next'

// Who is signed in, the student card and the way out. The pages of the account are in the sidebar only.
const props = defineProps<{ lang: string; name: string; email?: string; code: string; major?: string; photo: string | null; initial: string; uploading: boolean }>()
const emit = defineEmits<{ close: []; photo: []; logout: [] }>()

const km = computed(() => props.lang === 'km')
const row = 'flex min-h-12 w-full items-center gap-3.5 rounded-xl px-3 py-2 text-left text-[15px] leading-relaxed transition-colors hover:bg-slate-100 dark:hover:bg-white/[0.06]'
</script>

<template>
  <section class="max-h-[calc(100dvh-90px)] overflow-y-auto" :aria-label="km ? 'គណនីរបស់ខ្ញុំ' : 'My account'" @click.stop>
    <header class="flex items-center gap-4 border-b border-slate-200 p-5 dark:border-white/[0.08]">
      <button type="button" class="relative size-16 shrink-0 cursor-pointer rounded-full" :disabled="uploading" :title="km ? 'ប្តូររូបថត' : 'Change photo'" :aria-label="km ? 'ប្តូររូបថតគណនី' : 'Change account photo'" @click="emit('photo')">
        <img v-if="photo" :src="photo" alt="" class="size-16 rounded-full object-cover" />
        <span v-else class="grid size-16 place-items-center rounded-full bg-violet-600 text-xl font-medium text-white dark:bg-violet-500">{{ initial }}</span>
        <span class="absolute -bottom-0.5 -right-0.5 grid size-7 place-items-center rounded-full border border-slate-200 bg-white text-slate-700 dark:border-white/20 dark:bg-[#252932] dark:text-white">
          <LoaderCircle v-if="uploading" class="size-3.5 animate-spin" aria-hidden="true" />
          <Camera v-else class="size-3.5" aria-hidden="true" />
        </span>
      </button>
      <div class="min-w-0 flex-1">
        <p class="truncate text-[17px] font-medium leading-relaxed text-slate-900 dark:text-white" :title="name">{{ name }}</p>
        <p v-if="email" class="truncate text-[13px] leading-relaxed text-slate-600 dark:text-slate-300" :title="email">{{ email }}</p>
        <p class="text-[13px] leading-relaxed text-slate-500 dark:text-slate-400"><span class="tabular-nums">{{ code }}</span><template v-if="major && major !== '—'"> · {{ major }}</template></p>
      </div>
    </header>
    <div class="p-2">
      <Link href="/student/profile?tab=id-card" data-account="card" :class="[row, 'text-slate-800 dark:text-slate-100']" @click="emit('close')"><img :src="'/images/glyphs/id-card.svg'" alt="" width="24" height="24" class="size-6 shrink-0" />{{ km ? 'កាតនិស្សិត' : 'Student ID card' }}</Link>
      <button type="button" data-account="logout" :class="[row, 'cursor-pointer text-slate-800 dark:text-slate-100']" @click="emit('logout')"><img :src="'/images/glyphs/sign-out.svg'" alt="" width="24" height="24" class="size-6 shrink-0" />{{ km ? 'ចាកចេញ' : 'Log out' }}</button>
    </div>
  </section>
</template>
