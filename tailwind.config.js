/**
 * Utility names for the design tokens in resources/css/tokens.css.
 *
 * Loaded by `@config` in resources/css/app.css (Tailwind v4 does not pick this file up
 * by itself). Everything sits under `extend`, so existing Tailwind classes keep working.
 * No raw values here: each entry points at a variable, which is what makes one class
 * correct in both Light and Dark Mode without a `dark:` twin.
 *
 * Spacing has no entry because Tailwind's default scale is already the 4px grid:
 * use whole steps only (p-1 = 4px, p-2 = 8px…), not the half steps such as p-1.5.
 *
 * @type {import('tailwindcss').Config}
 */
const v = (name) => `var(--ds-${name})`
const text = (name, weight, leading = 'leading') => [
  v(`text-${name}`),
  { lineHeight: v(leading), fontWeight: weight },
]

export default {
  theme: {
    extend: {
      colors: {
        canvas: v('canvas'),
        surface: v('surface'),
        hover: v('hover'),
        fill: { DEFAULT: v('fill'), strong: v('fill-strong') },
        line: { DEFAULT: v('line'), control: v('line-control') },
        ink: {
          DEFAULT: v('ink'),
          soft: v('ink-soft'),
          muted: v('ink-muted'),
          disabled: v('ink-disabled'),
        },
        accent: {
          DEFAULT: v('accent'),
          hover: v('accent-hover'),
          press: v('accent-press'),
          soft: v('accent-soft'),
        },
        'on-accent': v('on-accent'),
        nav: {
          DEFAULT: v('nav'),
          hover: v('nav-hover'),
          active: v('nav-active'),
          line: v('nav-line'),
          ink: v('nav-ink'),
          'ink-muted': v('nav-ink-muted'),
          accent: v('nav-accent'),
        },
        success: { DEFAULT: v('success'), soft: v('success-soft') },
        warning: { DEFAULT: v('warning'), soft: v('warning-soft') },
        danger: { DEFAULT: v('danger'), soft: v('danger-soft') },
        info: { DEFAULT: v('info'), soft: v('info-soft') },
        scrim: v('scrim'),
      },
      fontFamily: {
        ui: v('font'),
      },
      // text-caption, text-label… set size, line height and default weight together.
      fontSize: {
        caption: text('caption', '400'),
        label: text('label', '500'),
        body: text('body', '400'),
        lead: text('lead', '600'),
        title: text('title', '600'),
        heading: text('heading', '600'),
        metric: text('metric', '600', 'leading-metric'),
      },
      borderRadius: {
        card: v('radius-card'),
        control: v('radius-control'),
      },
      boxShadow: {
        menu: v('shadow-menu'),
        modal: v('shadow-modal'),
      },
      // Named sizes become w-*, h-*, min-h-*, p-*, gap-*… (w-sidebar, h-topbar, p-page, gap-grid).
      spacing: {
        sidebar: v('sidebar'),
        'sidebar-rail': v('sidebar-rail'),
        topbar: v('topbar'),
        page: v('page'),
        grid: v('gap'),
        control: v('control'),
        tile: v('tile'),
        fab: v('fab'),
        icon: v('icon'),
      },
      maxWidth: {
        content: v('content'),
      },
      transitionTimingFunction: {
        ui: v('ease'),
      },
      transitionDuration: {
        hover: v('dur-hover'),
        menu: v('dur-menu'),
        drawer: v('dur-drawer'),
      },
    },
  },
}
