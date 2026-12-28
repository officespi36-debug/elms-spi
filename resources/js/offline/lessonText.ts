import { Marked } from 'marked'

const reader = new Marked({ gfm: true, breaks: false })
const TAGS = new Set('p br hr h1 h2 h3 h4 h5 h6 ul ol li strong b em i u s del code pre blockquote table thead tbody tr th td a img span div sub sup'.split(' '))
const DROP = new Set('script style iframe object embed template noscript svg math form input button textarea select link meta base title'.split(' '))

/** Lesson text as HTML with only plain formatting: no scripts, styles, forms or strange addresses. */
export const lessonHtml = (text: string): string => {
  if (!text.trim()) return ''
  const page = new DOMParser().parseFromString(reader.parse(text) as string, 'text/html')
  const clean = (node: Element) => {
    for (const child of Array.from(node.children)) {
      const tag = child.tagName.toLowerCase()
      if (DROP.has(tag)) { child.remove(); continue }
      clean(child)
      if (!TAGS.has(tag)) { child.replaceWith(...Array.from(child.childNodes)); continue }
      for (const { name, value } of Array.from(child.attributes)) {
        const safe = name === 'alt' || name === 'title' || (name === 'href' && /^(https?:|mailto:|\/(?!\/))/i.test(value)) || (name === 'src' && /^(https:|data:image\/(png|jpe?g|webp|gif);|\/(?!\/))/i.test(value))
        if (!safe) child.removeAttribute(name)
      }
      if (tag === 'a') { child.setAttribute('target', '_blank'); child.setAttribute('rel', 'noopener nofollow') }
      if (tag === 'table') { const box = page.createElement('div'); box.className = 'table-box'; child.replaceWith(box); box.append(child) }
    }
  }
  clean(page.body)
  return page.body.innerHTML
}
