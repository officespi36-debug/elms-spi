// A picture with a person's first letters, made in the browser: names are not sent to another site.
export function initialsPicture(name: string | null | undefined, background = '6366f1'): string {
  const words = (name || '?').trim().split(/\s+/).slice(0, 2)
  const letters = words.map(word => Array.from(word)[0] ?? '').join('').toUpperCase().replace(/[<>&"']/g, '') || '?'
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#${background}"/>`
    + `<text x="32" y="33" fill="#fff" font-family="Inter,'Noto Sans Khmer',sans-serif" font-size="26" text-anchor="middle" dominant-baseline="central">${letters}</text></svg>`
  return `data:image/svg+xml,${encodeURIComponent(svg)}`
}
