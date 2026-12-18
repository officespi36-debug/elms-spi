import { ref } from 'vue'

// Theme: the student picks Light, Dark or System (the default). The choice is kept in
// localStorage 'theme'. The inline script in app.blade.php applies the same rules before
// first paint, so there is no flash; keep the two in step.
export type ThemePreference = 'light' | 'dark' | 'system'

export const isDark = ref(false)
export const themePreference = ref<ThemePreference>('system')

// Canvas and top-bar colours for the browser chrome (meta theme-color) and the first paint.
// Mirrors of --ds-bg / --ds-surface in resources/css/tokens.css.
const CHROME = {
  light: { bg: '#f5f7fb', bar: '#ffffff' },
  dark: { bg: '#0b1224', bar: '#131c33' },
}

const systemQuery = () =>
  typeof window !== 'undefined' && window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null

export function readThemePreference(): ThemePreference {
  try {
    const stored = localStorage.getItem('theme')
    return stored === 'light' || stored === 'dark' ? stored : 'system'
  } catch {
    return 'system'
  }
}

/** true when the stored choice (or the OS, under System) asks for dark. */
export function resolveDark(pref: ThemePreference = readThemePreference()): boolean {
  if (pref === 'system') return !!systemQuery()?.matches
  return pref === 'dark'
}

function applyDark(dark: boolean) {
  isDark.value = dark
  const root = document.documentElement
  root.classList.toggle('dark', dark)
  root.style.colorScheme = dark ? 'dark' : 'light'
  root.style.backgroundColor = dark ? CHROME.dark.bg : CHROME.light.bg
  const color = dark ? CHROME.dark.bar : CHROME.light.bar
  document.querySelectorAll('meta[name="theme-color"]').forEach((m) => m.setAttribute('content', color))
  window.dispatchEvent(new CustomEvent('theme-changed', { detail: { isDark: dark } }))
}

let systemListening = false
function listenToSystem() {
  const q = systemQuery()
  if (!q || systemListening) return
  systemListening = true
  q.addEventListener('change', () => {
    if (themePreference.value === 'system') applyDark(q.matches)
  })
}

export function setThemePreference(pref: ThemePreference) {
  themePreference.value = pref
  try {
    localStorage.setItem('theme', pref)
  } catch {}
  applyDark(resolveDark(pref))
}

export function initTheme() {
  if (typeof window === 'undefined') return
  try {
    // One-time move to the new default: earlier versions wrote 'light' for everyone (v2),
    // which was not the student's own choice. From v3 on, an unset theme means System.
    if (localStorage.getItem('elms_theme_v3') !== '1') {
      localStorage.setItem('elms_theme_v3', '1')
      localStorage.setItem('elms_theme_v2', '1')
      localStorage.setItem('theme', 'system')
    }
  } catch {}
  themePreference.value = readThemePreference()
  applyDark(resolveDark(themePreference.value))
  listenToSystem()
}

export function playThemeSound(nextIsDark: boolean) {
  // Disabled as per user requirement: sound only on notification bell
  return
}

export function playNotificationSound() {
  if (typeof window === 'undefined') return
  try {
    const AudioCtx = window.AudioContext || (window as any).webkitAudioContext
    if (!AudioCtx) return
    const ctx = new AudioCtx()
    if (ctx.state === 'suspended') {
      ctx.resume()
    }
    const now = ctx.currentTime

    // Dual chime tones (crystal clear notification bell)
    const osc1 = ctx.createOscillator()
    const gain1 = ctx.createGain()
    osc1.connect(gain1)
    gain1.connect(ctx.destination)
    osc1.type = 'sine'
    osc1.frequency.setValueAtTime(880, now)
    osc1.frequency.exponentialRampToValueAtTime(1760, now + 0.1)
    gain1.gain.setValueAtTime(0.32, now)
    gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.25)
    osc1.start(now)
    osc1.stop(now + 0.25)

    const osc2 = ctx.createOscillator()
    const gain2 = ctx.createGain()
    osc2.connect(gain2)
    gain2.connect(ctx.destination)
    osc2.type = 'sine'
    osc2.frequency.setValueAtTime(1318.5, now + 0.03)
    gain2.gain.setValueAtTime(0.25, now + 0.03)
    gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.28)
    osc2.start(now + 0.03)
    osc2.stop(now + 0.28)
  } catch (e) {}
}

export function playClickSound() {
  // Disabled as per user requirement: sound only on notification bell
  return
}

export function useTheme() {
  // Ensure theme is properly synced when composable is used
  if (typeof window !== 'undefined' && typeof document !== 'undefined') {
    try {
      const hasDark = document.documentElement.classList.contains('dark')
      if (hasDark !== isDark.value) {
        isDark.value = hasDark
      }
    } catch (e) {}
  }

  const toggleTheme = (event?: MouseEvent) => {
    const nextDark = !isDark.value
    playThemeSound(nextDark)

    const applyThemeChange = () => {
      try {
        setThemePreference(nextDark ? 'dark' : 'light')
      } catch (e) {}
    }

    const isAppearanceTransition =
      typeof document !== 'undefined' &&
      'startViewTransition' in document &&
      !window.matchMedia('(prefers-reduced-motion: reduce)').matches

    if (!isAppearanceTransition) {
      applyThemeChange()
      return
    }

    // Symmetrical Center Point Reveal (Starts in center and smoothly expands outwards in a circle)
    const x = window.innerWidth / 2
    const y = window.innerHeight / 2
    const endRadius = Math.hypot(x, y)

    const transition = (document as any).startViewTransition(() => {
      applyThemeChange()
    })

    transition.ready.then(() => {
      const clipPath = [
        `circle(0px at 50% 50%)`,
        `circle(${endRadius}px at 50% 50%)`
      ]
      document.documentElement.animate(
        {
          clipPath: clipPath
        },
        {
          duration: 500,
          easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
          pseudoElement: '::view-transition-new(root)'
        }
      )
    })
  }

  const setTheme = (theme: ThemePreference) => {
    try {
      setThemePreference(theme)
    } catch (e) {}
  }

  return {
    isDark,
    themePreference,
    toggleTheme,
    setTheme,
    setThemePreference,
  }
}
