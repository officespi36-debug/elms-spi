<script lang="ts">
// Every page mounts its own layout, so the menu remembers where it was: the marker glides from the
// previous page's row, and the open section closes smoothly instead of vanishing.
interface Box { x: number; y: number; w: number; h: number }
interface Memory { box: Box | null; open: string | null; scroll: number }
const memory: Record<string, Memory> = {}
</script>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import NavIcon from '@/Components/Student/NavIcon.vue'
import { NAV_CARET, NAV_GLYPHS, type NavGlyphName } from '@/Components/Student/navGlyphs'
import type { NavItem, NavPage } from '@/Components/Student/studentNav'

const props = withDefaults(defineProps<{
  id: 'desktop' | 'drawer' | 'learning'
  items: NavItem[]
  lang: string
  activeKey: string | null
  collapsed?: boolean
  label?: string
  // Long names take two lines instead of being cut.
  roomy?: boolean
  // Gradient pictures instead of one-colour glyphs; every row key needs one in navPictures.
  colourful?: boolean
  // Sections that lead to a menu of their own: one click opens it, so they never unfold here.
  direct?: string[]
}>(), { collapsed: false })

const emit = defineEmits<{
  go: [href: string]
  peek: [href: string]
  peekSection: [hrefs: string[]]
  logout: []
  section: [key: string]
}>()

const past = memory[props.id]
const text = (item: NavItem | NavPage) => (props.lang === 'km' ? item.khName : item.name)
const logoutText = computed(() => (props.lang === 'km' ? 'ចាកចេញ' : 'Log out'))
// Line icons at rest; the page the student is on (and the section holding it) gets the filled form.
const glyph = (name: NavGlyphName, filled: boolean) => NAV_GLYPHS[name][filled ? 'fill' : 'line']
// The scrolling list, and the rows kept in reach at the bottom.
const zones = computed(() => [
  { key: 'menu', foot: false, items: props.items.filter(item => !item.pinned) },
  { key: 'foot', foot: true, items: props.items.filter(item => item.pinned) },
].filter(zone => props.id !== 'learning' || zone.items.length))

// The menu row that is, or holds, the page the student is on.
const holder = computed(() => props.items.find(item => item.key === props.activeKey || item.children?.some(page => page.key === props.activeKey)) ?? null)
const isDirect = (item: NavItem) => !!props.direct?.includes(item.key)
const holderSection = computed(() => (holder.value?.children && !isDirect(holder.value) ? holder.value.key : null))

// One section is open at a time. It starts as the last page left it, then moves to this page's section.
const open = ref<string | null>(past ? past.open : holderSection.value)
watch(() => props.activeKey, () => { open.value = holderSection.value })
const peekSection = (item: NavItem) => emit('peekSection', item.children!.filter(page => !page.nested).map(page => page.href))
const toggle = (item: NavItem) => {
  if (props.collapsed) return // the narrow menu shows the pages beside the icon
  open.value = open.value === item.key ? null : item.key
  if (open.value) peekSection(item)
}

// Arrow keys walk the rows in view (Home and End jump); right and left open and close a section.
const shell = shallowRef<HTMLElement | null>(null)
const sectionId = (key: string) => `${props.id}-nav-${key}`
const onKeydown = (event: KeyboardEvent) => {
  if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return
  const row = (event.target as HTMLElement).closest<HTMLElement>('[data-row]')
  if (!row || !shell.value) return
  const rows = [...shell.value.querySelectorAll<HTMLElement>('[data-row]')]
    .filter(el => !el.closest('[inert]') && getComputedStyle(el).visibility === 'visible')
  const at = rows.indexOf(row)
  const section = row.closest<HTMLElement>('[data-module]')?.dataset.module
  const item = props.items.find(entry => entry.key === section && entry.children && !isDirect(entry))
  const head = item ? rows.find(el => el.dataset.row === item.key) : undefined
  let target: HTMLElement | undefined
  if (event.key === 'ArrowDown') target = rows[(at + 1) % rows.length]
  else if (event.key === 'ArrowUp') target = rows[(at - 1 + rows.length) % rows.length]
  else if (event.key === 'Home') target = rows[0]
  else if (event.key === 'End') target = rows[rows.length - 1]
  else if (event.key === 'ArrowRight' && item && row === head) {
    if (!props.collapsed && open.value !== item.key) toggle(item)
    else target = rows[at + 1]
  } else if ((event.key === 'ArrowLeft' || (event.key === 'Escape' && props.id === 'desktop')) && item) {
    if (!props.collapsed && open.value === item.key) open.value = null
    target = head
  } else return
  event.preventDefault()
  target?.focus()
}

// The highlighted row: the page when its section is open, otherwise the section itself.
const hereKey = computed(() => {
  if (!holder.value) return null
  return !props.collapsed && open.value === holder.value.key ? props.activeKey : holder.value.key
})
const holdsHere = (item: NavItem) => holder.value?.key === item.key
const rowState = (key: string, foot: boolean) =>
  hereKey.value === key ? (foot ? 'is-here is-painted' : 'is-here') : holder.value?.key === key ? 'is-trail' : ''

// ---- The marker: one tile with an edge bar that glides to the current row.
const GLIDE_MS = 360
const nav = shallowRef<HTMLElement | null>(null)
const list = shallowRef<HTMLElement | null>(null)
const marker = shallowRef<HTMLElement | null>(null)
const setNav = (el: unknown, foot: boolean) => { if (!foot) nav.value = el as HTMLElement | null }
const setList = (el: unknown, foot: boolean) => { if (!foot) list.value = el as HTMLElement | null }
const setMarker = (el: unknown) => { marker.value = el as HTMLElement | null }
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
  const row = hereKey.value && list.value.querySelector<HTMLElement>(`[data-row="${hereKey.value}"]`)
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

watch(hereKey, () => nextTick(glide))
watch([open, () => props.collapsed], () => nextTick(follow))

let resize: ResizeObserver | null = null
onMounted(() => {
  if (nav.value && past) nav.value.scrollTop = past.scroll
  glide() // carries on from where the last page left the marker, even halfway
  if (open.value !== holderSection.value) requestAnimationFrame(() => { open.value = holderSection.value })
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
    ref="shell"
    @keydown="onKeydown"
    :aria-label="label ?? (lang === 'km' ? 'ម៉ឺនុយសិស្ស' : 'Student menu')"
    :class="['nav-shell flex min-h-0 flex-1 flex-col', collapsed ? 'is-collapsed' : '', id === 'drawer' ? 'is-drawer' : '', lang === 'km' ? 'is-km' : '', roomy && !collapsed ? 'is-roomy' : '']"
  >
    <div
      v-for="zone in zones"
      :key="zone.key"
      :ref="el => setNav(el, zone.foot)"
      :class="zone.foot
        ? ['nav-foot', collapsed ? 'px-3.5' : 'px-3']
        : ['nav-menu min-h-0 flex-1 pt-3 pb-4', collapsed ? 'overflow-visible px-3.5' : 'overflow-y-auto overflow-x-hidden pl-3 pr-2']"
    >
      <slot v-if="zone.foot" name="foot" />
      <div :ref="el => setList(el, zone.foot)" class="relative isolate">
        <span v-if="!zone.foot" :ref="setMarker" class="nav-motion nav-marker" aria-hidden="true"></span>

        <ul role="list" class="nav-group">
          <li v-for="item in zone.items" :key="item.key" :data-module="item.key" class="group/item relative">
            <!-- A page -->
            <Link
              v-if="!item.children"
              :href="item.href!"
              prefetch="hover"
              cache-for="10m"
              :data-row="item.key"
              :aria-label="collapsed ? text(item) : undefined"
              :aria-current="activeKey === item.key ? 'page' : undefined"
              :class="['nav-motion nav-row', rowState(item.key, zone.foot)]"
              @pointerenter="emit('peek', item.href!)"
              @click="emit('go', item.href!)"
            >
              <NavIcon v-if="colourful" :name="item.key" class="nav-motion nav-icon" />
              <svg v-else class="nav-motion nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(item.icon, holdsHere(item))" />
              <template v-if="!collapsed">
                <span class="min-w-0 flex-1 truncate"><span class="nav-motion nav-name">{{ text(item) }}</span></span>
                <span v-if="item.badge" class="nav-count">{{ item.badge }}</span>
              </template>
              <span v-else-if="item.badge" class="nav-dot" aria-hidden="true"></span>
            </Link>

            <!-- A section with a menu of its own -->
            <button
              v-else-if="isDirect(item)"
              type="button"
              :data-row="item.key"
              :aria-label="collapsed ? text(item) : undefined"
              :aria-current="holdsHere(item) ? 'true' : undefined"
              :class="['nav-motion nav-row', rowState(item.key, zone.foot)]"
              @mouseenter="peekSection(item)"
              @click="emit('section', item.key)"
            >
              <NavIcon v-if="colourful" :name="item.key" class="nav-motion nav-icon" />
              <svg v-else class="nav-motion nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(item.icon, holdsHere(item))" />
              <template v-if="!collapsed">
                <span class="min-w-0 flex-1 truncate text-left"><span class="nav-motion nav-name">{{ text(item) }}</span></span>
                <span v-if="item.badge" class="nav-count">{{ item.badge }}</span>
                <svg class="nav-motion nav-caret nav-go" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false"><path d="M221.66,133.66l-72,72a8,8,0,0,1-11.32-11.32L196.69,136H40a8,8,0,0,1,0-16H196.69L138.34,61.66a8,8,0,0,1,11.32-11.32l72,72A8,8,0,0,1,221.66,133.66Z" /></svg>
              </template>
              <span v-else-if="item.badge" class="nav-dot" aria-hidden="true"></span>
            </button>

            <!-- A section with its own pages -->
            <template v-else>
              <button
                type="button"
                :data-row="item.key"
                :aria-expanded="collapsed ? undefined : open === item.key"
                :aria-controls="collapsed ? undefined : sectionId(item.key)"
                :aria-label="collapsed ? text(item) : undefined"
                :class="['nav-motion nav-row', rowState(item.key, zone.foot), !collapsed && open === item.key ? 'is-open' : '']"
                @mouseenter="peekSection(item)"
                @click="toggle(item)"
              >
                <NavIcon v-if="colourful" :name="item.key" class="nav-motion nav-icon" />
                <svg v-else class="nav-motion nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(item.icon, holdsHere(item))" />
                <template v-if="!collapsed">
                  <span class="min-w-0 flex-1 truncate text-left"><span class="nav-motion nav-name">{{ text(item) }}</span></span>
                  <span v-if="item.badge && open !== item.key" class="nav-count">{{ item.badge }}</span>
                  <svg class="nav-motion nav-caret" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="NAV_CARET" />
                </template>
                <span v-else-if="item.badge" class="nav-dot" aria-hidden="true"></span>
              </button>

              <div v-if="!collapsed" :id="sectionId(item.key)" :inert="open !== item.key" :class="['nav-motion nav-fold', open === item.key ? 'is-open' : '']">
                <div class="min-h-0 overflow-hidden">
                  <ul role="list" :aria-label="text(item)" class="nav-branch">
                    <li v-for="page in item.children" :key="page.key">
                      <Link
                        :href="page.href"
                        prefetch="hover"
                        cache-for="10m"
                        :data-row="page.key"
                        :aria-current="activeKey === page.key ? 'page' : undefined"
                        :class="['nav-motion nav-row nav-sub', page.nested ? 'nav-nested' : '', rowState(page.key, zone.foot)]"
                        @pointerenter="emit('peek', page.href)"
                        @click="emit('go', page.href)"
                      >
                        <img v-if="page.image" :src="page.image" alt="" class="nav-motion nav-icon" />
<NavIcon v-else-if="colourful" :name="page.key" class="nav-motion nav-icon" />
                        <svg v-else class="nav-motion nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(page.icon, activeKey === page.key)" />
                        <span class="min-w-0 flex-1 truncate"><span class="nav-motion nav-name">{{ text(page) }}</span></span>
                        <span v-if="page.badge" class="nav-count">{{ page.badge }}</span>
                      </Link>
                    </li>
                  </ul>
                </div>
              </div>
            </template>

            <!-- Narrow menu: the name, and the section's pages, open beside the icon -->
            <div v-if="collapsed" :class="['nav-motion nav-flyout', item.children && !isDirect(item) ? 'has-pages' : '']">
              <p class="nav-flyout-title"><span class="truncate">{{ text(item) }}</span></p>
              <ul v-if="item.children && !isDirect(item)" role="list" :aria-label="text(item)" class="mt-1.5 space-y-0.5">
                <li v-for="page in item.children" :key="page.key">
                  <Link
                    :href="page.href"
                    prefetch="hover"
                    cache-for="10m"
                    :data-row="page.key"
                    :aria-current="activeKey === page.key ? 'page' : undefined"
                    :class="['nav-motion nav-row nav-sub', page.nested ? 'nav-nested' : '', activeKey === page.key ? 'is-here is-painted' : '']"
                    @pointerenter="emit('peek', page.href)"
                    @click="emit('go', page.href)"
                  >
                    <img v-if="page.image" :src="page.image" alt="" class="nav-motion nav-icon" />
<NavIcon v-else-if="colourful" :name="page.key" class="nav-motion nav-icon" />
                    <svg v-else class="nav-motion nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="glyph(page.icon, activeKey === page.key)" />
                    <span class="min-w-0 flex-1 truncate"><span class="nav-motion nav-name">{{ text(page) }}</span></span>
                    <span v-if="page.badge" class="nav-count">{{ page.badge }}</span>
                  </Link>
                </li>
              </ul>
            </div>
          </li>

          <li v-if="zone.foot && !colourful" class="group/item relative">
            <button
              type="button"
              data-row="logout"
              aria-haspopup="dialog"
              :aria-label="collapsed ? logoutText : undefined"
              class="nav-motion nav-row nav-logout"
              @click="emit('logout')"
            >
              <svg class="nav-motion nav-icon" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false" v-html="NAV_GLYPHS['sign-out'].line" />
              <span v-if="!collapsed" class="min-w-0 flex-1 truncate text-left"><span class="nav-motion nav-name">{{ logoutText }}</span></span>
            </button>
            <div v-if="collapsed" class="nav-motion nav-flyout">
              <p class="nav-flyout-title"><span class="truncate">{{ logoutText }}</span></p>
            </div>
          </li>
        </ul>
      </div>
      <slot v-if="!zone.foot" name="more" />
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
  --thumb: rgb(160 178 220 / 0.32);
}
/* A 4px scrollbar with its place kept free, so rows never shift when a section opens and line up
   with the rows at the foot. Any scrollbar-color, inherited too, makes Chrome draw its 15px one. */
.nav-menu {
  scrollbar-color: auto;
  scrollbar-width: auto;
}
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
  background: var(--thumb);
}
@supports not selector(::-webkit-scrollbar) {
  .nav-menu {
    scrollbar-width: thin;
    scrollbar-color: var(--thumb) transparent;
  }
}

.nav-foot {
  flex-shrink: 0;
  padding-block: 10px;
  border-top: 1px solid rgb(255 255 255 / 0.07);
}

.nav-group {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 2px;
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

/* Pointed at, a name gets a line that runs in from the left and fades out, like a lamp passing under it. */
.nav-row > .truncate {
  padding-block: 8px;
  margin-block: -8px;
}
.nav-name {
  --line: var(--d-accent, #ff6b45);
  padding-bottom: 7px; /* clear of the Khmer letters written below the line */
  background: linear-gradient(90deg, var(--line), color-mix(in srgb, var(--line) 55%, #ffd2ad) 45%, transparent) 0 100% / 0 2px no-repeat;
  transition: background-size 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}
.nav-row:focus-visible .nav-name {
  background-size: 100% 2px;
}
.nav-logout .nav-name {
  --line: currentColor;
}
.nav-row > .nav-icon {
  transition: color 0.16s ease-out, transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}
@media (hover: hover) {
  .nav-row:hover .nav-name {
    background-size: 100% 2px;
  }
  .nav-row:hover > .nav-icon {
    transform: scale(1.1);
  }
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
.nav-go {
  width: 16px;
  height: 16px;
}
@media (hover: hover) {
  .nav-row:hover .nav-go {
    transform: translateX(3px);
  }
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
  gap: 8px;
  padding: 0 4px 0 10px;
  border-radius: 9999px;
  color: var(--sub-text);
  font-size: 13.5px;
  font-weight: 400;
}
/* English names run longer; AI Study Recommendations has to fit, also in bold. */
.nav-shell:not(.is-km, .is-drawer) .nav-sub {
  font-size: 13px;
  letter-spacing: -0.01em;
}
/* With a count beside it, a long English name takes two lines. */
.nav-shell:not(.is-km) .nav-row:has(> .nav-count) > .truncate {
  white-space: normal;
  line-height: 1.25;
}
/* The admin names are longer still, in both languages; the row grows with them. */
.nav-shell.is-roomy .nav-row {
  height: auto;
  min-height: 42px;
  padding-block: 4px;
  border-radius: 21px;
}
.nav-shell.is-roomy .nav-sub {
  min-height: 38px;
}
.nav-shell.is-roomy.is-drawer .nav-row {
  min-height: 46px;
}
.nav-shell.is-roomy .nav-row > .truncate {
  overflow: visible;
  white-space: normal;
  line-height: 1.3;
}
.nav-shell.is-roomy.is-km .nav-row > .truncate {
  line-height: 1.55;
}
.nav-sub .nav-icon {
  width: 18px;
  height: 18px;
}

/* Pages under another page (the majors of the practice hub) sit one step further in. */
.nav-sub.nav-nested {
  height: 34px;
  padding-left: 30px;
}
.nav-nested .nav-icon {
  width: 16px;
  height: 16px;
}

/* Drawer on phones and tablets: taller rows for fingers. */
.is-drawer .nav-row {
  height: 46px;
  font-size: 15px;
}
.is-drawer .nav-sub,
.is-drawer .nav-nested {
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
/* At the foot the pages open upwards, so they stay on screen. */
.nav-foot .nav-flyout.has-pages {
  top: auto;
  bottom: -6px;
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
.nav-foot .nav-flyout .is-painted::before {
  content: none;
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
html.dark [data-module="academic"] { --accent: #f9a8c9; }
html.dark [data-module="resources"] { --accent: #fcd34d; }
html.dark [data-module="virtualLab"] { --accent: #7dd3fc; }
html.dark [data-module="smartAi"] { --accent: #d8b4fe; }
html.dark [data-module="achievements"] { --accent: #fdba74; }
html.dark [data-module="communication"] { --accent: #67e8f9; }
html.dark [data-module="account"] { --accent: #93c5fd; }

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
html.dark .nav-flyout { background-color: #1e293b; }
html.dark .nav-foot { background-color: #ffffff04; }
html.dark .nav-shell { --thumb: #8295bd45; }

/* Log out looks like any other row until it is pointed at. */
.nav-row.nav-logout:is(:hover, :focus-visible),
.nav-row.nav-logout:is(:hover, :focus-visible) > .nav-icon {
  color: #c81e3a !important;
}
.nav-row.nav-logout:hover {
  background-color: #fff1f2 !important;
}
html.dark .nav-row.nav-logout:is(:hover, :focus-visible),
html.dark .nav-row.nav-logout:is(:hover, :focus-visible) > .nav-icon {
  color: #fda4af !important;
}
html.dark .nav-row.nav-logout:hover {
  background-color: rgb(244 63 94 / 0.14) !important;
}
/* A phone on its side is too short for a fixed foot: the whole drawer menu scrolls instead. */
@media (max-height: 560px) {
  .nav-shell.is-drawer {
    overflow-y: auto;
  }
  .nav-shell.is-drawer > .nav-menu {
    flex: none;
    overflow: visible;
  }
}
</style>
