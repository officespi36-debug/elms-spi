// Keys match `iconType` from the dashboard controller; pictures are in public/images/glyphs (our own drawings).
const PICTURES: Record<string, string> = {
  code: 'code',
  english: 'english',
  tourism: 'tourism',
  agriculture: 'agriculture',
  social_work: 'social',
  db: 'database',
  design: 'design',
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

// Pages that do not know the type pass the English course title and major.
export const coursePicture = (type: string | null | undefined, text: string) =>
  `/images/glyphs/${PICTURES[type || WORDS.find(([re]) => re.test(text))?.[1] || ''] || 'courses'}.svg`

// Real technology logos in public/images/tech (gilbarbara/logos, CC0). Matched on the English title.
const LOGOS: Array<[RegExp, string]> = [
  [/\bvue\b/i, 'vue'],
  [/laravel/i, 'laravel'],
  [/flutter/i, 'flutter'],
  [/python/i, 'python'],
  [/\bjava\b/i, 'java'],
  [/typescript/i, 'typescript'],
  [/tailwind/i, 'tailwind'],
  [/postgres/i, 'postgresql'],
  [/mysql/i, 'mysql'],
  [/\bc programming\b/i, 'c'],
]
export const courseLogo = (title: string) => {
  const name = LOGOS.find(([re]) => re.test(title))?.[1]
  return name ? `/images/tech/${name}.svg` : null
}
