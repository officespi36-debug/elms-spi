---
name: verify
description: How to see a SPILMS student/teacher page running with a logged-in user (local build = live build) and drive it in headless Chrome
---

# Verify a page in the running app

Live pages behind login (`/student/...`) cannot be opened on spilms.tech without credentials.
Render them locally against the committed build instead; prove local == live by comparing
`https://spilms.tech/build/manifest.json` with `public/build/manifest.json` (`cmp`), and
request every added/modified `public/` file of the commit (`git show --no-renames --name-only --diff-filter=AM`).

## Launch
1. `npm run build` if Vue/CSS changed (local `php artisan test` does not work on XAMPP PHP 8.2).
2. Move a stale `public/hot` aside (dev server is usually dead; pages would load from it). Restore it afterwards.
3. `php artisan serve --port=8124` (background).
4. Mint a session cookie for the seed student `student@elms.com` with a throwaway PHP script:
   bootstrap the app, refuse unless `config('database.connections.mysql.host') === '127.0.0.1'`,
   start `app('session')->driver()` with a random id, put `Auth::guard('web')->getName()` = user id and
   `password_hash_web` = `Auth::guard('web')->hashPasswordForCookie(...)`, save, and output
   `rawurlencode(encrypt(CookieValuePrefix::create($name, key).$id, false))` as the `elms-session` cookie.
   Delete the session row when done.

## Drive
- Chrome headless via CDP (`chrome.exe --headless=new --remote-debugging-port=...`), Node 26 has a global `WebSocket`.
- Set the cookie with `Network.setCookie` for `http://127.0.0.1:8124`.
- Language/theme: `localStorage.elms_lang` (`km`/`en`), `localStorage.theme` + `<html class="dark">`.
  Browse view mode: `localStorage.elms_courses_view`.
- The user's PC has reduced motion on: emulate `prefers-reduced-motion: reduce` (`Emulation.setEmulatedMedia`)
  to see what they see; only `.nav-motion` elements keep transitions.
- Click with `Input.dispatchMouseEvent` at element centres (real hit-testing), type with `Input.insertText`, Tab/Enter/Escape with `Input.dispatchKeyEvent`.

## Gotchas
- Reading UI state right after a click: Vue state that uses `Object.prototype.hasOwnProperty.call(reactiveObj, k)` does not re-render (untracked). Check the DOM, not only the network.
- Clicks that write data (wishlist, enroll) hit the local DB: put things back afterwards.
