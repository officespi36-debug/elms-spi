const ADDRESS = /^(https?:\/\/\S+|(?:[a-z0-9-]+\.)+[a-z]{2,}(?::\d+)?(?:[/?#]\S*)?)$/i

/** What was typed in the link box, line by line. Web addresses can be opened; anything else is shown as text. */
export const workLinks = (text?: string | null) => (text ?? '').split(/\r?\n/).map(line => line.trim()).filter(Boolean).flatMap((line) => {
  const words = line.split(/\s+/)
  const parts = words.every(word => ADDRESS.test(word)) ? words : [line]
  return parts.map(part => ({ text: part, url: ADDRESS.test(part) ? (/^https?:\/\//i.test(part) ? part : `https://${part}`) : null }))
})
