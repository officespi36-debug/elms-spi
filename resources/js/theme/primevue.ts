// PrimeVue theme built from the E-LMS design tokens (resources/css/tokens.css).
// Every semantic colour points at a --ds-* variable, so PrimeVue overlays, inputs and
// toasts follow the same Light / Dark switch as the rest of the app. Dark mode is the
// `.dark` class on <html> (set by useTheme / the head script), not the OS setting.
import { definePreset } from '@primevue/themes'
import Aura from '@primevue/themes/aura'

// Violet scale for the few components that reach for a palette step directly.
const violet = {
  50: '#f3f0fe',
  100: '#e6dffd',
  200: '#cdbffb',
  300: '#ad97f7',
  400: '#8b6bef',
  500: '#6e47e2',
  600: '#5b35d5',
  700: '#4a29b4',
  800: '#3d2392',
  900: '#321d75',
  950: '#1f1149',
}

const scheme = {
  primary: {
    color: 'var(--ds-primary)',
    contrastColor: 'var(--ds-on-primary)',
    hoverColor: 'var(--ds-primary-hover)',
    activeColor: 'var(--ds-primary-active)',
  },
  highlight: {
    background: 'var(--ds-primary-soft)',
    focusBackground: 'var(--ds-primary-soft)',
    color: 'var(--ds-primary)',
    focusColor: 'var(--ds-primary)',
  },
  mask: { background: 'var(--ds-scrim)', color: 'var(--ds-text)' },
  formField: {
    background: 'var(--ds-surface)',
    disabledBackground: 'var(--ds-surface-2)',
    filledBackground: 'var(--ds-surface-2)',
    filledHoverBackground: 'var(--ds-surface-2)',
    filledFocusBackground: 'var(--ds-surface)',
    borderColor: 'var(--ds-border-strong)',
    hoverBorderColor: 'var(--ds-text-secondary)',
    focusBorderColor: 'var(--ds-primary)',
    invalidBorderColor: 'var(--ds-danger)',
    color: 'var(--ds-text)',
    disabledColor: 'var(--ds-text-muted)',
    placeholderColor: 'var(--ds-text-muted)',
    invalidPlaceholderColor: 'var(--ds-danger)',
    floatLabelColor: 'var(--ds-text-muted)',
    floatLabelFocusColor: 'var(--ds-primary)',
    floatLabelActiveColor: 'var(--ds-text-muted)',
    floatLabelInvalidColor: 'var(--ds-danger)',
    iconColor: 'var(--ds-text-muted)',
    shadow: 'none',
  },
  text: {
    color: 'var(--ds-text)',
    hoverColor: 'var(--ds-text)',
    mutedColor: 'var(--ds-text-muted)',
    hoverMutedColor: 'var(--ds-text-secondary)',
  },
  content: {
    background: 'var(--ds-surface)',
    hoverBackground: 'var(--ds-hover)',
    borderColor: 'var(--ds-border)',
    color: 'var(--ds-text)',
    hoverColor: 'var(--ds-text)',
  },
  overlay: {
    select: { background: 'var(--ds-surface)', borderColor: 'var(--ds-border)', color: 'var(--ds-text)' },
    popover: { background: 'var(--ds-surface)', borderColor: 'var(--ds-border)', color: 'var(--ds-text)' },
    modal: { background: 'var(--ds-surface)', borderColor: 'var(--ds-border)', color: 'var(--ds-text)' },
  },
  list: {
    option: {
      focusBackground: 'var(--ds-hover)',
      selectedBackground: 'var(--ds-primary-soft)',
      selectedFocusBackground: 'var(--ds-primary-soft)',
      color: 'var(--ds-text)',
      focusColor: 'var(--ds-text)',
      selectedColor: 'var(--ds-primary)',
      selectedFocusColor: 'var(--ds-primary)',
      icon: { color: 'var(--ds-text-muted)', focusColor: 'var(--ds-text-secondary)' },
    },
    optionGroup: { background: 'transparent', color: 'var(--ds-text-muted)' },
  },
  navigation: {
    item: {
      focusBackground: 'var(--ds-hover)',
      activeBackground: 'var(--ds-primary-soft)',
      color: 'var(--ds-text)',
      focusColor: 'var(--ds-text)',
      activeColor: 'var(--ds-primary)',
      icon: { color: 'var(--ds-text-muted)', focusColor: 'var(--ds-text-secondary)', activeColor: 'var(--ds-primary)' },
    },
  },
}

export const ElmsPreset = definePreset(Aura, {
  primitive: { violet },
  semantic: {
    primary: violet,
    focusRing: { width: '2px', style: 'solid', color: 'var(--ds-focus)', offset: '2px', shadow: 'none' },
    colorScheme: {
      light: scheme,
      dark: scheme,
    },
  },
})

export const primeVueTheme = {
  preset: ElmsPreset,
  options: {
    darkModeSelector: '.dark',
    cssLayer: false,
  },
}
