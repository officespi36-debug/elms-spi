<script lang="ts">
// Every page mounts its own layout, so the menu remembers where it was: the marker glides from the
// previous page's row, and the open section closes smoothly instead of vanishing.
interface Box { x: number; y: number; w: number; h: number }
interface Memory { box: Box | null; open: string | null; scroll: number }
const memory: Record<string, Memory> = {}
</script>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ChevronDown } from 'lucide-vue-next'
import { navIcon, type NavItem, type NavSection, type NavSubItem } from '@/Components/Student/studentNav'

const props = withDefaults(defineProps<{
  id: 'desktop' | 'drawer'
  sections: NavSection[]
  lang: string
  expanded: Record<string, boolean>
  isDirectActive: (href?: string) => boolean
  isSubActive: (href: string) => boolean
  collapsed?: boolean
}>(), { collapsed: false })

const emit = defineEmits<{
  go: [href: string]
  toggle: [key: string, event: MouseEvent]
  peek: [href: string]
  peekModule: [key: string]
}>()

const past = memory[props.id]
const text = (item: NavItem | NavSubItem) => (props.lang === 'km' ? item.khName : item.name)
const noCache = (href: string) => href.includes('/my-courses/current')

// One section is open at a time. It starts as the last page left it, then moves to this page's section.
const openNow = computed(() => Object.keys(props.expanded).find(key => props.expanded[key]) ?? null)
const open = ref<string | null>(past ? past.open : openNow.value)
watch(openNow, key => { open.value = key })

// The row the student is on: a sub-page when its section is open, otherwise the module itself.
const here = computed(() => {
  for (const section of props.sections) for (const item of section.items) {
    if (!item.children?.length) {
      if (props.isDirectActive(item.href)) return { key: item.key, module: item }
      continue
    }
    const index = item.children.findIndex(sub => props.isSubActive(sub.href))
    if (index >= 0) return { key: !props.collapsed && open.value === item.key ? `${item.key}/${index}` : item.key, module: item }
  }
  return null
})
const rowState = (key: string, item: NavItem) =>
  here.value?.key === key ? 'is-here' : here.value?.module.key === item.key && key === item.key ? 'is-trail' : ''

// ---- The marker: one tile with the accent bar that glides to the current row.
const GLIDE_MS = 240
const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches
const nav = ref<HTMLElement | null>(null)
const list = ref<HTMLElement | null>(null)
const marker = ref<HTMLElement | null>(null)
let box: Box | null = past?.box ?? null
let from: Box | null = null
let progress = 1
let lastFrame = 0
let followUntil = 0
let frame = 0

const draw = (now: number) => {
  cancelAnimationFrame(frame)
  const tile = marker.value
  if (!tile || !list.value) return
  const row = here.value && list.value.querySelector<HTMLElement>(`[data-row="${here.value.key}"]`)
  if (!row || !row.getClientRects().length) {
    tile.style.opacity = '0'
    return
  }
  const a = list.value.getBoundingClientRect()
  const b = row.getBoundingClientRect()
  const to: Box = { x: b.left - a.left, y: b.top - a.top, w: b.width, h: b.height }
  // A slow frame (the new page is still drawing) counts as a short one, so the glide is never skipped.
  progress = from ? Math.min(1, progress + Math.min(Math.max(now - lastFrame, 0), 24) / GLIDE_MS) : 1
  lastFrame = now
  const p = 1 - Math.pow(1 - progress, 4)
  const mix = (key: keyof Box) => (from ? from[key] + (to[key] - from[key]) * p : to[key])
  box = { x: mix('x'), y: mix('y'), w: mix('w'), h: mix('h') }
  tile.style.opacity = '1'
  tile.style.transform = `translate3d(${box.x}px, ${box.y}px, 0)`
  tile.style.width = `${box.w}px`
  tile.style.height = `${box.h}px`
  if (progress === 1) from = null
  if (from || now < followUntil) frame = requestAnimationFrame(draw)
}
const glide = () => {
  from = still() ? null : box
  progress = 0
  lastFrame = performance.now()
  draw(lastFrame)
}
// Rows move while a section opens or the menu narrows; the marker stays on its row.
const follow = () => {
  followUntil = performance.now() + 400
  draw(performance.now())
}

watch(() => here.value?.key, () => nextTick(glide))
watch([open, () => props.collapsed], () => nextTick(follow))

let resize: ResizeObserver | null = null
onMounted(() => {
  if (nav.value && past) nav.value.scrollTop = past.scroll
  glide() // carries on from where the last page left the marker, even halfway
  if (open.value !== openNow.value) requestAnimationFrame(() => { open.value = openNow.value })
  resize = new ResizeObserver(() => draw(performance.now()))
  if (list.value) resize.observe(list.value)
})
onBeforeUnmount(() => {
  cancelAnimationFrame(frame)
  resize?.disconnect()
  if (nav.value?.getClientRects().length) memory[props.id] = { box, open: open.value, scroll: nav.value?.scrollTop ?? 0 }
})
</script>

<template>
  <nav
    ref="nav"
    :aria-label="lang === 'km' ? 'ម៉ឺនុយសិស្ស' : 'Student menu'"
    :class="['nav-menu flex-1 py-3', collapsed ? 'is-collapsed overflow-visible px-3' : 'overflow-y-auto overflow-x-hidden pl-3 pr-2', id === 'drawer' ? 'is-drawer' : '']"
  >
    <div ref="list" class="relative isolate">
      <span
        ref="marker"
        class="nav-marker"
        aria-hidden="true"
      ></span>

      <ul
        v-for="section in sections"
        :key="section.key"
        role="list"
        :aria-label="section.label"
        class="nav-group"
      >
        <li v-for="item in section.items" :key="item.key" class="group/item relative">
          <!-- A page -->
          <Link
            v-if="!item.children?.length"
            :href="item.href!"
            prefetch="hover"
            cache-for="5m"
            :data-row="item.key"
            :aria-label="collapsed ? text(item) : undefined"
            :aria-current="isDirectActive(item.href) ? 'page' : undefined"
            :class="['nav-row', rowState(item.key, item)]"
            @pointerenter="emit('peek', item.href!)"
            @click="emit('go', item.href!)"
          >
            <component :is="navIcon(item)" aria-hidden="true" />
            <template v-if="!collapsed">
              <span class="min-w-0 flex-1 truncate">{{ text(item) }}</span>
              <span v-if="item.badge" class="nav-count">{{ item.badge }}</span>
            </template>
            <span v-else-if="item.badge" class="nav-dot" aria-hidden="true"></span>
          </Link>

          <!-- A section with its own pages -->
          <template v-else>
            <button
              type="button"
              :data-row="item.key"
              :aria-expanded="!collapsed && open === item.key"
              :aria-label="collapsed ? text(item) : undefined"
              :class="['nav-row', rowState(item.key, item), !collapsed && open === item.key ? 'is-open' : '']"
              @mouseenter="emit('peekModule', item.key)"
              @click="emit('toggle', item.key, $event)"
            >
              <component :is="navIcon(item)" aria-hidden="true" />
              <template v-if="!collapsed">
                <span class="min-w-0 flex-1 truncate text-left">{{ text(item) }}</span>
                <ChevronDown class="nav-chevron" aria-hidden="true" />
              </template>
            </button>

            <div v-if="!collapsed" :class="['nav-fold', open === item.key ? 'is-open' : '']">
              <div class="min-h-0 overflow-hidden">
                <ul role="list" :aria-label="text(item)" class="nav-branch">
                  <li v-for="(sub, index) in item.children" :key="index">
                    <Link
                      :href="sub.href"
                      :prefetch="noCache(sub.href) ? false : 'hover'"
                      :cache-for="noCache(sub.href) ? false : '3m'"
                      :tabindex="open === item.key ? undefined : -1"
                      :data-row="`${item.key}/${index}`"
                      :aria-current="isSubActive(sub.href) ? 'page' : undefined"
                      :class="['nav-row nav-sub', rowState(`${item.key}/${index}`, item)]"
                      @pointerenter="emit('peek', sub.href)"
                      @click="emit('go', sub.href)"
                    >
                      <span class="min-w-0 flex-1 truncate">{{ text(sub) }}</span>
                    </Link>
                  </li>
                </ul>
              </div>
            </div>
          </template>

          <!-- Narrow menu: the name, and the section's pages, open beside the icon -->
          <div v-if="collapsed" :class="['nav-flyout', item.children?.length ? 'has-pages' : '']">
            <p class="nav-flyout-title">
              <span class="truncate">{{ text(item) }}</span>
              <span v-if="item.badge" class="nav-count">{{ item.badge }}</span>
            </p>
            <ul v-if="item.children?.length" role="list" :aria-label="text(item)" class="mt-1.5 space-y-0.5">
              <li v-for="(sub, index) in item.children" :key="index">
                <Link
                  :href="sub.href"
                  :prefetch="noCache(sub.href) ? false : 'hover'"
                  :cache-for="noCache(sub.href) ? false : '3m'"
                  :aria-current="isSubActive(sub.href) ? 'page' : undefined"
                  :class="['nav-row nav-sub', isSubActive(sub.href) ? 'is-here is-painted' : '']"
                  @pointerenter="emit('peek', sub.href)"
                  @click="emit('go', sub.href)"
                >
                  <span class="min-w-0 flex-1 truncate">{{ text(sub) }}</span>
                </Link>
              </li>
            </ul>
          </div>
        </li>
      </ul>
    </div>
  </nav>
</template>

<style scoped>
/* A 4px scrollbar with its place kept free, so rows never shift when a section opens. */
.nav-menu:not(.is-collapsed) {
  scrollbar-gutter: stable;
}
.nav-menu::-webkit-scrollbar {
  width: 4px;
}
.nav-menu::-webkit-scrollbar-track {
  background: transparent;
}
.nav-menu::-webkit-scrollbar-thumb {
  border-radius: 4px;
  background: transparent;
}
.nav-menu:hover::-webkit-scrollbar-thumb {
  background: var(--ds-nav-active);
}
@supports not selector(::-webkit-scrollbar) {
  .nav-menu {
    scrollbar-width: thin;
    scrollbar-color: var(--ds-nav-active) transparent;
  }
}

.nav-group {
  display: grid;
  gap: 4px;
}
.nav-group + .nav-group {
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px solid var(--ds-nav-line);
}

.nav-marker {
  position: absolute;
  inset: 0 auto auto 0;
  z-index: 0;
  border-radius: var(--ds-radius-control);
  background-color: var(--ds-nav-active);
  opacity: 0;
  pointer-events: none;
  will-change: transform;
}
.nav-marker::before {
  content: '';
  position: absolute;
  inset: 8px auto 8px 0;
  width: 2px;
  border-radius: 2px;
  background-color: var(--ds-nav-accent);
}

.nav-row {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  width: 100%;
  height: 40px;
  gap: 12px;
  padding: 0 12px;
  border-radius: var(--ds-radius-control);
  color: var(--ds-nav-ink-muted);
  font-size: var(--ds-text-body);
  font-weight: 400;
  line-height: var(--ds-leading);
  user-select: none;
  cursor: pointer;
  transition: color var(--ds-dur-hover) var(--ds-ease), background-color var(--ds-dur-hover) var(--ds-ease);
}
.nav-row:hover {
  color: var(--ds-nav-ink);
  background-color: var(--ds-nav-hover);
}
/* Inside the row: the scroll area would cut an outer ring off. */
.nav-row:focus-visible {
  outline-offset: -2px !important;
}
.nav-row.is-open,
.nav-row.is-trail {
  color: var(--ds-nav-ink);
}
.nav-row.is-here {
  color: var(--ds-nav-ink);
  font-weight: 500;
  background-color: transparent;
}
.nav-row.is-painted {
  background-color: var(--ds-nav-active);
}

.nav-chevron {
  transition: transform var(--ds-dur-menu) var(--ds-ease);
}
.nav-row.is-open .nav-chevron {
  transform: rotate(180deg);
}

.nav-count {
  flex-shrink: 0;
  min-width: 20px;
  height: 20px;
  padding: 0 8px;
  border-radius: 999px;
  background-color: rgb(255 255 255 / 0.1);
  color: var(--ds-nav-ink);
  font-size: var(--ds-text-caption);
  font-weight: 500;
  line-height: 20px;
  text-align: center;
}

/* Pages of a section hang from a line under its icon. */
.nav-fold {
  display: grid;
  grid-template-rows: 0fr;
  opacity: 0;
  transition: grid-template-rows var(--ds-dur-drawer) var(--ds-ease), opacity var(--ds-dur-menu) var(--ds-ease);
}
.nav-fold.is-open {
  grid-template-rows: 1fr;
  opacity: 1;
}
.nav-branch {
  display: grid;
  margin: 4px 0 4px 20px;
  padding-left: 8px;
  border-left: 1px solid var(--ds-nav-line);
}
.nav-sub {
  height: 36px;
}

/* Drawer on phones and tablets: taller rows for fingers. */
.is-drawer .nav-row {
  height: 44px;
}
.is-drawer .nav-sub {
  height: 40px;
}

/* Narrow menu */
.is-collapsed .nav-group > li > .nav-row {
  width: 40px;
  padding: 0;
  justify-content: center;
}
.nav-dot {
  position: absolute;
  top: 8px;
  right: 8px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  box-shadow: 0 0 0 2px var(--ds-nav);
  background-color: var(--ds-nav-accent);
}
.nav-flyout {
  position: absolute;
  top: 4px;
  left: calc(100% + 16px);
  z-index: 50;
  padding: 4px 12px;
  border-radius: var(--ds-radius-control);
  border: 1px solid var(--ds-nav-line);
  background-color: var(--ds-nav);
  box-shadow: var(--ds-shadow-menu);
  white-space: nowrap;
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transition: opacity var(--ds-dur-hover) var(--ds-ease), visibility var(--ds-dur-hover);
}
.nav-flyout.has-pages {
  top: -8px;
  width: 248px;
  padding: 8px;
  border-radius: var(--ds-radius-card);
}
.has-pages::before {
  content: '';
  position: absolute;
  inset: 0 100% 0 auto;
  width: 20px;
}
.group\/item:hover > .nav-flyout,
.group\/item:focus-within > .nav-flyout {
  opacity: 1;
  visibility: visible;
}
.group\/item:hover > .has-pages,
.group\/item:focus-within > .has-pages {
  pointer-events: auto;
}
.nav-flyout-title {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--ds-nav-ink);
  font-size: var(--ds-text-label);
  font-weight: 500;
  line-height: var(--ds-leading);
}
.has-pages > .nav-flyout-title {
  padding: 0 12px;
}
</style>
