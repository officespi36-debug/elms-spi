// Styled hints in place of the browser's own `title` box, for every element that has a title.
// data-tip-note adds a line of explanation under it; a shortcut at the end, "Pause (Space)", becomes a key.
// While the pointer is on an element its title is taken off, so that the browser does not show it too.
const DELAY = 300
const GAP = 12
const KEY = /\s*\((Ctrl\s?\+?\s?\S{1,2}|Esc|Space|[A-Z])\)$/

let started = false
let box: HTMLElement | null = null
let owner: HTMLElement | null = null
let taken: string | null = null
let timer = 0
let closedAt = 0
let shownAt = { x: 0, y: 0 }

const line = (className: string, text: string, tag = 'span') => {
  const el = document.createElement(tag)
  el.className = className
  el.textContent = text
  return el
}

const makeBox = () => {
  const el = document.createElement('div')
  el.id = 'hover-tip'
  el.className = 'hover-tip nav-motion notranslate'
  el.setAttribute('role', 'tooltip')
  // The top layer keeps it above dialogs and the full-screen lesson player.
  el.setAttribute('popover', 'manual')
  document.body.append(el)
  return el
}

const isCut = (el: HTMLElement) => el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1

const hide = () => {
  clearTimeout(timer)
  if (owner && taken !== null && !owner.hasAttribute('title')) owner.setAttribute('title', taken)
  if (owner?.getAttribute('aria-describedby') === 'hover-tip') owner.removeAttribute('aria-describedby')
  owner = null
  taken = null
  if (!box?.classList.contains('is-on')) return
  box.classList.remove('is-on')
  if (box.matches(':popover-open')) box.hidePopover()
  closedAt = Date.now()
}

const show = (el: HTMLElement, text: string) => {
  // An open menu under the button says more than the hint would.
  if (!el.isConnected || !el.matches(':hover, :focus-visible') || el.getAttribute('aria-expanded') === 'true') return
  if (!box?.isConnected) box = makeBox()
  if (typeof box.showPopover !== 'function') return
  const key = text.match(KEY)
  const head = line('hover-tip-title', key ? text.replace(KEY, '') : text)
  if (key) head.append(line('hover-tip-key', key[1], 'kbd'))
  const note = el.dataset.tipNote
  box.replaceChildren(head, ...(note ? [line('hover-tip-note', note)] : []))
  if (!box.matches(':popover-open')) box.showPopover()

  const at = el.getBoundingClientRect()
  shownAt = { x: at.left, y: at.top }
  const { offsetWidth: w, offsetHeight: h } = box
  const middle = at.left + at.width / 2
  const left = Math.max(10, Math.min(middle - w / 2, document.documentElement.clientWidth - w - 10))
  const above = at.bottom + GAP + h > window.innerHeight - 8 && at.top - GAP - h > 8
  box.classList.toggle('is-above', above)
  box.style.left = `${Math.round(left)}px`
  box.style.top = `${Math.round(above ? at.top - GAP - h : at.bottom + GAP)}px`
  box.style.setProperty('--tip-x', `${Math.round(Math.max(18, Math.min(middle - left, w - 18)))}px`)
  el.setAttribute('aria-describedby', 'hover-tip')
  void box.offsetWidth
  box.classList.add('is-on')
}

const enter = (el: HTMLElement, byPointer: boolean) => {
  if (el === owner) return
  hide()
  const text = el.getAttribute('title')?.trim()
  if (!text) return
  // A title that repeats the words on screen only helps when they are cut off.
  if (!el.dataset.tipNote && el.textContent?.trim() === text && !isCut(el)) return
  owner = el
  if (byPointer) {
    taken = el.getAttribute('title')
    el.removeAttribute('title')
  }
  timer = window.setTimeout(() => show(el, text), Date.now() - closedAt < 400 ? 60 : DELAY)
}

// Scrolling only closes a hint whose button moved away; the top bar stays where it is.
const onScroll = () => {
  if (!owner || !box?.classList.contains('is-on')) return
  const at = owner.getBoundingClientRect()
  if (Math.abs(at.left - shownAt.x) + Math.abs(at.top - shownAt.y) > 2) hide()
}

export const startHoverTips = () => {
  if (started || typeof window === 'undefined') return
  started = true
  document.addEventListener('pointerover', (event) => {
    if (event.pointerType !== 'mouse') return
    const target = event.target as Element
    if (owner?.contains(target)) return
    const el = target.closest?.<HTMLElement>('[title]')
    if (el && !(el instanceof HTMLIFrameElement)) enter(el, true)
    else hide()
  }, { passive: true })
  document.documentElement.addEventListener('pointerleave', hide, { passive: true })
  document.addEventListener('focusin', (event) => {
    const el = event.target as HTMLElement
    if (el.matches?.('[title]:focus-visible')) enter(el, false)
  })
  document.addEventListener('focusout', hide)
  document.addEventListener('pointerdown', hide, { passive: true })
  document.addEventListener('keydown', hide)
  // Not inertia:start: that also fires for pages fetched ahead in the background.
  document.addEventListener('inertia:navigate', hide)
  window.addEventListener('scroll', onScroll, { passive: true, capture: true })
}
