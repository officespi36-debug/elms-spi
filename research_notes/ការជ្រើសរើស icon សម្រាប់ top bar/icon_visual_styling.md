# Icon visual styling for the SPILMS navy top bar (#0f1b3d, 64px)

Scope: icon size, stroke width, color, contrast, badges, focus/hover states and visual balance for the student top bar. The bar is solid navy `#0f1b3d` in both light and dark site themes. It has 36×36 round icon buttons (`bg-white/[0.07]`, hover `/[0.14]`, `border-white/10`, 16px Lucide icons) and 36px pill buttons (16px icon + 12px semibold white label).

Method note: the contrast numbers below were computed locally with the WCAG 2.x relative-luminance / contrast-ratio formula ([WCAG 2.2 definition](https://www.w3.org/TR/WCAG22/#dfn-relative-luminance)). Translucent fills were alpha-blended over `#0f1b3d`. Two sets of values are given:
- **v3 hex**: the hex codes supplied in the brief (`#fbbf24`, etc.). These are the Tailwind **v3** palette values.
- **v4 OKLCH**: the project uses **Tailwind v4**, whose default palette is defined in OKLCH, so the colors actually rendered differ slightly (e.g. rose-500 is `oklch(64.5% 0.246 16.439)` ≈ `#ff2056`, not `#f43f5e`) ([Tailwind colors](https://tailwindcss.com/docs/colors)). The v4 OKLCH values were converted to sRGB locally with gamut clipping.

---

## 1. Icon size and stroke width for 36px icon buttons (16 vs 18 vs 20px; stroke 1.5 / 1.75 / 2) and Lucide's stroke/sizing behavior

### Takeaway
Lucide icons are drawn on a 24px grid with a 2px stroke, and the stroke scales with the icon. The current 16px icons therefore render a stroke of only **~1.33px**. For 36px icon-only circles, use **18px icons with the default stroke 2** (renders 1.5px, matching Atlassian's 1.5px house stroke). Keep 16px icons inside the labelled pills, which pair with 12px text, and pass `:stroke-width="2.25"` there to reach the same 1.5px. Do not rely on `absolute-stroke-width` with Tailwind `w-4 h-4` sizing: in lucide-vue-next 1.0.0 it only works when the `size` prop is set.

### Cited Findings
- Lucide design rules: "Icons must be designed on a 24 × 24-pixel canvas"; "at least 1 pixel of padding between their strokes and the edge of the canvas"; "Strokes must be 2 pixels wide"; round joins and caps; 2px corner radius for shapes ≥8px, 1px for smaller ones — [Lucide icon design guide](https://lucide.dev/contribute/icon-design-guide)
- Lucide default size: "By default, the size of all icons is `24px` by `24px`". Size can be changed with the `size` prop, with CSS `width`/`height`, or with Tailwind `size-*` utilities — [Lucide sizing](https://lucide.dev/guide/basics/sizing)
- Lucide default stroke is `2px`. "the size of the stroke width will be relative to the size of the icon, this is the default SVG behavior." The current docs describe a `nonScalingStroke` prop that keeps the stroke constant whatever the icon size — [Lucide stroke width](https://lucide.dev/guide/basics/stroke-width)
- Local verification of the installed package (`node_modules/lucide-vue-next/dist/esm/Icon.js`, **v1.0.0**):
  - Defaults are `width: 24, height: 24, viewBox "0 0 24 24", stroke-width: 2, stroke-linecap/linejoin: round`.
  - With `absoluteStrokeWidth` / `absolute-stroke-width` set, the rendered value is `strokeWidth * 24 / Number(size)`, where `size` defaults to `24`.
  - The source has **no `nonScalingStroke` prop**. That prop is documented on lucide.dev but is not present in the installed 1.0.0 build.
  - Source: local file `c:\xampp\htdocs\elms-db\node_modules\lucide-vue-next\dist\esm\Icon.js` (the guide page above is the upstream reference).
- Atlassian: icons are drawn "within a 16 × 16px bounding box". "Medium icons are 16 × 16px in size and are the default size in our system." 12px icons "should be used sparingly as they aren't as legible as 16px icons." "Atlassian's icon style has a 1.5px stroke width." — [Atlassian iconography](https://atlassian.design/foundations/iconography)
- IBM Carbon:
  - "Carbon components typically use icons on 16px artboards."
  - "Icons on 20px, 24px, and 32px artboards can also be used within the UI."
  - "16px and 20px icons are optimized to feel balanced when paired with 14px and 16px IBM Plex."
  - Its example is "A 22px icon centered in a 48px touch target."
  - [Carbon icons usage](https://carbondesignsystem.com/elements/icons/usage/)
- Microsoft Fluent 2: 12px icons are "generally too small for interactions". "The more precise the tool at hand, the smaller the icon can be". Use larger icons on smaller screens for larger touch targets — [Fluent 2 iconography](https://fluent2.microsoft.design/iconography)
- Material 3 icon buttons: five size variants (XS–XL), with Small as the default. "The default dimensions allow for a touch target of `48dp`." Default icon buttons should use filled icons; toggles use an outlined icon when unselected and filled when selected — [MDC-Android IconButton.md](https://github.com/material-components/material-components-android/tree/master/docs/components/IconButton.md)

### Inferences
- Rendered stroke with lucide-vue-next defaults (stroke-width 2 on a 24-unit viewBox), calculated as 2 × size / 24:

  | Icon size | Rendered stroke |
  |---|---|
  | 16px (current) | 1.33px |
  | 18px | 1.50px |
  | 20px | 1.67px |

  The current 16px icons are therefore thinner than Atlassian's 1.5px house stroke at the same size.
- Icon-to-container ratios:

  | Combination | Icon share of container |
  |---|---|
  | 16px icon in 36px circle (current) | 44% |
  | 18px icon in 36px circle | 50% |
  | 20px icon in 36px circle | 56% |
  | Carbon example: 22px in 48px | 46% |

  18px is the middle option. It gives a solid 1.5px line without crowding the circle.
- Recommended Tailwind v4 / lucide-vue-next 1.0 implementation:
  - **Icon-only circle buttons**: `<Sun :size="18" />`. Default stroke 2 renders 1.5px. The `size` prop sets width and height. Avoid also adding `w-4 h-4`, which would override it via CSS.
  - **Pills (icon + 12px label)**: keep 16px to match the small text. For a matching 1.5px line use `<Calendar :size="16" :stroke-width="2.25" />`, or `:size="16" :stroke-width="1.5" absolute-stroke-width` (1.5 × 24 / 16 = 2.25).
  - **Do not** use `absolute-stroke-width` together with `class="w-4 h-4"` and no `size` prop. The `size` prop stays 24, so the formula gives 2 × 24 / 24 = 2 (no change), while CSS shrinks the icon to 16px, so the line is still 1.33px.
- Use one stroke weight across all top-bar icons, including pills. Mixed rendered weights (1.33px in pills, 1.5px in circles) look inconsistent side by side. Setting the pills to stroke 2.25 at 16px aligns both at 1.5px.

### Gaps
- I could not retrieve the official Material 3 icon-button dp table (container and icon sizes per XS–XL) or its state-layer opacities. m3.material.io renders client-side and returned only its title. The commonly quoted values (40dp container / 24dp icon / 48dp target; hover 8%, focus/pressed 10%) are **unverified** here.
- No source gave a numeric rule for when a thinner (1.5) vs thicker (2) stroke reads better on dark backgrounds specifically.

---

## 2. Rainbow (one color per icon) vs. one neutral color with color reserved for state

### Takeaway
The design systems that address it (Carbon, Fluent, NN/g) point toward **monochrome chrome icons**. Carbon says icons "are always a solid, monochromatic color". Fluent warns that color "may disrupt its visual balance" and limits a colored icon to one color. NN/g says icons must communicate meaning first. Recommended for the navy bar: make every chrome icon one neutral light color (e.g. `text-slate-200` or `text-white/85`). Reserve hue for **state**: unread badge (rose/red), offline (amber), online (emerald), and active/selected. All the current rainbow colors *pass* contrast, so this change is about consistency and meaning, not accessibility.

### Cited Findings
- Carbon: "Icons are always a solid, monochromatic color." An icon's color "should reflect the importance of the icon's action." Icons "need to pass the same color contrast ratio as typography (4.5:1)." — [Carbon icons usage](https://carbondesignsystem.com/elements/icons/usage/)
- Fluent 2: "Adding color to an icon may disrupt its visual balance so consider carefully before using color on an icon". If color is added, use only one color and keep contrast in mind. System icons should use only solid colors. Regular icons are for wayfinding; **filled** icons are for "highlighting selected states" — [Fluent 2 iconography](https://fluent2.microsoft.design/iconography)
- Atlassian: "Icons can use icon-specific color tokens or text color tokens for when you're matching an icon and text color", and "Both icon and text color tokens are designed to have enough color contrast". Colored backgrounds (an "icon tile") are suggested for *decorative larger* icons — [Atlassian iconography](https://atlassian.design/foundations/iconography)
- NN/g: "icons must first and foremost communicate meaning". Brand personality through color and style is secondary. In one example "The coloration is too subtle to make users realize that this icon has a different meaning", so color alone is a weak carrier of meaning — [NN/g Icon Usability](https://www.nngroup.com/articles/icon-usability/)
- NN/g on consistency: "Even a slight difference in meaning and functionality hinders the ability for a user to understand and rely on an icon" — [NN/g Icon Usability](https://www.nngroup.com/articles/icon-usability/)
- Material 3 (Android): toggleable icon buttons signal *selected* state by switching from outlined to filled icons, not by per-button hue — [MDC-Android IconButton.md](https://github.com/material-components/material-components-android/tree/master/docs/components/IconButton.md)

### Inferences
- With seven different hues in the left cluster (amber, indigo, sky, violet, orange, rose, white), color carries no information. A user cannot tell whether the rose bell means "unread" or is just decoration. That weakens the one place color *should* signal something: the unread count.
- Proposed state-color map on navy. All pass 3:1 (see section 3); values are Tailwind v4 classes.

  | Purpose | Class |
  |---|---|
  | Default icon | `text-slate-200` (or `text-white/85`) |
  | Hover | `text-white` |
  | Active/selected | `text-white`, plus a filled or tinted background (`bg-white/[0.18]`) or a 2px indicator |
  | Offline (wifi) | `text-amber-300` / `text-amber-400` |
  | Online confirmation in the panel | `text-emerald-400` |
  | Unread badge | `bg-rose-600` with white text |

- If some product personality is wanted, apply **one** accent to every icon instead of seven hues, for example the brand purple tint `text-violet-300`. This follows Fluent's "use only one color" rule. Pill icons can stay colored *if* the color encodes the pill's category consistently everywhere in the app (e.g. calendar is always amber). Otherwise make them neutral as well.
- The top bar is navy in both site themes, so a single set of icon colors works for light and dark mode. No `dark:` variants are needed inside the bar.

### Gaps
- I did not collect sourced, current (2026) screenshots or documentation of specific products using multi-colored vs. monochrome toolbar icons (e.g. Google Workspace, Microsoft 365, GitHub, Canvas LMS, Moodle). No product-example citations are included.
- No source found that tests rainbow vs. monochrome toolbar icons quantitatively (e.g. findability or time-on-task).
- Polaris and Apple HIG pages on icon color were not fetched within the tool budget.

---

## 3. WCAG contrast of current colors against #0f1b3d (SC 1.4.11 Non-text Contrast, 3:1)

### Takeaway
**Every current icon color passes 3:1**, both against the navy bar and against the 7% white button fill. Most also pass Carbon's stricter 4.5:1. The weakest are rose-400 (4.86–5.17:1 on the button fill) and white/50 (4.20:1). The button fill and border do **not** reach 3:1 (1.21:1 and 1.33:1). WCAG does not require them to, because the icon itself identifies the control. Brand purple `#7045F5` is only 3.10:1 on navy and 2.56:1 on the button fill, so do not use it for icons or focus rings in the bar.

### Cited Findings
- SC 1.4.11 requires "a contrast ratio of at least 3:1 against adjacent color(s)" for "any visual information provided that is necessary for a user to identify that a control is present" and for visual information that indicates state (selected/focused). The threshold is strict: 2.999:1 fails — [W3C Understanding 1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)
- "This success criterion does not require that controls have a visual boundary indicating the hit area". A boundary is "only required when there is no other visual way to identify the presence of the control" — [W3C Understanding 1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)
- Hover: "additional author-supplied visual treatments for hover are not 'required to identify' the hover state". Hover styles do not need 3:1, but must not reduce the component's contrast — [W3C Understanding 1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)
- Disabled ("not available for user interaction") components are exempt — [W3C Understanding 1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)
- Carbon applies a stricter house rule: icons must meet text contrast (4.5:1) — [Carbon icons usage](https://carbondesignsystem.com/elements/icons/usage/)
- Tailwind v4 OKLCH definitions used for the v4 column: amber-400 `oklch(82.8% 0.189 84.429)`, indigo-300 `oklch(78.5% 0.115 274.713)`, sky-300 `oklch(82.8% 0.111 230.318)`, sky-400 `oklch(74.6% 0.16 232.661)`, violet-300 `oklch(81.1% 0.111 293.571)`, orange-400 `oklch(75% 0.183 55.934)`, rose-400 `oklch(71.2% 0.194 13.428)`, rose-500 `oklch(64.5% 0.246 16.439)`, rose-600 `oklch(58.6% 0.253 17.585)`, teal-300 `oklch(85.5% 0.138 181.071)`, slate-200 `oklch(92.9% 0.013 255.508)`, slate-300 `oklch(86.9% 0.022 252.894)`, red-600 `oklch(57.7% 0.245 27.325)`, emerald-400 `oklch(76.5% 0.177 163.223)` — [Tailwind colors](https://tailwindcss.com/docs/colors)
- Computed contrast ratios (WCAG formula, [definition](https://www.w3.org/TR/WCAG22/#dfn-relative-luminance)):
  - Navy `#0f1b3d` has relative luminance 0.0122.
  - The button fill `white/7%` over navy is ≈ `#202b4b`. Hover `white/14%` is ≈ `#313b58`.

| Color | v3 hex → vs navy / vs btn fill 7% / vs hover 14% | Tailwind v4 (≈sRGB) → vs navy / vs btn fill 7% | 1.4.11 (3:1) |
|---|---|---|---|
| amber-400 | #fbbf24 → 10.11 / 8.34 / 6.63 | #ffb900 → 9.80 / 8.08 | Pass |
| indigo-300 | #a5b4fc → 8.46 / 6.98 / 5.55 | #a3b3ff → 8.40 / 6.93 | Pass |
| sky-400 | #38bdf8 → 7.88 / 6.50 / 5.17 | #00bcff → 7.74 / 6.39 | Pass |
| sky-300 | #7dd3fc → 10.12 / 8.35 / 6.64 | #74d4ff → 10.13 / 8.35 | Pass |
| violet-300 | #c4b5fd → 9.14 / 7.54 / 6.00 | #c4b4ff → 9.10 / 7.50 | Pass |
| orange-400 | #fb923c → 7.46 / 6.15 / 4.89 | #ff8904 → 7.10 / 5.85 | Pass |
| rose-400 | #fb7185 → 6.27 / 5.17 / 4.11 | #ff637e → 5.90 / 4.86 | Pass |
| teal-300 | #5eead4 → 11.41 / 9.41 / 7.48 | #46ecd5 → 11.43 / 9.43 | Pass |
| emerald-400 | #34d399 → 8.78 / 7.24 / 5.76 | #00d492 → 8.70 / 7.18 | Pass |
| white | #ffffff → 16.87 / 13.92 / 11.07 | same | Pass |
| slate-200 | #e2e8f0 → 13.69 / 11.29 / 8.98 | #e2e8f0 → 13.69 / 11.29 | Pass |
| slate-300 | #cbd5e1 → 11.37 / 9.38 / 7.46 | #cad5e2 → 11.35 / 9.36 | Pass |
| slate-400 | #94a3b8 → 6.58 / 5.43 / 4.32 | — | Pass |
| white/80 (≈#cfd1d8) | 11.06 / 9.12 / 7.26 | same | Pass |
| white/70 (≈#b7bbc5) | 8.78 / 7.24 / 5.76 | same | Pass |
| white/60 (≈#9fa4b1) | 6.77 / 5.58 / 4.44 | same | Pass |
| white/50 (≈#878d9e) | 5.09 / 4.20 / 3.34 | same | Pass (fails Carbon 4.5 on fill) |
| rose-500 | #f43f5e → 4.60 / 3.79 / 3.01 | #ff2056 → 4.49 / 3.71 | Pass (marginal on hover in v3) |
| rose-600 | #e11d48 → 3.59 / 2.96 / 2.36 | #ec003f → 3.73 / 3.07 | v3 fails on fill; v4 passes narrowly |
| red-600 | — | #e7000b → 3.54 / 2.92 | Fails on fill |
| brand purple #7045F5 | 3.10 / 2.56 / 2.03 | same | Pass on navy only; fails on fill |

- Button boundary (computed):

  | Element | Contrast vs navy |
  |---|---|
  | Fill `white/7%` | 1.21:1 |
  | Hover fill `white/14%` | 1.52:1 |
  | Border `white/10%` | 1.33:1 |
  | `white/20%` | 1.89:1 |
  | `white/25%` | 2.24:1 |
  | `white/30%` | 2.66:1 |
  | `white/35%` (first value above 3:1) | 3.17:1 |
  | `white/40%` | 3.73:1 |

  Source for the formula: [WCAG relative luminance](https://www.w3.org/TR/WCAG22/#dfn-relative-luminance).

### Inferences
- Because each button's icon identifies the control, the faint 7% fill and 10% border are **decorative**. They need not meet 3:1 (per 1.4.11 Understanding). Raising the border to white/35% only to pass 3:1 is unnecessary and would look heavy.
- For a "selected/active" state, the *state indicator* must meet 3:1 against adjacent colors. A fill change from 7% to 18% white is not enough by itself (≈1.2→1.7:1). Pair it with a brighter icon (slate-200 → white), a filled icon variant (Fluent/Material pattern), or a 2px indicator in white or sky-300.
- If neutral icons are adopted, `text-slate-200` (11.29:1 on fill) or `text-white/80` (9.12:1) gives comfortable headroom. Avoid anything dimmer than `white/60` for default icons if Carbon's 4.5:1 house rule is adopted.
- Dark-red icons (rose-600, red-600) are poor icon colors on navy (≈3:1). Keep strong reds for badge *backgrounds* (with a white number), not for strokes.

### Gaps
- Real on-screen rendering of OKLCH colors depends on the display gamut: on P3 displays v4 colors can be more saturated than the sRGB-clipped approximations above. Luminance-based contrast is close but not identical. No source quantifies this difference for WCAG purposes.
- Anti-aliasing of 1.33–1.5px strokes lowers effective contrast at small sizes. WCAG measures nominal colors, and I found no source with a correction factor.

---

## 4. Notification badge: size, position, max count, white-on-rose contrast, minimum font size

### Takeaway
The badge's number is **text**, so it needs **4.5:1** (SC 1.4.3), not 3:1. White on rose-500 is only **3.67:1 (v3) / 3.75:1 (v4)**, which fails. Switch to **`bg-rose-600`** (v4 `#ec003f`: 4.53:1 with white) or `bg-red-600` (4.77:1). Keep the top-end overlap position and the 2px navy ring. Use a ~16px-tall pill (min-width 16px, 4px horizontal padding). Cap the count at "99+". Increase the 9.5px number to 10–11px bold with tabular numerals.

### Cited Findings
- Material Components (Android): "By default, `BadgeDrawable` is aligned to the top and end edges of its anchor view (with some offsets)". `TOP_END` / `TOP_START` are "two recommended gravities"; bottom gravities are deprecated. The badge has `maxCharacterCount` and `maxNumber` settings ("If maxCharacterCount is set, it will override this number"). If the number "exceeds `maxCharacterCount` … a truncated version will be shown" — [Android BadgeDrawable reference](https://developer.android.com/reference/com/google/android/material/badge/BadgeDrawable)
- The same API gives badges spoken descriptions: `setContentDescriptionQuantityStringsResource` ("content description if the number is set") and `setContentDescriptionExceedsMaxBadgeNumberStringResource` ("content description if the badge number exceeds the maximum value"). The count is announced as text, not left as a visual-only number — [Android BadgeDrawable reference](https://developer.android.com/reference/com/google/android/material/badge/BadgeDrawable)
- Third-party implementations that say they follow M3:
  - MICL: small (dot) badge 6px; large badge 16px height and minimum width with 4px horizontal padding ([MICL badge README](https://app.unpkg.com/material-inspired-component-library@2.0.1/files/components/badge/README.md)).
  - A Bevy Material UI crate defines 6.0 small / 16.0 large-minimum / 4.0 padding and a max of 999 ([bevy_material_ui badge.rs](https://docs.rs/crate/bevy_material_ui/latest/source/src/badge.rs)).
  - Conflicting: a third-party "benchmark spec" says counts cap at "99+" and the dot is 8px ([get-design-done badge.md](https://cdn.jsdelivr.net/npm/@hegemonart/get-design-done@1.60.4/reference/components/badge.md)).
- Computed text contrast (WCAG formula, [definition](https://www.w3.org/TR/WCAG22/#dfn-relative-luminance)):

  | White text on | v3 | v4 |
  |---|---|---|
  | rose-500 | 3.67:1 | 3.75:1 |
  | rose-600 | 4.70:1 | 4.53:1 |
  | red-600 (v3 #dc2626 / v4 #e7000b) | 4.83:1 | 4.77:1 |
  | red-500 (v3 #ef4444) | 3.76:1 | — |

- Badge shape vs navy (computed): rose-500 4.60/4.49:1; rose-600 3.59 (v3) / 3.73 (v4). The badge disc stays above 3:1 against navy either way.

### Inferences
- **Recommended badge spec (Tailwind v4)**:
  `absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold leading-4 tabular-nums ring-2 ring-[#0f1b3d] grid place-items-center`.
  - Show `99+` when the count is above 99.
  - Hide the badge at 0.
  - Expose the count in the button's accessible name, e.g. `aria-label="Notifications, 5 unread"` (Khmer equivalent when locale is `km`). Mark the visual badge `aria-hidden="true"`.
- The 2px navy ring separates the badge from the bell stroke it overlaps. Its adjacent color then becomes navy, which rose-600 clears at 3.73:1 (v4).
- "99+" (3 glyphs) fits a 16–18px tall pill at 10px bold. "999+" (4 glyphs) would widen the badge to roughly the button's radius on a 36px button and crowd the next button. "99+" is the better cap for a learner notification bell.
- If no count is needed (e.g. "new announcements exist"), use a 6–8px dot (`size-2 rounded-full bg-rose-500 ring-2 ring-[#0f1b3d]`). A dot carries no text, so 3:1 applies, and rose-500 is fine.

### Gaps
- Official Material 3 badge specs (large badge height, max characters, label type size) could not be retrieved from m3.material.io (client-rendered). The dp values above come from third-party implementations and conflict on dot size (6 vs 8px) and cap (999+ vs 99+).
- I found no normative WCAG minimum font size. WCAG regulates contrast and resize, not a minimum px size. Choosing 10–11px over 9.5px is a legibility judgment, not a cited rule.
- Khmer numerals: if badges ever render Khmer digits (០–៩), legibility at 10px was not researched.

---

## 5. Hover, active and focus states for icon buttons on dark backgrounds (WCAG 2.4.7 / 2.4.11 / 2.4.13, 2.5.8)

### Takeaway
Hover can stay subtle (7% → 14% fill). WCAG does not require hover to meet 3:1. **Keyboard focus must be clearly visible and reach 3:1 against the navy.** Use a 2px solid outline with a 2px offset in white or sky-300 (16.87:1 / 10.13:1 on navy). This meets the AAA 2.4.13 area rule (≥ a 2px perimeter) and the 3:1 change. Do not use brand purple `#7045F5` as the focus color on navy (3.10:1, 2.56:1 on the fill). The 36×36 targets pass SC 2.5.8 (24×24 minimum) but not the 44×44 AAA/Carbon recommendation.

### Cited Findings
- 2.4.7 Focus Visible "requires that a visible focus indicator exists while a component has keyboard focus". 2.4.13 Focus Appearance "defines a minimum level of visibility" — [W3C Understanding 2.4.13](https://www.w3.org/WAI/WCAG22/Understanding/focus-appearance.html)
- SC 2.4.13 (AAA): the focus indicator area must be "at least as large as the area of a 2 CSS pixel thick perimeter of the unfocused component or sub-component" and must have "a contrast ratio of at least 3:1 between the same pixels in the focused and unfocused states". A solid outline at least 2px thick is the "easiest and most common way to meet this requirement". An offset is optional but improves visibility. Techniques: G195, C40 (two-color indicator), C41 — [W3C Understanding 2.4.13](https://www.w3.org/WAI/WCAG22/Understanding/focus-appearance.html)
- 1.4.11 also applies to focus: "the visual focus indicator for a component must have sufficient contrast against the adjacent background" — [W3C Understanding 1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)
- Hover treatments are not "required to identify" hover, so they are exempt from 3:1 but must not lower other contrast — [W3C Understanding 1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)
- SC 2.5.8 (AA): "The size of the target for pointer inputs is at least 24 by 24 CSS pixels", with a spacing exception based on a 24px circle. The Intent recommends that "For important links/controls, consider aiming for the stricter 2.5.5 Target Size (Enhanced)", which "uses the larger 44 by 44 CSS pixel measure" — [W3C Understanding 2.5.8](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html)
- Carbon: "All touch targets for interactive icons need to be 44px or larger" (padding may be added). "Carbon v10 icons themselves do not have interaction states, only their backgrounds do." — [Carbon icons usage](https://carbondesignsystem.com/elements/icons/usage/)
- Fluent: filled icon style is for "highlighting selected states" — [Fluent 2 iconography](https://fluent2.microsoft.design/iconography)
- Computed focus-color contrast vs navy `#0f1b3d`:

  | Focus color | Contrast vs navy |
  |---|---|
  | white | 16.87:1 |
  | amber-300 | 11.70:1 |
  | sky-300 | 10.12:1 |
  | violet-300 | 9.14:1 |
  | indigo-300 | 8.46:1 |
  | sky-400 | 7.88:1 |
  | brand `#7045F5` | 3.10:1 |

  Formula: [WCAG relative luminance](https://www.w3.org/TR/WCAG22/#dfn-relative-luminance).

### Inferences
- **Recommended state classes** (Tailwind v4, applied to both the circles and the pills):
  - Default: `bg-white/[0.07] border border-white/10 text-slate-200`
  - Hover: `hover:bg-white/[0.14] hover:text-white` (matches Carbon's "states live on the background" approach)
  - Pressed: `active:bg-white/[0.20] active:scale-95` (optional)
  - Selected/open, e.g. a menu is open: `aria-expanded="true"` plus `bg-white/[0.18] text-white`. Use a filled Lucide variant or a 2px white/sky-300 underline or ring if the state must be perceivable (needs 3:1).
  - Focus: `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300` (or `outline-white`). Use `focus-visible`, not `focus`, so mouse clicks do not leave rings.
  - Disabled: `disabled:opacity-40 disabled:pointer-events-none` (exempt from 1.4.11)
  - Respect motion preferences for scale or transition effects: `motion-reduce:transition-none motion-reduce:active:scale-100`.
- Also check 2.4.11 Focus Not Obscured (AA): sticky drop-downs or the notification panel must not fully cover a focused top-bar button. This inference comes from the SC's name and purpose; its Understanding page was not fetched.
- Target size: 36px passes AA 2.5.8 comfortably. On touch/mobile breakpoints, consider `size-10` (40px) or `size-11` (44px) circles to approach Carbon's 44px rule. The 64px bar has room for 44px.

### Gaps
- The W3C Understanding page for 2.4.11 Focus Not Obscured (Minimum) was not fetched. Its exact wording is not quoted here.
- Official M3 state-layer opacities (hover/focus/pressed %) were not retrievable (see section 1 gaps).

---

## 6. Visual balance: icon + label spacing in pills, corner radius, alignment, optical centering

### Takeaway
Pair 16px icons with the 12px pill labels and center-align them vertically (Carbon). Keep one consistent shape family: `rounded-full` circles and `rounded-full` pills, both 36px tall. Rely on Lucide's built-in 1px canvas padding and centered geometry for centering, using `grid place-items-center` (not manual margins). Use one gap value for every pill (6–8px). No cited design system gave an exact icon–label gap number.

### Cited Findings
- Carbon: "When used next to text, icons should be center-aligned"; "16px and 20px icons are optimized to feel balanced when paired with 14px and 16px IBM Plex" — [Carbon icons usage](https://carbondesignsystem.com/elements/icons/usage/)
- Atlassian: to add spacing around an icon, place it "within a Box primitive with a padding value applied from our spacing system". No numeric icon-to-label gap is published. "Use text labels to support icons wherever possible, and avoid using icons where they aren't necessary." — [Atlassian iconography](https://atlassian.design/foundations/iconography)
- Lucide icons have ≥1px padding inside the 24px canvas, strokes centered on paths, and a 2px minimum gap between distinct elements — [Lucide icon design guide](https://lucide.dev/contribute/icon-design-guide)
- NN/g: "a text label must be present alongside an icon to clarify its meaning". "Icon labels should be visible at all times". "Don't rely on hover to reveal text labels". Only a few icons (home, print, search/magnifier) enjoy "mostly universal recognition" — [NN/g Icon Usability](https://www.nngroup.com/articles/icon-usability/)
- Fluent: "Adding color to an icon may disrupt its visual balance" — [Fluent 2 iconography](https://fluent2.microsoft.design/iconography)

### Inferences
- **Recommended pill markup** (Tailwind v4):
  - Pill: `inline-flex items-center gap-1.5 h-9 pl-3 pr-3.5 rounded-full bg-white/[0.07] border border-white/10 text-xs font-semibold text-white`
  - Icon: `<Icon :size="16" :stroke-width="2.25" class="shrink-0" />`
  - Asymmetric padding (12px before the icon, 14px after the text) offsets the visual weight of the icon's built-in padding against text side-bearing. This is a common optical tweak, not a cited rule.
- **Recommended circle markup**: `grid place-items-center size-9 rounded-full ...` with `<Icon :size="18" />`. Lucide glyphs are centered in their 24px canvas, so geometric centering is generally correct. Check asymmetric glyphs (e.g. `Bell` with its clapper, `Wifi` arcs, `RefreshCw`) visually at 100% and 200% zoom, and nudge by 0.5px only if clearly off.
- Keep **one** radius family (`rounded-full`) and **one** height (`h-9`) for all bar controls, and identical spacing between controls (e.g. `gap-2` = 8px). This consistency does more for a "clean" look than icon colors do.
- Icon-only left buttons (sun/moon, wifi, clipboard, refresh, bell, search) need an accessible name (`aria-label`) and, per NN/g, ideally a visible tooltip on hover *and* focus. The clipboard (tutorial/AI menu) and refresh icons are not universal, so they are the strongest candidates for a visible label or tooltip. Search with its "Ctrl K" hint is already labelled.
- Khmer labels (Noto Sans Khmer / Kantumruy Pro) have taller ascenders and descenders than Latin at 12px. Use `leading-none` or `leading-4` inside a fixed `h-9` pill with `items-center`, so Khmer and English pills keep the same height.

### Gaps
- No primary design-system source with a numeric icon-to-label gap for 12px text was retrieved. Polaris, Apple HIG and M3 button specs were not fetched within the tool budget. 6px (`gap-1.5`) vs 8px (`gap-2`) is a judgment call.
- No source was found on optical-centering offsets for specific Lucide glyphs.
- Khmer-script line-height recommendations at 12px were not researched.
