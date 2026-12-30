import { needImage, type AwardState, type Need } from '@/Components/Student/Awards/awards'
import { t } from '@/Components/Student/Lab/work'

// One course from its first lesson to the certificate, as app/Services/CertificateAwardService.php tells it.
export interface WorkItem { id: number; title: string; kind: string; state: 'todo' | 'waiting' | 'returned' | 'scored'; score: number | null; pass: number; passed: boolean; href: string }
export interface CoursePath {
  enrolled: boolean; state: AwardState; needs: Need[]; pass_mark: number | null; work: WorkItem[]
  certificate_id: number | null; started_at: string | null; finished_at: string | null
}
export interface Step { key: string; image: string; name: string; note: string; done: boolean }

const names = () => ({ lessons: t('រៀនមេរៀន', 'Lessons'), quizzes: t('ធ្វើកម្រងសំណួរ', 'Quizzes'), assignments: t('ធ្វើកិច្ចការ', 'Assignments') })

export const stepsOf = (path: CoursePath): Step[] => {
  const nominated = path.state === 'nominated' || path.state === 'issued' || path.state === 'revoked'
  const steps: Step[] = path.needs.filter(need => need.key !== 'average').map(need => ({
    key: need.key, image: needImage(need.key), name: names()[need.key as 'lessons'], done: need.done,
    note: t(`${need.have} នៃ ${need.of}`, `${need.have} of ${need.of}`),
  }))
  return [
    ...steps,
    { key: 'teacher', image: 'people', name: t('គ្រូស្នើ', 'Teacher'), note: nominated ? t('ស្នើហើយ', 'Nominated') : t('ស្នើវិញ្ញាបនបត្រ', 'Nominates you'), done: nominated },
    { key: 'certificate', image: 'certificate', name: t('វិញ្ញាបនបត្រ', 'Certificate'), note: path.state === 'issued' ? t('ទទួលបានហើយ', 'Received') : t('រដ្ឋបាលអនុម័ត', 'School approves'), done: path.state === 'issued' },
  ]
}

export const kindName = (item: WorkItem) => ({ assignment: t('កិច្ចការ', 'Assignment'), post_test: t('តេស្តក្រោយរៀន', 'Post-test') })[item.kind] ?? t('កម្រងសំណួរ', 'Quiz')
export const workNote = (item: WorkItem) => {
  if (item.passed) return t(`ជាប់ ${Math.round(item.score!)}%`, `Passed ${Math.round(item.score!)}%`)
  if (item.state === 'waiting') return t('រង់ចាំគ្រូដាក់ពិន្ទុ', 'Waiting for your teacher')
  if (item.state === 'returned') return t('គ្រូសុំឲ្យកែ', 'Changes asked for')
  if (item.score !== null) return t(`បាន ${Math.round(item.score)}% ត្រូវការ ${item.pass}%`, `${Math.round(item.score)}%, needs ${item.pass}%`)
  return t('មិនទាន់ធ្វើ', 'To do')
}
