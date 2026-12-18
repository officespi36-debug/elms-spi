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
  /** A button row above the pinned items (the AI Tutor quick chat), styled like the links */
  action?: { label: string; glyph: NavGlyphName } | null
}>(), { pinned: () => [], collapsed: false, action: null })

const emit = defineEmits<{
  go: [href: string]
  toggle: [key: string, event: MouseEvent]
  peek: [href: string]
  peekModule: [key: string]
  action: []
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
    <div v-if="pinned.length || action || $slots.foot" :class="['nav-foot', collapsed ? 'px-3.5' : 'px-3']">
      <slot name="foot" />
      <ul v-if="pinned.length || action" role="list" class="nav-group">
        <li v-if="action" class="group/item relative">
          <button
            type="button"
            :aria-label="collapsed ? action.label : undefined"
            class="nav-motion nav-row text-left"
            @click="emit('action')"
          >
            <svg class="nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(action.glyph, false)" />
            <span v-if="!collapsed" class="min-w-0 flex-1 truncate">{{ action.label }}</span>
          </button>
          <div v-if="collapsed" class="nav-motion nav-flyout">
            <p class="nav-flyout-title"><span class="truncate">{{ action.label }}</span></p>
          </div>
        </li>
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
/* Colours come from the design tokens, so the menu is light in Light Mode and navy in Dark Mode.
   The current page: a primary tint with a short primary bar at the menu's edge. */
.nav-shell {
  --row-text: var(--ds-text-secondary);
  --row-icon: var(--ds-text-muted);
  --sub-text: var(--ds-text-secondary);
  --here-tile: var(--ds-primary-soft);
  --here-bar: var(--ds-primary);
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
  background: var(--ds-scrollbar);
}
@supports not selector(::-webkit-scrollbar) {
  .nav-menu {
    scrollbar-width: thin;
    scrollbar-color: var(--ds-scrollbar) transparent;
  }
}

.nav-foot {
  flex-shrink: 0;
  padding-block: 10px;
  border-top: 1px solid var(--ds-border);
}

/* Groups: a small heading in the wide menu, a hairline in the narrow one. */
.nav-group {
  display: grid;
  gap: 2px;
}
.nav-label {
  margin: 20px 0 6px;
  padding: 0 12px;
  color: var(--ds-text-muted);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.6;
  user-select: none;
}
.is-collapsed .nav-section + .nav-section {
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid var(--ds-border);
}

/* The current row: a tinted tile, with a short bar at the menu's edge. */
.nav-marker {
  position: absolute;
  inset: 0 auto auto 0;
  z-index: 0;
  border-radius: 8px;
  background-color: var(--here-tile);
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
  border-radius: 0 3px 3px 0;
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
  height: 40px;
  gap: 12px;
  padding: 0 12px;
  border-radius: 8px;
  color: var(--row-text);
  font-size: 14px;
  font-weight: 500;
  line-height: 1.6;
  user-select: none;
  cursor: pointer;
}
.nav-row:hover {
  color: var(--ds-text);
  background-color: var(--ds-hover);
}
.nav-row:focus-visible {
  outline: 2px solid var(--ds-focus) !important;
  outline-offset: -2px !important;
}
.nav-row.is-open,
.nav-row.is-trail {
  color: var(--ds-text);
}
.nav-row.is-here {
  color: var(--ds-primary);
  font-weight: 600;
  background-color: transparent;
}
.nav-row.is-painted {
  background-color: var(--here-tile);
}

.nav-icon {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  color: var(--row-icon);
}
.nav-row:hover .nav-icon,
.nav-row.is-open .nav-icon,
.nav-row.is-trail .nav-icon {
  color: var(--ds-text);
}
.nav-row.is-here .nav-icon {
  color: var(--ds-primary);
}
.nav-caret {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
  color: var(--ds-text-muted);
  transition: transform 0.2s cubic-bezier(0.2, 0, 0, 1);
}
.nav-row:hover .nav-caret,
.nav-row.is-open .nav-caret,
.nav-row.is-here .nav-caret {
  color: var(--ds-text);
}
.nav-row.is-open .nav-caret {
  transform: rotate(180deg);
}

.nav-count {
  flex-shrink: 0;
  min-width: 22px;
  height: 22px;
  padding: 0 6px;
  border-radius: 11px;
  background-color: var(--ds-danger);
  color: var(--ds-on-primary);
  font-size: 13px;
  font-weight: 600;
  line-height: 22px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}

/* Pages of a section hang from a line under its icon. */
.nav-fold {
  display: grid;
  grid-template-rows: 0fr;
  opacity: 0;
  transition: grid-template-rows 0.2s cubic-bezier(0.2, 0, 0, 1), opacity 0.2s ease-out;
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
  border-left: 1px solid var(--ds-border);
}
.nav-sub {
  height: 38px;
  gap: 10px;
  padding: 0 10px;
  color: var(--sub-text);
  font-size: 14px;
  font-weight: 400;
}
.nav-sub .nav-icon {
  width: 18px;
  height: 18px;
}

/* Drawer on phones and tablets: taller rows for fingers. */
.is-drawer .nav-row {
  height: 46px;
  font-size: 16px;
}
.is-drawer .nav-sub {
  height: 44px;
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
  border: 2px solid var(--ds-sidebar);
  background-color: var(--ds-danger);
}
/* Tooltip (and the section's pages) beside an icon in the narrow menu */
.nav-flyout {
  position: absolute;
  top: 5px;
  left: calc(100% + 16px);
  z-index: 50;
  padding: 5px 12px;
  border-radius: 8px;
  border: 1px solid var(--ds-border);
  background-color: var(--ds-surface);
  box-shadow: var(--ds-shadow-overlay);
  white-space: nowrap;
  opacity: 0;
  visibility: hidden;
  transform: translateX(-4px);
  pointer-events: none;
  transition: opacity 0.15s ease-out, transform 0.15s ease-out, visibility 0.15s;
}
.nav-flyout.has-pages {
  top: -6px;
  width: 248px;
  padding: 10px 8px 8px;
  border-radius: 12px;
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
  color: var(--ds-text);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.7;
}
.has-pages > .nav-flyout-title {
  padding: 0 10px;
}
.nav-flyout .nav-row.is-painted {
  background-color: var(--here-tile);
}
</style>
