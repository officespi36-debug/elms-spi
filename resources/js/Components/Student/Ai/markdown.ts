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
// Each step of an exercise stands apart, as in AiTutorChatService::sanitizeAssistantText.
const apart = (text: string) => text.replace(/^\*\*((?:ជំហានទី|របៀបទី|Step|Method)\s*[0-9០-៩]+\s*[៖:])[ \t]*(\S[^\n]*?)\*\*[ \t]*$/gm, '**$1** $2').replace(/^\*\*((?:[ក-អ]|[a-z]|\d{1,2})[.)] [^\n]+?)\*\*[ \t]*$(?=\s*\*\*(?:ជំហានទី|របៀបទី|គេឲ្យ|គេឱ្យ|Step|Method|Given))/gm, '### $1').replace(/^(?:> ?)?(ផ្ទៀងផ្ទាត់|គេឲ្យ|គេឱ្យ|រក|ចម្លើយ)៖/gm, '**$1៖**').replace(/([^\n])\n(?=\*\*(?:ជំហានទី|របៀបទី|Method \d|ផ្ទៀងផ្ទាត់|គេឲ្យ|គេឱ្យ|រក៖|Given|Find:|Step \d|Check))/g, '$1\n\n').replace(/\n+(?:> ?)?(?=\*\*(?:ចម្លើយ|Answer)[៖:])/g, '\n\n> ')
export const markdown = (text: string) => aroundMath(apart(text), plain => marked.parse(plain) as string)
