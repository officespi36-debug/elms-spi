// SPILMS service worker. It does one thing: when there is no internet, it opens the Offline Learning
// page a student kept on this device (resources/js/offline/shell.ts fills the cache). While there is
// internet, every page and every answer comes from the server, so nothing old is ever shown.
const SHELL = 'elms-offline-shell'
const PAGE = '/student/offline'

self.addEventListener('install', () => self.skipWaiting())

self.addEventListener('activate', event => event.waitUntil((async () => {
  // Pages start loading while this worker wakes up.
  await self.registration.navigationPreload?.enable()
  // Left by the first version.
  for (const name of await caches.keys()) if (/^(workbox-|google-fonts-cache|images-cache|media-storage-cache|api-offline-cache)/.test(name)) await caches.delete(name)
  await self.clients.claim()
})()))

self.addEventListener('fetch', event => {
  const { request } = event
  const url = new URL(request.url)
  if (request.method !== 'GET' || url.origin !== self.location.origin) return
  if (request.mode === 'navigate') event.respondWith(page(event, url))
  else if (/^\/(build\/assets|images)\/|^\/user\/\d+\/avatar$|^\/pwa-\d+\.png$/.test(url.pathname)) event.respondWith(file(request))
})

async function page(event, url) {
  try {
    return (await event.preloadResponse) || await fetch(event.request)
  } catch (error) {
    const kept = await (await caches.open(SHELL)).match(PAGE)
    if (kept) return url.pathname === PAGE ? kept : Response.redirect(PAGE)
    return new Response(NOTHING, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } })
  }
}

async function file(request) {
  try {
    return await fetch(request)
  } catch (error) {
    const kept = await caches.match(request, { cacheName: SHELL })
    if (kept) return kept
    throw error
  }
}

const NOTHING = `<!doctype html><html lang="km"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SPILMS</title>
<style>:root{color-scheme:light dark}body{margin:0;min-height:100vh;display:grid;place-items:center;font:16px/1.8 system-ui,"Khmer OS","Noto Sans Khmer",sans-serif;background:Canvas;color:CanvasText}main{max-width:28rem;padding:2rem;text-align:center}h1{font-size:1.4rem;font-weight:600;margin:0 0 .5rem}p{margin:0 0 .5rem;opacity:.8}button{margin-top:1rem;font:inherit;padding:.6rem 1.6rem;border-radius:.7rem;border:1px solid;background:none;color:inherit;cursor:pointer}</style>
<main><h1>គ្មានអ៊ីនធឺណិត</h1><p>សូមពិនិត្យការតភ្ជាប់របស់អ្នក រួចសាកម្តងទៀត។</p><p lang="en">No internet. Check your connection and try again.</p><button onclick="location.reload()">សាកម្តងទៀត · Try again</button></main></html>`
