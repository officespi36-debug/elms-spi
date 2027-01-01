/**
 * The Offline Learning page itself, kept on the device so that it opens without internet.
 * public/sw.js serves it from this cache; everything else always comes from the network.
 */
const CACHE = 'elms-offline-shell'
const PAGE = '/student/offline'
const MARK = 'spilms_offline_shell'
const START = ['resources/js/app.ts', 'resources/css/app.css', 'resources/js/Pages/Student/Offline/Index.vue']
const IMAGES = ['/images/elms-logo.svg', '/pwa-192.png', ...['download', 'saved', 'install', 'history', 'lesson', 'video', 'document', 'courses', 'offline', 'phone', 'id-card', 'sign-out'].map(name => `/images/glyphs/${name}.svg`), ...['courses', 'lesson', 'document', 'id-card', 'sign-out', 'bell'].map(name => `/images/duo/${name}.svg`)]

interface Piece { file: string; css?: string[]; assets?: string[]; imports?: string[] }

/** Our worker looks after the whole site; the older one only looked after /build/ and is retired. */
export const startWorker = async () => {
  if (!('serviceWorker' in navigator)) return
  try {
    for (const old of await navigator.serviceWorker.getRegistrations()) if (new URL(old.scope).pathname !== '/') await old.unregister()
    await navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' })
    indexedDB.deleteDatabase('elms-offline') // of the first version, which could never be opened again
  } catch {}
}

const mark = () => { try { return localStorage.getItem(MARK) ?? '' } catch { return '' } }
const setMark = (value: string) => { try { value ? localStorage.setItem(MARK, value) : localStorage.removeItem(MARK) } catch {} }

/** Keeps the page of this version of the site. Returns whether it can be opened offline now. */
export const saveShell = async (version: string, user: number, pictures: string[] = []): Promise<boolean> => {
  if (!('caches' in window) || !('serviceWorker' in navigator)) return false
  const wanted = `${version}:${user}`
  const cache = await caches.open(CACHE)
  if (mark() === wanted && await cache.match(PAGE)) return true
  try {
    const [page, manifest] = await Promise.all([
      fetch(PAGE, { credentials: 'same-origin', headers: { Accept: 'text/html' }, cache: 'no-store' }),
      fetch(`/build/manifest.json?v=${encodeURIComponent(version)}`, { cache: 'no-store' }).then(r => r.json() as Promise<Record<string, Piece>>),
    ])
    if (!page.ok || page.redirected) return false
    const files = new Set<string>([...IMAGES, ...pictures])
    const seen = new Set<string>()
    const walk = (key: string) => {
      const piece = manifest[key]
      if (!piece || seen.has(key)) return
      seen.add(key)
      for (const file of [piece.file, ...(piece.css ?? []), ...(piece.assets ?? [])]) if (!/\.(woff|ttf|eot)$/.test(file)) files.add(`/build/${file}`)
      piece.imports?.forEach(walk)
    }
    START.forEach(walk)
    // The hashed files are in the browser already, so this is quick. A picture may be missing; the page's own code may not.
    await Promise.all([...files].map(async url => {
      const answer = await fetch(url)
      if (answer.ok) await cache.put(url, answer)
      else if (/\.(js|css)$/.test(url)) throw new Error(url)
    }))
    await cache.put(PAGE, page)
    for (const old of await cache.keys()) { const path = new URL(old.url).pathname; if (path !== PAGE && !files.has(path) && !files.has(path + new URL(old.url).search)) await cache.delete(old) }
    setMark(wanted)
    return true
  } catch { return false }
}

/** After a new version of the site, the kept page is renewed; only for students who keep it. */
export const refreshShell = (version: string, user: number) => { if (mark() && mark() !== `${version}:${user}`) saveShell(version, user) }

/** The kept page shows the student's name, so it goes when they sign out. */
export const forgetShell = async () => { setMark(''); try { await caches.delete(CACHE) } catch {} }
