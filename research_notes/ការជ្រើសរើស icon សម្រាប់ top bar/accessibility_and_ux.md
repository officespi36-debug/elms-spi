# Accessibility and interaction design for the SPILMS student top bar (icon-only buttons, duplicated controls, language switcher)

Context audited (local code, Dec 2026): `resources/js/Layouts/StudentLayout.vue`. Round buttons use `topbarBtn = 'relative w-9 h-9 ... rounded-full ... focus-visible:ring-2'` (36x36 px) with `gap-1.5 sm:gap-2` (6 px / 8 px) between them; pills use `h-9 px-3.5`. Where the notes say "current code", they refer to this file (line numbers approximate).

Source dating caveat: several canonical sources are old but still widely cited (NN/g Icon Usability 2014; Inclusive Components ~2017; Sara Soueidan 2019; Smashing language selector 2022). WCAG 2.2 / APG pages are current W3C documents.

## 1. Accessible names for icon-only buttons, and the tooltip pattern (aria-label vs visually hidden text vs title)

### Takeaway
Give every icon-only button a real accessible name on the `<button>` itself (either `aria-label` bound to the i18n string, or visually hidden text), mark the SVG `aria-hidden="true"`, and do not rely on the `title` attribute: it is not shown to keyboard or touch users and is inconsistently read by screen readers. If a visible tooltip is wanted, build a custom one that appears on hover AND focus after a short delay, stays visible while hovered, and closes on Escape.

### Cited Findings
- Five techniques exist for naming an icon button: visually hidden text inside the button (with `aria-hidden="true"` on the SVG), a `hidden` span referenced by `aria-labelledby`, `aria-label` on the button, `aria-label` on the SVG, and `aria-labelledby` pointing at an SVG `<title>`. The author prefers labelling the button directly and treating the icon as decorative; the SVG-labelling techniques "come with their failures in some browser / screen reader combinations." — [Sara Soueidan, Accessible Icon Buttons](https://www.sarasoueidan.com/blog/accessible-icon-buttons/)
- `aria-label` overrides any content inside the button, and the accessible name should not differ from visible text (WCAG 2.1 Label in Name). — [Sara Soueidan](https://www.sarasoueidan.com/blog/accessible-icon-buttons/)
- `title` is unreliable: touch and keyboard users often cannot see `title` text and it "isn't supported consistently by screen readers"; the author's advice is "just provide a clearly worded, permanently visible label." — [Heydon Pickering, Inclusive Components: Tooltips & Toggletips](https://inclusive-components.design/tooltips-toggletips/)
- "If you have space, don't use tooltips or toggletips." Tooltips are a fallback for tight spaces such as toolbars. — [Inclusive Components: Tooltips & Toggletips](https://inclusive-components.design/tooltips-toggletips/)
- A tooltip can serve as the button's primary label (button `aria-labelledby` -> element with `role="tooltip"`), or as an auxiliary description (`aria-describedby`) when the button already has a name. Show it on `:hover` and `:focus` (CSS sibling selectors work). On touch, focus and active happen simultaneously, so the tooltip only shows while the button is pressed. Never put links/buttons inside tooltips; use a menu or dialog for interactive content. — [Inclusive Components: Tooltips & Toggletips](https://inclusive-components.design/tooltips-toggletips/)
- WAI-ARIA APG Tooltip pattern: the tooltip appears on keyboard focus or mouse hover, "typically appears after a small delay", and "disappears when Escape is pressed or on mouse out"; focus stays on the trigger; container has `role="tooltip"`, trigger references it with `aria-describedby`; "Tooltip widgets do not receive focus." Status: "This design pattern is work in progress; it does not yet have task force consensus." — [W3C WAI-ARIA APG, Tooltip Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/tooltip/)
- WCAG 2.2 SC 1.4.13 Content on Hover or Focus (AA): content shown on hover/focus must be Dismissible ("A mechanism is available to dismiss the additional content without moving pointer hover or keyboard focus"), Hoverable ("the pointer can be moved over the additional content without the additional content disappearing") and Persistent (stays until trigger removed, dismissed, or no longer valid). The Understanding doc suggests the Esc key as the dismiss mechanism. — [W3C, Understanding SC 1.4.13](https://www.w3.org/WAI/WCAG22/Understanding/content-on-hover-or-focus.html)
- SC 1.4.13 explicitly does not cover tooltips whose appearance "is completely controlled by the user agent", citing the HTML `title` attribute as "a prominent example" (i.e., `title` is out of scope, not a pass that makes it accessible). — [W3C, Understanding SC 1.4.13](https://www.w3.org/WAI/WCAG22/Understanding/content-on-hover-or-focus.html)
- Current code: the menu and connection buttons have i18n `aria-label`s; the theme button has a hard-coded English `aria-label="Toggle theme"`; the refresh, notifications and search buttons have only `title` (no `aria-label`); all use native `title` tooltips. — [StudentLayout.vue lines ~2251-2545](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- Recommended Vue pattern: one small `TopbarIconButton.vue` (no library) with props `label` (already-translated string), optional `shortcut`, optional `expanded`/`pressed`. Render `<button type="button" :aria-label="label">` + icon with `aria-hidden="true"` + a sibling `<span role="tooltip" :id>` that is visually shown via Tailwind `group-hover:` / `group-focus-visible:` with `opacity-0 ... delay-300 transition-opacity` (short show delay), `pointer-events-auto` so it is hoverable (1.4.13), and a `keydown.esc` handler on the wrapper that sets a `dismissed` ref until the pointer leaves / focus moves. Remove `title` from these buttons so users do not see the native and custom tooltip together.
- Because SPILMS switches language in-app (km default / en) through `useLanguage()`, `aria-label` values come from the same i18n source as the visible tooltip text, which keeps name and tooltip in sync in both languages. Make sure the tooltip text and the `aria-label` are the identical string (helps voice-control users who say the name they see).
- Since tooltip-on-touch only shows during press, any control whose meaning is not obvious (connection status, refresh, help menu) should also be reachable with a visible text label somewhere on mobile, e.g. in the mobile navigation drawer or in the opened panel's heading.

### Gaps
- Commonly repeated claim that browser auto-translate (Google Translate) does not translate `aria-label` while it does translate visually hidden text: not verified in this session. It matters little here because SPILMS provides its own km/en strings.
- The APG tooltip pattern is explicitly "work in progress"; no W3C-consensus guidance on exact show delay (values like 300-500 ms are convention, unsourced here).

## 2. Toggle buttons and popup triggers (aria-pressed, aria-expanded, aria-controls, aria-haspopup); labelling the theme toggle

### Takeaway
Theme toggle: keep one fixed label (e.g. "Dark mode" / "មុខងារងងឹត") and expose state with `aria-pressed="true|false"`; never change the label and the pressed state together. Buttons that open menus use `aria-haspopup="menu"` + `aria-expanded`; buttons that open panels/dialogs/drawers use `aria-expanded` (and optionally `aria-controls`), with `aria-haspopup="dialog"` only for real dialogs.

### Cited Findings
- Use `<button type="button">` with `aria-pressed` for toggles; unlike HTML `checked`, `aria-pressed` must have an explicit `true` or `false` value (omitting it loses the "not pressed" state). — [Inclusive Components: Toggle Buttons](https://inclusive-components.design/toggle-button/)
- "As a rule of thumb, you should never change pressed state and label together." Either keep a fixed label and change `aria-pressed` (plus the icon), or change only the label. — [Inclusive Components: Toggle Buttons](https://inclusive-components.design/toggle-button/)
- NVDA announces `aria-pressed` buttons as "toggle button, pressed / not pressed" and gives immediate feedback on press, whereas a label change alone "is not announced as it happens". The `switch` role is not equally supported across screen readers. — [Inclusive Components: Toggle Buttons](https://inclusive-components.design/toggle-button/)
- Menu button pattern: element with role `button` has `aria-haspopup` set to `menu` or `true`; "When the menu is displayed, the element with role button has aria-expanded set to true"; `aria-controls` is optional; Enter/Space (and optionally Down Arrow) open the menu and move focus to the first item; behavior after opening follows the Menu pattern. — [W3C WAI-ARIA APG, Menu Button Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/menu-button/)
- Current code: theme button flips its `title` between "Switch to Light Mode"/"Switch to Dark Mode" and has no `aria-pressed`; connection button uses `aria-expanded` + `aria-haspopup="dialog"`; tools/help button uses `aria-expanded` + `aria-haspopup="menu"`; Smart Menu pill and profile button have `aria-expanded` but no `aria-haspopup`; the ☰ button has no `aria-expanded`. — [StudentLayout.vue](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- Theme toggle recommendation: `:aria-label="t('Dark mode')"` (fixed) + `:aria-pressed="isDark ? 'true' : 'false'"`; tooltip can say the same fixed label. Icon choice: show the icon of the mode that is active OR the mode you will switch to, but be consistent; with `aria-pressed` the icon no longer carries the state for screen-reader users, so the ambiguity only affects sighted users (a tooltip that says "Dark mode: On/Off" can resolve it visually without changing the accessible name, e.g. via `aria-describedby`).
- ☰ / sidebar toggle on desktop is a disclosure of the sidebar: give it a fixed name ("Main menu" / "ម៉ឺនុយមេ" or "Sidebar") plus `:aria-expanded="!sidebarCollapsed"` and `aria-controls="student-sidebar"`. On phones the same button opens the drawer: `aria-expanded` should then reflect the drawer state. Do not swap label text between "Expand"/"Collapse" AND set `aria-expanded` at the same time (same rule as toggle buttons).
- Help/"AI Support & tutorial" menu: only use `aria-haspopup="menu"` + `role="menu"`/`menuitem` if arrow-key navigation, Escape-to-close and focus return are implemented; otherwise treat it as a disclosure (button + `aria-expanded` + `aria-controls`, plain list of links/buttons), which needs no special keyboard model. Smart Menu (grid of links) is better modelled as a disclosure than as `role="menu"`.
- Search (Ctrl K) opens a search panel/dialog: `aria-expanded` + `aria-controls` (or `aria-haspopup="dialog"` if it is a true modal with focus trap). The shortcut can be exposed with `aria-keyshortcuts="Control+K"` and shown visually in the tooltip ("Search · Ctrl K"); keep it out of the `aria-label` itself.

### Gaps
- Did not fetch the APG Disclosure pattern page or an article on "don't use ARIA menu roles for site navigation" (e.g. Adrian Roselli); the disclosure-vs-menu recommendation above is reasoning from the APG menu-button requirements, not a fetched citation.
- `aria-keyshortcuts` screen-reader support levels were not verified.

## 3. Notification bell with unread count badge

### Takeaway
Put the count into the bell button's accessible name in the form "Notifications, 6 unread" (label first, count second), hide the visual red bubble from assistive tech with `aria-hidden="true"`, and optionally announce new notifications through a polite live region rather than relying on the name change.

### Cited Findings
- MUI recommends labelling the element that owns the badge, e.g. "Inbox, 4 unread messages"; eBay's icon-button guidance gives "Watchlist (4 notifications)". — [MUI Badges](https://mui.com/demos/badges/); [eBay Evo icon button accessibility](https://opensource.ebay.com/evo-web/components/icon-button/accessibility)
- Inclusive Components bell example: `aria-labelledby="notifications-count notifications-label"` yields "3 notifications"; alternatively a visually hidden "Notifications" label plus a tooltip as description. — [Inclusive Components: Tooltips & Toggletips](https://inclusive-components.design/tooltips-toggletips/)
- A bare numeric badge with no label is an anti-pattern; PatternFly suggests adding screen-reader-only text such as "unread notifications". — [PatternFly Badge accessibility](https://patternfly.org/components/badge/accessibility)
- Alternative view: keep the name equal to the visible label and expose the count via `aria-describedby`, so voice-control users can say the visible label. — [WordPress Core Trac #65793](https://core.trac.wordpress.org/ticket/65793)
- Current code: the bell button has only `title="Notifications"`; the badge renders `99+`-capped numbers as plain text inside the button, so a screen reader would read something like "Notifications 6" only by accident of content, with no "unread" meaning. — [StudentLayout.vue ~2403-2419](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- Implementation: `:aria-label="unread > 0 ? (km ? `ការជូនដំណឹង, មិនទាន់អាន ${n}` : `Notifications, ${n} unread`) : (km ? 'ការជូនដំណឹង' : 'Notifications')"`, badge `<span aria-hidden="true">`, and `:aria-expanded="isNotificationsOpen"` + `aria-controls` for the drawer. Starting the name with "Notifications" keeps it compatible with voice control ("click Notifications"). For "99+" say "more than 99 unread".
- Live updates: when the count increases while the page is open, a visually hidden `<p role="status" aria-live="polite">` updated with "1 new notification" is the standard way to announce it; changing the button's `aria-label` alone is generally not announced unless focused (consistent with Inclusive Components' finding that label changes are not announced). Debounce so bursts do not spam announcements.

### Gaps
- No fetched primary source specifically on live-region announcements for badge counts; the live-region advice is an inference from general ARIA practice.

## 4. Touch target size (WCAG 2.5.8 / 2.5.5, Apple HIG, Material) — is 36 px OK?

### Takeaway
36x36 px passes WCAG 2.2 AA (2.5.8, 24x24 minimum) but is below WCAG AAA 2.5.5 (44x44), Apple (44x44 pt) and Material/Android (48x48 dp with 8 dp spacing). Keep the 36 px visual circle, but on touch devices enlarge the hit area to at least 44 px (invisible padding/pseudo-element) or increase spacing, and keep fewer round buttons on phones.

### Cited Findings
- SC 2.5.8 Target Size (Minimum), AA: "The size of the target for pointer inputs is at least 24 by 24 CSS pixels", with exceptions Spacing (24 px diameter circles centred on each undersized target must not intersect another target or circle), Equivalent, Inline, User Agent Control, Essential. — [W3C, Understanding SC 2.5.8](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html)
- The 24 px figure was chosen to cover all pointer types; touch research suggests larger sizes. SC 2.5.5 (AAA) uses "the larger 44 by 44 CSS pixel measure"; the Understanding doc encourages aiming for 2.5.5 for important controls, noting touchscreen users, one-handed users and people with tremors benefit. — [W3C, Understanding SC 2.5.8](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html)
- Apple: make controls "at least 44 points x 44 points so they can be accurately tapped with a finger." — [Apple Developer, UI Design Dos and Don'ts](https://developer.apple.com/design/tips)
- Google/Android accessibility: touch targets at least 48 dp x 48 dp, separated by 8 dp or more; padding around a smaller visible icon counts towards the 48 dp target. — [Google Accessibility Help, Touch target size](https://support.google.com/accessibility/android/answer/7101858)
- Current code: round buttons are `w-9 h-9` (36 px) with `gap-1.5` (6 px) on phones, `gap-2` (8 px) from `sm`. Connection and refresh are hidden below `sm`. — [StudentLayout.vue line ~381, ~2249](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- 36 px + 6 px gap = 42 px centre-to-centre on phones: passes 2.5.8 comfortably, misses Apple/Material/2.5.5. Cheapest fix without changing the look: add `before:absolute before:-inset-1 before:content-['']` (expands hit area to 44 px) only on coarse pointers, e.g. via a CSS rule `@media (pointer: coarse) { .topbar-btn::before { inset: -4px } }`, and raise the phone gap to 8 px. Alternatively use `size-11` (44 px) circles on phones and `size-9` from `lg`.
- Make sure expanded hit areas of neighbouring buttons do not overlap (overlap makes taps ambiguous); with 36 px circles, a 44 px hit area needs >= 8 px gap.
- The profile avatar (32 px image + `p-1` = 40 px) and the language button should get the same treatment.
- Tailwind v4.1 reportedly adds `pointer-coarse:` variants that would express the media query inline; verify in the Tailwind docs before relying on it (not checked in this session).

### Gaps
- Did not fetch the current m3.material.io accessibility page itself; the 48 dp figure comes from Google's Android accessibility help page.

## 5. Icon-only vs icon + label; which controls need visible labels; shortcut hints

### Takeaway
Only a few icons are close to universally understood (search magnifier, home, print); even the hamburger was "not there yet" in NN/g's research, and labels should not rely on hover. In the SPILMS top bar, search (magnifier) and the bell can stay icon-only with tooltip; theme, connection status, help/AI menu and refresh are ambiguous and should at least have accessible tooltips, and ideally visible labels where space allows (desktop pills, mobile drawer). Keep the pills (calendar, My courses, Progress, Smart Menu) as icon + text.

### Cited Findings
- Only a few icons have "mostly universal recognition": home, print, magnifying glass for search; the hamburger icon is "striving to become universally known" but is not there yet; heart/star are often misunderstood. — [NN/g, Icon Usability (Aurora Harley, 2014)](https://www.nngroup.com/articles/icon-usability/)
- "a text label must be present alongside an icon to clarify its meaning in that particular context"; even for standard icons "it's often safer to include a label"; "Icon labels should be visible at all times", especially in navigation. — [NN/g, Icon Usability](https://www.nngroup.com/articles/icon-usability/)
- "Don't rely on hover to reveal text labels": it raises interaction cost and "fails to translate well on touch devices." — [NN/g, Icon Usability](https://www.nngroup.com/articles/icon-usability/)
- 5-second rule: "if it takes you more than 5 seconds to think of an appropriate icon for something," the icon is unlikely to communicate the meaning. An unlabeled obscure icon drew no clicks in testing ("Obscure icon = wasted feature"). — [NN/g, Icon Usability](https://www.nngroup.com/articles/icon-usability/)
- Prefer permanently visible labels when there is space; tooltips are a fallback. — [Inclusive Components: Tooltips & Toggletips](https://inclusive-components.design/tooltips-toggletips/)

### Inferences
- Priority for SPILMS (round 36 px buttons): 
  - Icon-only OK with tooltip: Search (magnifier, universal) with "Ctrl K" hint in tooltip; Notifications (bell, widely conventional but not in NN/g's universal list); Menu ☰ (borderline; acceptable because it sits in the conventional top-left spot used by Gmail/YouTube, but tooltip "Main menu" needed).
  - Ambiguous, need tooltip + visible label elsewhere: Theme (sun/moon), Connection status (Wifi), Help/AI menu (current icon is a clipboard, `ClipboardList`, which fails the 5-second rule for "AI Support & tutorial"; a question-mark/life-buoy/sparkles icon would match better), Refresh (a page-level refresh is unusual in web apps; consider whether it is needed at all, or move into a menu).
- Keyboard shortcut hints belong in the visible tooltip ("ស្វែងរក · Ctrl K" / "Search · Ctrl K") and optionally `aria-keyshortcuts`; on macOS display "⌘K". Do not append "(Ctrl K)" to the `aria-label`.
- Fewer round buttons is also a usability improvement: 7 adjacent identical circles increase scanning cost; grouping (navigation / status / account) with a little more spacing between groups helps.

### Gaps
- NN/g's article is from 2014; no newer NN/g study on bell or sun/moon icon recognition was found in this session.

## 6. Duplicated sidebar collapse controls (« in the sidebar header + ☰ in the top bar on desktop)

### Takeaway
The reference products each expose ONE primary place to collapse the sidebar on desktop: Gmail/YouTube-style apps use the ☰ in the top-left of the top bar; Notion uses «/» in the sidebar; Jira uses a "Hide sidebar" control. Two adjacent controls with the same effect add clutter and invite "which one do I press?" doubts. Recommendation for SPILMS (the user already chose to show ☰ on desktop as the collapse/expand control): make ☰ the single sidebar toggle on all screen sizes and remove the « button from the sidebar header (or give « a different role, not a duplicate one). If both are kept, they must share the same name/icon semantics and state.

### Cited Findings
- Gmail: the three-line button in the upper-left (above Compose) shows the label "Main menu" on hover; it collapses/hides the left sidebar to an icon-only rail; hovering the icons temporarily reveals the full menu. (Third-party guides; behaviour has varied across Gmail versions.) — [Streak, New Gmail view sidebar guide](https://www.streak.com/post/everything-you-need-to-know-about-the-new-gmail-view-how-to-use-the-new-gmail-sidebar); [U-M Gmail: Hide and Unhide Main Menu](https://teamdynamix.umich.edu/TDClient/30/Portal/KB/Article/9528/U-M-Google-Gmail-How-to-Hide-and-Unhide-Main-Menu)
- Notion (official help): "Open and close your sidebar by clicking the `>>` and `<<` buttons", "Click the << icon to collapse or expand your sidebar", shortcut cmd/ctrl + `\`. The page does not mention a ☰ control. — [Notion Help, Navigate with the sidebar](https://www.notion.com/help/navigate-with-the-sidebar)
- Jira (new navigation): the sidebar can be resized or collapsed "from the Hide sidebar icon"; keyboard `[` collapses and `]` expands; Atlassian community posts report the expand/collapse button was hard to find and a user suggested labelling it "Collapse"/"Hide". (Search-result excerpts; full pages not retrieved.) — [Atlassian Support, Old vs new navigation in Jira](https://support.atlassian.com/navigation/docs/old-vs-new-navigation-in-jira/); [JRACLOUD-93862 ("[" shortcut)](https://jira.atlassian.com/browse/JRACLOUD-93862); [Atlassian Community, A full-height sidebar for better navigation](https://community.atlassian.com/forums/Navigation-Refresh-articles/A-full-height-sidebar-for-better-navigation/ba-p/3144347)
- Material: the navigation drawer is being deprecated in Material 3 Expressive in favour of an expanded navigation rail; Android adds `WideNavigationRail`/`ModalWideNavigationRail` with collapsed and expanded states. Older guidance: tapping the menu icon opens/closes the modal drawer; Material 2 said not to pair a rail with a permanent drawer. — [SAP Fiori for Android, M3 Navigation drawer usage](https://www.sap.com/design-system/fiori-design-android/v26-4/components/m3-standard-components/navigation-drawer/usage); [Android Developers, Navigation rail](https://developer.android.com/develop/ui/compose/components/navigation-rail); [Material 2, Navigation rail](https://m2.material.io/components/navigation-rail)
- Current code: sidebar header has Expand/Collapse buttons with `title` only ("ពង្រីកម៉ឺនុយ"/"បង្រួមម៉ឺនុយ"); top-bar ☰ (`onTopbarMenuClick`) collapses/expands the sidebar on `lg+` and opens the mobile drawer below `lg`. — [StudentLayout.vue ~1607, ~1640, ~412, ~2251](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- Why ☰ should be the survivor: (a) it is visible in both expanded and collapsed states and does not move, whereas « lives inside the element it hides; (b) it is the same control that opens the drawer on phones, so users learn one control for "navigation"; (c) the user already chose this behaviour; (d) it matches the Gmail/YouTube convention for top-bar apps.
- If « is kept for discoverability, give it a distinct role instead of a duplicate one, e.g. « only appears on hover of the sidebar header as a "pin/unpin" control, or only in the collapsed rail as a small » "expand" affordance; never show both « and ☰ at the same time with the same function.
- Whatever survives: fixed accessible name ("Main menu"/"ម៉ឺនុយមេ"), `aria-expanded` reflecting sidebar state, `aria-controls` on the sidebar `<nav id>`, remember state in `localStorage`, and consider a keyboard shortcut (Notion uses Ctrl+\, Jira uses [ ]).
- WCAG 3.2.4 Consistent Identification (AA) requires components with the same functionality to be identified consistently across pages; if two controls do the same thing, they should at least use the same label (currently « says "Collapse Sidebar" while ☰ uses `topbarMenuLabel`).

### Gaps
- Observed current behaviour of YouTube, Google Drive, GitHub, Linear and Microsoft 365 was not verified from sources in this session (training knowledge suggests YouTube's ☰ toggles a mini-guide and GitHub's ☰ opens a navigation dialog, but this is unsourced).
- WCAG 3.2.4 text was not fetched in this session ([W3C Understanding 3.2.4](https://www.w3.org/WAI/WCAG22/Understanding/consistent-identification.html)); cited from knowledge of the normative text.
- No usability study was found that measures harm from duplicated collapse controls specifically; the recommendation is based on product conventions and general consistency guidance.

## 7. Language switcher: flags vs language names (Khmer / English only)

### Takeaway
UX guidance consistently says flags represent countries, not languages; use the language name in its own script (autonym), optionally with a Globe/Languages icon. For a two-language site, the clearest pattern is a single button that shows the OTHER language's autonym as the action: "English" while viewing Khmer, "ខ្មែរ" while viewing English, plus `lang` attributes. A Cambodian flag for Khmer is low-ambiguity, but a US flag for English is the classic problem case (English is not American-only), so drop flags or at minimum pair them with text.

### Cited Findings
- "flags are specific to countries, but languages often cross borders." Use flags for country choices and text labels for language choices; flags are acceptable when sending users to country-specific local sites. — [Vitaly Friedman, Designing A Perfect Language Selector UX, Smashing Magazine (May 2022)](https://www.smashingmagazine.com/2022/05/designing-better-language-selector/)
- "when users select a language, usually it's better to always use the name of the language in its local format" (e.g. Deutsch, 中文); globe or translate icons can indicate locale choice; users expect the selector in the header (top-right) or footer. — [Smashing Magazine (2022)](https://www.smashingmagazine.com/2022/05/designing-better-language-selector/)
- Avoid language shorthands like "EN"/"DE" because "browsers also translate language shorthands", producing broken menus. — [Smashing Magazine (2022)](https://www.smashingmagazine.com/2022/05/designing-better-language-selector/)
- W3C i18n: "Translate the menu options into the target language" (write "français", not "French"); place the selector at or near the top, ideally top right for left-to-right scripts; globe icons "seem to be becoming more popular"; with only a handful of languages, put direct links on the page instead of a pull-down. (The fetched page did not discuss flags.) — [W3C Internationalization, Guidance on language selection/navigation](https://www.w3.org/International/questions/qa-navigation-select)
- Flags cause confusion because many countries have multiple languages and many languages span several countries; languages without a recognized flag get excluded. — [Localize, Why using flag icons can confuse your users](https://localizejs.com/articles/why-using-flag-icons-can-confuse-your-users); [SimpleLocalize, Flags in language selectors (2025)](https://simplelocalize.io/blog/posts/flags-as-language-in-language-selector/)
- Usersnap moved to a text-based switch after user testing; it argues flags are only worth using when the product differs by country rather than by language. — [Usersnap, Design a language switch](https://usersnap.com/blog/design-language-switch/amp/)
- Current code: the language button shows the CURRENT language's flag (`/images/flags/km.svg` or `en.svg`) with `alt` = "km"/"en"; the `title` describes the action ("Switch to English"). Because `img alt` provides the button content, the button's accessible name is effectively "km"/"en", while the visual shows state, not action. — [StudentLayout.vue ~2628-2639](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- Recommended SPILMS control (pill, fits existing `topbarPill` style): `<button type="button" :lang="other.code" :aria-label="...">` containing lucide `Languages` (or `Globe`) icon `aria-hidden` + text `English` (when km) / `ខ្មែរ` (when en). Accessible name e.g. "English – switch language to English" is unnecessary; simply "English" with `lang="en"` (and "ខ្មែរ" with `lang="km"`) is the common two-language pattern, optionally with a description "ប្ដូរភាសា / Change language" via tooltip/`aria-describedby`.
- If the team wants to keep a flag for brand/visual reasons, show it next to the autonym (never flag-only), and prefer showing the target language; a neutral globe is safer for English than the US flag.
- On narrow phones where a text pill does not fit, a 36-44 px round button with a short autonym ("EN" is discouraged by Smashing; "ខ្មែរ"/"En" or the globe icon + tooltip) is a fallback; the mobile drawer can also host a full "ភាសា / Language" row.
- Set `<html lang="km">`/`lang="en"` on switch so screen readers change voice; mark the autonym with its own `lang` so it is pronounced correctly.

### Gaps
- I could not find a W3C page that explicitly addresses flags (the W3C qa-navigation-select page, as fetched, did not mention them); NN/g-specific flag guidance and the GOV.UK/HMRC "language select" (English | Cymraeg) pattern were not retrieved in this session.
- No source specifically evaluates Khmer + English sites or Cambodian users' recognition of flags vs "ខ្មែរ".

## 8. Profile / avatar menu accessibility

### Takeaway
The avatar trigger should be a `<button>` whose accessible name includes the user's name and its purpose (e.g. "Account menu, Sok Dara"), with `aria-expanded` and either the APG menu-button semantics (`aria-haspopup="menu"` + full arrow-key menu) or a simpler disclosure (`aria-expanded` + `aria-controls`, list of links/buttons). The avatar image should be decorative (`alt=""`) when the name is visible or in the label.

### Cited Findings
- Menu button requirements: `aria-haspopup` = `menu`/`true`, `aria-expanded="true"` when open, optional `aria-controls`; Enter/Space open the menu and focus the first item; post-open keys follow the Menu pattern. — [W3C APG, Menu Button Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/menu-button/)
- When a button has a text name, the icon/image is usually hidden from assistive tech (`aria-hidden="true"`); name should match visible text (Label in Name). — [Sara Soueidan](https://www.sarasoueidan.com/blog/accessible-icon-buttons/)
- Interactive content (links/buttons) must not go in tooltips; use menu or dialog components. — [Inclusive Components: Tooltips & Toggletips](https://inclusive-components.design/tooltips-toggletips/)
- Current code: profile button has `aria-expanded` but no `aria-haspopup`/`aria-controls`; avatar `<img alt="Avatar">`; initials fallback `div`. — [StudentLayout.vue ~2643-2660](c:/xampp/htdocs/elms-db/resources/js/Layouts/StudentLayout.vue)

### Inferences
- Name: if the student name is visibly rendered next to the avatar (sm+), the button's content already names it; add visually hidden "Account menu / ម៉ឺនុយគណនី" before it. On phones where only the avatar shows, set `:aria-label="(km ? 'ម៉ឺនុយគណនី, ' : 'Account menu, ') + studentDisplayName"`. Change `alt="Avatar"` to `alt=""` and mark the initials div `aria-hidden="true"`.
- Behaviour common to all top-bar popups (profile, help, Smart Menu, connection, notifications, search): Escape closes and returns focus to the trigger; clicking outside closes; only one popup open at a time; focus moves into the popup on open when it contains actions.

### Gaps
- No fetched source on whether students' real names in accessible names raise privacy concerns on shared screens/screen-reader output; not considered a significant issue in the sources reviewed.
