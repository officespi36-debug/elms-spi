import { BookOpen, CodeXml, Database, HeartHandshake, Languages, Palette, Palmtree, Sprout } from 'lucide-vue-next'

// Keys match `iconType` from the dashboard controller.
const ICONS: Record<string, any> = {
  code: CodeXml,
  english: Languages,
  tourism: Palmtree,
  agriculture: Sprout,
  social_work: HeartHandshake,
  db: Database,
  design: Palette,
}
const WORDS: Array<[RegExp, string]> = [
  [/english|language|literature/i, 'english'],
  [/agri|plant|crop|farm/i, 'agriculture'],
  [/touris|hotel|hospitality/i, 'tourism'],
  [/social|community/i, 'social_work'],
  [/database|sql/i, 'db'],
  [/design|\bui\b/i, 'design'],
  [/program|web|software|network|computer|technology|python|java/i, 'code'],
]

export const courseIcon = (type?: string | null) => ICONS[type || ''] || BookOpen
// For pages that only know the English course title and major.
export const courseIconFromText = (text: string) => courseIcon(WORDS.find(([re]) => re.test(text))?.[1])
