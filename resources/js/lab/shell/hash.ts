/** A short text of numbers and letters for a content: the same content always gives the same one. */
export const hash = (text: string) => {
  let out = ''
  for (let seed = 0; out.length < 40; seed++) {
    let h = 0x811c9dc5 ^ (seed * 0x9e3779b1)
    for (let i = 0; i < text.length; i++) h = Math.imul(h ^ text.charCodeAt(i), 0x01000193)
    out += ((h ^ (h >>> 15)) >>> 0).toString(16).padStart(8, '0')
  }
  return out.slice(0, 40)
}
