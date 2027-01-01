// Google and GitHub open in a small window of their own. The sign-in page stays open behind it, so it can greet the
// person by itself: a page that was left and opened again is kept silent by the browser until it is touched.
// The two talk through a channel, because Google and GitHub cut the direct link between a window and its opener.
const MARK = 'elms_signin_window'
const CHANNEL = 'elms-signin'

export interface Person { name: string; name_kh: string; photo: string | null; username?: string | null }
export interface SignedIn { ok: true; person: Person; to: string; isNew: boolean }
export interface Refused { ok: false; message: string }
type Result = SignedIn | Refused

/** @returns how to stop waiting; null where a window is not possible (phones, installed app, blocked): the page goes there itself. */
export function openSignIn(url: string, heard: (result: Result) => void): (() => void) | null {
  if (typeof BroadcastChannel === 'undefined' || !matchMedia('(pointer: fine) and (min-width: 768px)').matches || matchMedia('(display-mode: standalone)').matches) return null
  const id = `${Date.now()}-${Math.random().toString(36).slice(2)}`
  const width = 520
  const height = 680
  let opened: Window | null = null
  try {
    // A new window starts with a copy of this storage: that is how it knows whom to tell.
    sessionStorage.setItem(MARK, id)
    opened = window.open(url, '', `popup,width=${width},height=${height},left=${Math.round(screenX + (outerWidth - width) / 2)},top=${Math.round(screenY + Math.max(0, (outerHeight - height) / 2))}`)
  } catch { /* goes on below */ } finally {
    try { sessionStorage.removeItem(MARK) } catch { /* nothing was kept */ }
  }
  if (!opened) return null
  const channel = new BroadcastChannel(CHANNEL)
  channel.onmessage = ({ data }) => {
    if (data?.id !== id || !data.result) return
    channel.postMessage({ id, seen: true })
    channel.close()
    heard(data.result)
  }
  return () => channel.close()
}

const mark = () => { try { return sessionStorage.getItem(MARK) } catch { return null } }
export const isSignInWindow = () => typeof window !== 'undefined' && !!mark()

/** Tells the page behind and closes this window. @returns false when that page is gone, so that this one carries on alone. */
export async function report(result: Result): Promise<boolean> {
  const id = mark()
  if (!id) return false
  try { sessionStorage.removeItem(MARK) } catch { /* told once anyway */ }
  const channel = new BroadcastChannel(CHANNEL)
  const seen = await new Promise<boolean>((done) => {
    channel.onmessage = ({ data }) => { if (data?.id === id && data.seen) done(true) }
    setTimeout(() => done(false), 1500)
    channel.postMessage({ id, result })
  })
  channel.close()
  if (seen) window.close()
  return seen
}
