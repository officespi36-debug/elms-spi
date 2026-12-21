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
import { NAV_CARET, NAV_GLYPHS, type NavGlyphName } from '@/Components/Student/navGlyphs'
import { NAV_ICON, type NavItem, type NavSection, type NavSubItem } from '@/Components/Student/studentNav'

const props = withDefaults(defineProps<{
  id: 'desktop' | 'drawer'
  sections: NavSection[]
  pinned?: NavItem[]
  lang: string
  expanded: Record<string, boolean>
  isDirectActive: (href?: string) => boolean
  isSubActive: (href: string) => boolean
  collapsed?: boolean
}>(), { pinned: () => [], collapsed: false })

const emit = defineEmits<{
  go: [href: string]
  toggle: [key: string, event: MouseEvent]
  peek: [href: string]
  peekModule: [key: string]
}>()

const past = memory[props.id]
const text = (item: NavItem | NavSubItem) => (props.lang === 'km' ? item.khName : item.name)
const iconOf = (item: NavItem): NavGlyphName => NAV_ICON[item.key] ?? 'squares-four'
// Line icons at rest; the page the student is on (and the section holding it) gets the filled form.
const glyph = (name: NavGlyphName, filled: boolean) => NAV_GLYPHS[name][filled ? 'fill' : 'line']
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
const holdsHere = (item: NavItem) => here.value?.module.key === item.key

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
  from = box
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
    :aria-label="lang === 'km' ? 'ម៉ឺនុយសិស្ស' : 'Student menu'"
    :class="['nav-shell flex min-h-0 flex-1 flex-col', collapsed ? 'is-collapsed' : '', id === 'drawer' ? 'is-drawer' : '', lang === 'km' ? 'is-km' : '']"
  >
    <div ref="nav" :class="['nav-menu min-h-0 flex-1 pt-3 pb-4', collapsed ? 'overflow-visible px-3.5' : 'overflow-y-auto overflow-x-hidden pl-3 pr-2']">
      <div ref="list" class="relative isolate">
        <span ref="marker" class="nav-motion nav-marker" aria-hidden="true"></span>

        <div v-for="(section, sectionIndex) in sections" :key="section.key" class="nav-section">
          <p v-if="!collapsed && sectionIndex > 0" class="nav-label" aria-hidden="true">{{ section.label }}</p>
          <ul role="list" :aria-label="section.label" class="nav-group">
            <li v-for="item in section.items" :key="item.key" :data-module="item.key" class="group/item relative">
              <!-- A page -->
              <Link
                v-if="!item.children?.length"
                :href="item.href!"
                prefetch="hover"
                cache-for="5m"
                :data-row="item.key"
                :aria-label="collapsed ? text(item) : undefined"
                :aria-current="isDirectActive(item.href) ? 'page' : undefined"
                :class="['nav-motion nav-row', rowState(item.key, item)]"
                @pointerenter="emit('peek', item.href!)"
                @click="emit('go', item.href!)"
              >
                <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(iconOf(item), holdsHere(item))" />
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
                  :class="['nav-motion nav-row', rowState(item.key, item), !collapsed && open === item.key ? 'is-open' : '']"
                  @mouseenter="emit('peekModule', item.key)"
                  @click="emit('toggle', item.key, $event)"
                >
                  <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(iconOf(item), holdsHere(item))" />
                  <template v-if="!collapsed">
                    <span class="min-w-0 flex-1 truncate text-left">{{ text(item) }}</span>
                    <svg class="nav-motion nav-caret" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="NAV_CARET" />
                  </template>
                </button>

                <div v-if="!collapsed" :class="['nav-motion nav-fold', open === item.key ? 'is-open' : '']">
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
                          :class="['nav-motion nav-row nav-sub', rowState(`${item.key}/${index}`, item)]"
                          @pointerenter="emit('peek', sub.href)"
                          @click="emit('go', sub.href)"
                        >
                          <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(sub.icon, isSubActive(sub.href))" />
                          <span class="min-w-0 flex-1 truncate">{{ text(sub) }}</span>
                        </Link>
                      </li>
                    </ul>
                  </div>
                </div>
              </template>

              <!-- Narrow menu: the name, and the section's pages, open beside the icon -->
              <div v-if="collapsed" :class="['nav-motion nav-flyout', item.children?.length ? 'has-pages' : '']">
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
                      :class="['nav-motion nav-row nav-sub', isSubActive(sub.href) ? 'is-here is-painted' : '']"
                      @pointerenter="emit('peek', sub.href)"
                      @click="emit('go', sub.href)"
                    >
                      <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(sub.icon, isSubActive(sub.href))" />
                      <span class="min-w-0 flex-1 truncate">{{ text(sub) }}</span>
                    </Link>
                  </li>
                </ul>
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
        <li v-for="item in pinned" :key="item.key" class="group/item relative">
          <Link
            :href="item.href!"
            prefetch="hover"
            cache-for="5m"
            :aria-label="collapsed ? text(item) : undefined"
            :aria-current="isDirectActive(item.href) ? 'page' : undefined"
            :class="['nav-motion nav-row', isDirectActive(item.href) ? 'is-here is-painted' : '']"
            @pointerenter="emit('peek', item.href!)"
            @click="emit('go', item.href!)"
          >
            <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(iconOf(item), isDirectActive(item.href))" />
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
  --sub-text: #aebad8;
  --here-tile: color-mix(in srgb, var(--navy), #8faaff 14%);
  --here-bar: #7ea6ff;
}
/* A 4px scrollbar with its place kept free, so rows never shift when a section opens. */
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

/* The current row: a lifted tile, with a short bar at the menu's edge (on the branch line for a page inside a section). */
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
.nav-row.is-open,
.nav-row.is-trail {
  color: #fff;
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
.nav-row:hover .nav-icon,
.nav-row.is-open .nav-icon {
  color: #e3e9f8;
}
.nav-row.is-trail .nav-icon,
.nav-row.is-here .nav-icon {
  color: #fff;
}
.nav-caret {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
  color: #7686b0;
  transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), color 0.16s ease-out;
}
.nav-row:hover .nav-caret,
.nav-row.is-open .nav-caret,
.nav-row.is-here .nav-caret {
  color: #dfe6f7;
}
.nav-row.is-open .nav-caret {
  transform: rotate(180deg);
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

/* Pages of a section hang from a line under its icon. */
.nav-fold {
  display: grid;
  grid-template-rows: 0fr;
  opacity: 0;
  transition: grid-template-rows 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease-out;
}
.nav-fold.is-open {
  grid-template-rows: 1fr;
  opacity: 1;
}
.nav-branch {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 1px;
  margin: 2px 0 6px 21.5px;
  padding-left: 11px;
  border-left: 1px solid rgb(255 255 255 / 0.1);
}
.nav-sub {
  height: 38px;
  gap: 10px;
  padding: 0 10px;
  border-radius: 9999px;
  color: var(--sub-text);
  font-size: 13.5px;
  font-weight: 400;
}
.nav-sub .nav-icon {
  width: 18px;
  height: 18px;
}

/* Drawer on phones and tablets: taller rows for fingers. */
.is-drawer .nav-row {
  height: 46px;
  font-size: 15px;
}
.is-drawer .nav-sub {
  height: 42px;
  font-size: 14px;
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
  position: absolute;
  top: 5px;
  left: calc(100% + 16px);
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
.nav-flyout.has-pages {
  top: -6px;
  width: 248px;
  padding: 10px 8px 8px;
  border-radius: 14px;
}
.has-pages::before {
  content: '';
  position: absolute;
  inset: 0 100% 0 auto;
  width: 18px;
}
.group\/item:hover > .nav-flyout,
.group\/item:focus-within > .nav-flyout {
  opacity: 1;
  visibility: visible;
  transform: none;
}
.group\/item:hover > .has-pages,
.group\/item:focus-within > .has-pages {
  pointer-events: auto;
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
.has-pages > .nav-flyout-title {
  padding: 0 10px;
}
.nav-flyout .nav-row.is-painted {
  background-color: #2a3f70;
}
/* Both drawers use .dark for their default navy surface. Only the document
   class indicates that the student has actually selected dark mode. */
html.dark .nav-shell {
  --row-text: #dce5f6;
  --sub-text: #bfcee5;
  --accent: #b4c6e8;
  --here-tile: #302e57;
  --here-bar: #baabff;
}
html.dark [data-module="dashboard"] { --accent: #c4b5fd; }
html.dark [data-module="myLearning"] { --accent: #6ee7cc; }
html.dark [data-module="assessment"] { --accent: #a5b4fc; }
html.dark [data-module="skillPractice"] { --accent: #7dd3fc; }
html.dark [data-module="aiLearning"] { --accent: #d8b4fe; }
html.dark [data-module="calendar"] { --accent: #f9a8c9; }
html.dark [data-module="notifications"] { --accent: #fcd483; }
html.dark [data-module="communication"] { --accent: #67e8f9; }
html.dark [data-module="profile"] { --accent: #93c5fd; }

html.dark .nav-marker,
html.dark .nav-row.is-painted {
  background: linear-gradient(105deg, #5943a4, #333360);
  box-shadow: inset 0 0 0 1px #c4b5fd45, 0 5px 16px #070c1e33;
}
html.dark .nav-row:not(.nav-sub) > .nav-icon {
  width: 30px;
  height: 30px;
  padding: 5px;
  margin-inline: -5px;
  border-radius: 10px;
  color: var(--accent);
  background: color-mix(in srgb, var(--accent) 11%, transparent);
}
html.dark .nav-row.is-here > .nav-icon { color: white; }
html.dark .nav-row:not(.is-here):hover,
html.dark .nav-row.is-open:not(.is-here) {
  color: white;
  background-color: color-mix(in srgb, var(--accent) 10%, transparent);
}
html.dark .nav-branch { border-color: color-mix(in srgb, var(--accent) 32%, transparent); }
html.dark .nav-sub:not(.is-here) .nav-icon,
html.dark .nav-row.is-open .nav-caret { color: var(--accent); }
html.dark .nav-label { color: #a6b6d2; }
html.dark .nav-flyout { background-color: #1e293b; }
html.dark .nav-foot { background-color: #ffffff04; }
html.dark .nav-menu { scrollbar-color: #8295bd45 transparent; scrollbar-width: thin; }
</style>
