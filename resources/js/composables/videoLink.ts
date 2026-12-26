export interface VideoLink { provider: 'youtube' | 'vimeo'; id: string; hash?: string }

/** The video behind a YouTube or Vimeo address, in any of the forms people paste; null for anything else. */
export function parseVideoLink(address?: string | null): VideoLink | null {
  let url: URL
  try {
    url = new URL((address || '').trim().replace(/^(?=(www\.|m\.)?(youtube|youtu\.be|vimeo|player\.vimeo))/, 'https://'))
  } catch {
    return null
  }
  const host = url.hostname.replace(/^(www|m|music)\./, '')
  const path = url.pathname.split('/').filter(Boolean)
  if (host === 'youtu.be' || host === 'youtube.com' || host === 'youtube-nocookie.com') {
    const id = host === 'youtu.be' ? path[0] : url.searchParams.get('v') || (['embed', 'shorts', 'live', 'v'].includes(path[0]) ? path[1] : '')
    return /^[\w-]{11}$/.test(id || '') ? { provider: 'youtube', id: id! } : null
  }
  if (host === 'vimeo.com' || host === 'player.vimeo.com') {
    const at = path.findIndex(part => /^\d{5,}$/.test(part))
    if (at < 0) return null
    const hash = url.searchParams.get('h') || (/^[0-9a-f]{8,}$/i.test(path[at + 1] || '') ? path[at + 1] : undefined)
    return { provider: 'vimeo', id: path[at], hash }
  }
  return null
}
