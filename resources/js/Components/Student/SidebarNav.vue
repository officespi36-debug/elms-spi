<script lang="ts">
// Every page mounts its own layout, so the menu remembers where it was: the marker glides from the
// previous page's row.
interface Box { x: number; y: number; w: number; h: number }
interface Memory { box: Box | null; scroll: number }
const memory: Record<string, Memory> = {}
</script>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { NAV_GLYPHS, type NavGlyphName } from '@/Components/Student/navGlyphs'
import type { NavItem, NavSection } from '@/Components/Student/studentNav'

const props = withDefaults(defineProps<{
  id: 'desktop' | 'drawer'
  sections: NavSection[]
  pinned?: NavItem[]
  lang: string
  activeKey: string | null
  collapsed?: boolean
}>(), { pinned: () => [], collapsed: false })

const emit = defineEmits<{
  go: [href: string]
  peek: [href: string]
}>()

const past = memory[props.id]
const text = (item: NavItem) => (props.lang === 'km' ? item.khName : item.name)
// Line icons at rest; the page the student is on gets the filled form.
const glyph = (name: NavGlyphName, filled: boolean) => NAV_GLYPHS[name][filled ? 'fill' : 'line']

// Flyout names in the narrow menu are placed on screen, so the scrolling list cannot cut them off.
const placeFlyout = (event: Event) => {
  const row = event.currentTarget as HTMLElement
  const rect = row.getBoundingClientRect()
  row.style.setProperty('--fly-top', `${rect.top + 5}px`)
  row.style.setProperty('--fly-left', `${rect.left + 60}px`)
}

// ---- The marker: one tile with an edge bar that glides to the current row.
const GLIDE_MS = 360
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
  const row = props.activeKey && list.value.querySelector<HTMLElement>(`[data-row="${props.activeKey}"]`)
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
  from = box
  progress = 0
  lastFrame = performance.now()
  draw(lastFrame)
}
// Rows move while the menu narrows; the marker stays on its row.
const follow = () => {
  followUntil = performance.now() + 400
  draw(performance.now())
}

watch(() => props.activeKey, () => nextTick(glide))
watch(() => props.collapsed, () => nextTick(follow))

// Brings the current row into view when the list is longer than the screen.
const revealHere = () => {
  const row = props.activeKey && list.value?.querySelector<HTMLElement>(`[data-row="${props.activeKey}"]`)
  if (!row || !nav.value || !row.getClientRects().length) return
  const a = nav.value.getBoundingClientRect()
  const b = row.getBoundingClientRect()
  if (b.top < a.top) nav.value.scrollTop -= a.top - b.top + 12
  else if (b.bottom > a.bottom) nav.value.scrollTop += b.bottom - a.bottom + 12
}

let resize: ResizeObserver | null = null
onMounted(() => {
  if (nav.value && past) nav.value.scrollTop = past.scroll
  glide() // carries on from where the last page left the marker, even halfway
  revealHere()
  resize = new ResizeObserver(() => draw(performance.now()))
  if (list.value) resize.observe(list.value)
})
onBeforeUnmount(() => {
  cancelAnimationFrame(frame)
  resize?.disconnect()
  if (nav.value?.getClientRects().length) memory[props.id] = { box, scroll: nav.value?.scrollTop ?? 0 }
})
</script>

<template>
  <nav
    :aria-label="lang === 'km' ? 'ម៉ឺនុយសិស្ស' : 'Student menu'"
    :class="['nav-shell flex min-h-0 flex-1 flex-col', collapsed ? 'is-collapsed' : '', id === 'drawer' ? 'is-drawer' : '', lang === 'km' ? 'is-km' : '']"
  >
    <div ref="nav" :class="['nav-menu min-h-0 flex-1 pt-3 pb-4', 'overflow-y-auto overflow-x-hidden', collapsed ? 'px-3.5' : 'pl-3 pr-2']">
      <div ref="list" class="relative isolate">
        <span ref="marker" class="nav-motion nav-marker" aria-hidden="true"></span>

        <div v-for="(section, sectionIndex) in sections" :key="section.key" class="nav-section">
          <p v-if="!collapsed && sectionIndex > 0" class="nav-label" aria-hidden="true">{{ section.label }}</p>
          <ul role="list" :aria-label="section.label" class="nav-group">
            <li v-for="item in section.items" :key="item.key" :data-module="item.key" class="group/item relative" @pointerenter="placeFlyout" @focusin="placeFlyout">
              <Link
                :href="item.href"
                prefetch="hover"
                cache-for="5m"
                :data-row="item.key"
                :aria-label="collapsed ? text(item) : undefined"
                :aria-current="activeKey === item.key ? 'page' : undefined"
                :class="['nav-motion nav-row', activeKey === item.key ? 'is-here' : '']"
                @pointerenter="emit('peek', item.href)"
                @click="emit('go', item.href)"
              >
                <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(item.icon, activeKey === item.key)" />
                <template v-if="!collapsed">
                  <span class="min-w-0 flex-1 truncate">{{ text(item) }}</span>
                  <span v-if="item.badge" class="nav-count">{{ item.badge }}</span>
                </template>
                <span v-else-if="item.badge" class="nav-dot" aria-hidden="true"></span>
              </Link>

              <!-- Narrow menu: the name opens beside the icon -->
              <div v-if="collapsed" class="nav-motion nav-flyout">
                <p class="nav-flyout-title">
                  <span class="truncate">{{ text(item) }}</span>
                  <span v-if="item.badge" class="nav-count">{{ item.badge }}</span>
                </p>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Always in reach at the bottom, whatever the list above is scrolled to -->
    <div v-if="pinned.length || $slots.foot" :class="['nav-foot', collapsed ? 'px-3.5' : 'px-3']">
      <slot name="foot" />
      <ul v-if="pinned.length" role="list" class="nav-group">
        <li v-for="item in pinned" :key="item.key" :data-module="item.key" class="group/item relative" @pointerenter="placeFlyout" @focusin="placeFlyout">
          <Link
            :href="item.href"
            prefetch="hover"
            cache-for="5m"
            :aria-label="collapsed ? text(item) : undefined"
            :aria-current="activeKey === item.key ? 'page' : undefined"
            :class="['nav-motion nav-row', activeKey === item.key ? 'is-here is-painted' : '']"
            @pointerenter="emit('peek', item.href)"
            @click="emit('go', item.href)"
          >
            <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(item.icon, activeKey === item.key)" />
            <span v-if="!collapsed" class="min-w-0 flex-1 truncate">{{ text(item) }}</span>
          </Link>
          <div v-if="collapsed" class="nav-motion nav-flyout">
            <p class="nav-flyout-title"><span class="truncate">{{ text(item) }}</span></p>
          </div>
        </li>
      </ul>
    </div>
  </nav>
</template>

<style scoped>
/* One quiet palette: pale steel at rest, white where the student is, one blue for the edge bar. */
.nav-shell {
  --navy: var(--student-nav, #132247);
  --row-text: #c4cee6;
  --row-icon: #8c9cc6;
  --here-tile: color-mix(in srgb, var(--navy), #8faaff 14%);
  --here-bar: #7ea6ff;
}
/* A 4px scrollbar with its place kept free, so rows never shift. */
.nav-shell:not(.is-collapsed) > .nav-menu {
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
  background: rgb(160 178 220 / 0.32);
}
@supports not selector(::-webkit-scrollbar) {
  .nav-menu {
    scrollbar-width: thin;
    scrollbar-color: rgb(160 178 220 / 0.32) transparent;
  }
}

.nav-foot {
  flex-shrink: 0;
  padding-block: 10px;
  border-top: 1px solid rgb(255 255 255 / 0.07);
}

/* The narrow menu scrolls without a scrollbar, which would push the icons aside. */
.is-collapsed > .nav-menu {
  scrollbar-width: none;
}
.is-collapsed > .nav-menu::-webkit-scrollbar {
  display: none;
}

/* Groups: a small heading in the wide menu, a hairline in the narrow one. */
.nav-group {
  display: grid;
  gap: 2px;
}
.nav-label {
  margin: 20px 0 6px;
  padding: 0 12px;
  color: #9aabce;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.07em;
  line-height: 1.5;
  text-transform: uppercase;
  user-select: none;
}
.is-km .nav-label {
  font-size: 12px;
  letter-spacing: 0;
}
.is-collapsed .nav-section + .nav-section {
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid rgb(255 255 255 / 0.08);
}

/* The current row: a lifted tile, with a short bar at the menu's edge. */
.nav-marker {
  position: absolute;
  inset: 0 auto auto 0;
  z-index: 0;
  border-radius: 9999px;
  background-color: var(--here-tile);
  box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.06), 0 6px 16px -12px rgb(0 0 0 / 0.65);
  opacity: 0;
  pointer-events: none;
  will-change: transform;
}
.nav-marker::before,
.nav-foot .is-painted::before {
  content: '';
  position: absolute;
  top: 50%;
  left: -12px;
  width: 3px;
  height: 20px;
  margin-top: -10px;
  border-radius: 3px;
  background-color: var(--here-bar);
}
.is-collapsed .nav-marker::before,
.is-collapsed .nav-foot .is-painted::before {
  left: -14px;
}

/* Rows. They step up with attention: resting, pointed at, open, here. */
.nav-row {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  width: 100%;
  height: 42px;
  gap: 12px;
  padding: 0 12px;
  border-radius: 9999px;
  color: var(--row-text);
  font-size: 14px;
  font-weight: 500;
  line-height: 1.6;
  user-select: none;
  cursor: pointer;
  transition: color 0.16s ease-out, background-color 0.16s ease-out;
}
.nav-row:hover {
  color: #fff;
  background-color: rgb(255 255 255 / 0.05);
}
.nav-row:focus-visible {
  outline: 2px solid rgb(126 166 255 / 0.7) !important;
  outline-offset: -2px !important;
}
.nav-row.is-here {
  color: #fff;
  font-weight: 600;
  background-color: transparent;
}
.nav-row.is-painted {
  background-color: var(--here-tile);
  box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.05);
}

.nav-icon {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  color: var(--row-icon);
  transition: color 0.16s ease-out;
}
.nav-row:hover .nav-icon {
  color: #e3e9f8;
}
.nav-row.is-here .nav-icon {
  color: #fff;
}
.nav-count {
  flex-shrink: 0;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 10px;
  background-color: #e5484d;
  color: #fff;
  font-size: 11.5px;
  font-weight: 600;
  line-height: 20px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}

/* Drawer on phones and tablets: taller rows for fingers. */
.is-drawer .nav-row {
  height: 46px;
  font-size: 15px;
}
/* Narrow menu */
.is-collapsed .nav-group > li > .nav-row {
  width: 44px;
  height: 44px;
  padding: 0;
  justify-content: center;
}
.nav-dot {
  position: absolute;
  top: 9px;
  right: 9px;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  border: 2px solid var(--navy);
  background-color: #e5484d;
}
.nav-flyout {
  position: fixed;
  top: var(--fly-top, 0);
  left: var(--fly-left, 72px);
  z-index: 50;
  padding: 5px 12px;
  border-radius: 14px;
  border: 1px solid rgb(255 255 255 / 0.1);
  background-color: #1b2c57;
  box-shadow: 0 14px 34px -12px rgb(3 8 24 / 0.7);
  white-space: nowrap;
  opacity: 0;
  visibility: hidden;
  transform: translateX(-4px);
  pointer-events: none;
  transition: opacity 0.16s ease-out, transform 0.16s ease-out, visibility 0.16s;
}
.group\/item:hover > .nav-flyout,
.group\/item:focus-within > .nav-flyout {
  opacity: 1;
  visibility: visible;
  transform: none;
}
.nav-flyout-title {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #fff;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.7;
}
/* Both drawers use .dark for their default navy surface. Only the document
   class indicates that the student has actually selected dark mode. */
html.dark .nav-shell {
  --row-text: #dce5f6;
  --accent: #b4c6e8;
  --here-tile: #302e57;
  --here-bar: #baabff;
}
html.dark [data-module="dashboard"] { --accent: #c4b5fd; }
html.dark [data-module="explore"] { --accent: #6ee7cc; }
html.dark [data-module="myCourses"] { --accent: #6ee7cc; }
html.dark [data-module="progress"] { --accent: #6ee7cc; }
html.dark [data-module="assignments"] { --accent: #a5b4fc; }
html.dark [data-module="quizzes"] { --accent: #a5b4fc; }
html.dark [data-module="results"] { --accent: #a5b4fc; }
html.dark [data-module="skillPractice"] { --accent: #7dd3fc; }
html.dark [data-module="aiAssistant"] { --accent: #d8b4fe; }
html.dark [data-module="aiRecommendations"] { --accent: #d8b4fe; }
html.dark [data-module="calendar"] { --accent: #f9a8c9; }
html.dark [data-module="notifications"] { --accent: #fcd483; }
html.dark [data-module="communication"] { --accent: #67e8f9; }
html.dark [data-module="resources"] { --accent: #6ee7cc; }
html.dark [data-module="attendance"] { --accent: #a5b4fc; }
html.dark [data-module="profile"] { --accent: #93c5fd; }

html.dark .nav-marker,
html.dark .nav-row.is-painted {
  background: linear-gradient(105deg, #5943a4, #333360);
  box-shadow: inset 0 0 0 1px #c4b5fd45, 0 5px 16px #070c1e33;
}
html.dark .nav-row > .nav-icon {
  width: 30px;
  height: 30px;
  padding: 5px;
  margin-inline: -5px;
  border-radius: 10px;
  color: var(--accent);
  background: color-mix(in srgb, var(--accent) 11%, transparent);
}
html.dark .nav-row.is-here > .nav-icon { color: white; }
html.dark .nav-row:not(.is-here):hover {
  color: white;
  background-color: color-mix(in srgb, var(--accent) 10%, transparent);
}
html.dark .nav-label { color: #a6b6d2; }
html.dark .nav-flyout { background-color: #1e293b; }
html.dark .nav-foot { background-color: #ffffff04; }
html.dark .nav-menu { scrollbar-color: #8295bd45 transparent; scrollbar-width: thin; }
</style>
