import { Marked } from 'marked'
import { aroundMath } from './math'

// The answer while it is being written. When it is complete, the server's own safe HTML takes its place.
const safe = (text: string) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const marked = new Marked({
  gfm: true,
  breaks: true,
  async: false,
  renderer: {
    html: () => '',
    image: ({ text }) => safe(text),
    link({ href, tokens }) {
      const words = this.parser.parseInline(tokens)
      return /^(?:https?:\/\/|mailto:|\/(?!\/))/i.test(href) ? `<a href="${safe(href)}">${words}</a>` : words
    },
  },
})
export const markdown = (text: string) => aroundMath(text, plain => marked.parse(plain) as string)
