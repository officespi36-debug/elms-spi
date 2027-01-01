import { labImage } from '@/Components/Student/Lab/work'
import { topicGlyph } from '@/Components/Student/Skill/skill'

/** Something to open next, on the dashboards and in the first plan. */
export interface PlanCard { kind: string; code?: string; km: string; en: string; href: string; why: { km: string; en: string }; ai?: boolean }

const IMAGES: Record<string, string> = { skill: 'practice', course: 'courses' }
/** The same picture as on the page it leads to. */
export const planImage = (card: PlanCard) => {
  if (card.code) return labImage(card.code)
  return (card.kind === 'skill' && topicGlyph(card.href.split('/').pop() ?? '')) || `/images/duo/${IMAGES[card.kind] ?? card.kind}.svg`
}
