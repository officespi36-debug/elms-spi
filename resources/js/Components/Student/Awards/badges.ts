import { Award, BookOpen, Briefcase, ClipboardCheck, Clock3, Dumbbell, Flame, FlaskConical, GraduationCap, Library, Star, SquareCheckBig, UserCheck, type LucideIcon } from 'lucide-vue-next'
import type { Text } from '@/Components/Student/Lab/work'

// The limits are kept by app/Services/BadgeService.php; here are the names, the pictures and where to go.
export interface Badge { key: string; have: number; of: number; earned_at: string | null }
interface Look { name: Text; how: Text; icon: LucideIcon; from: string; to: string; href: string }

export const BADGES: Record<string, Look> = {
  'first-lesson': { name: { km: 'មេរៀនដំបូង', en: 'First lesson' }, how: { km: 'រៀនចប់មេរៀនទី ១', en: 'Finish your first lesson' }, icon: BookOpen, from: '#5CC8FF', to: '#2F6BF2', href: '/student/my-courses/enrolled' },
  'lessons-25': { name: { km: 'អ្នកអានមេរៀន', en: 'Lesson reader' }, how: { km: 'រៀនចប់ ២៥ មេរៀន', en: 'Finish 25 lessons' }, icon: Library, from: '#4AD9C4', to: '#1C8FD6', href: '/student/my-courses/enrolled' },
  'streak-7': { name: { km: 'រៀន ៧ ថ្ងៃជាប់គ្នា', en: '7 days in a row' }, how: { km: 'រៀនរាល់ថ្ងៃ ៧ ថ្ងៃជាប់គ្នា', en: 'Study every day for a week' }, icon: Flame, from: '#FFB52E', to: '#EE4B2B', href: '/student/my-courses/enrolled' },
  'hours-20': { name: { km: '២០ ម៉ោងសិក្សា', en: '20 study hours' }, how: { km: 'រៀនសរុប ២០ ម៉ោង', en: 'Study for 20 hours in total' }, icon: Clock3, from: '#8FA2FF', to: '#5B3DF0', href: '/student/progress/learning-time' },
  'quiz-5': { name: { km: 'ជើងខ្លាំងសំណួរ', en: 'Quiz solver' }, how: { km: 'ប្រឡងជាប់ ៥ កម្រងសំណួរ', en: 'Pass 5 quizzes' }, icon: SquareCheckBig, from: '#C08BFF', to: '#7A35E8', href: '/student/quizzes/practice' },
  'perfect-quiz': { name: { km: 'ពិន្ទុពេញ', en: 'Full marks' }, how: { km: 'បាន ១០០% ក្នុងកម្រងសំណួរមួយ', en: 'Score 100% in a quiz' }, icon: Star, from: '#FFD04A', to: '#F0801A', href: '/student/quizzes/practice' },
  'assignments-5': { name: { km: 'ដៃឯកកិច្ចការ', en: 'Task finisher' }, how: { km: 'មាន ៥ កិច្ចការដែលគ្រូដាក់ពិន្ទុ', en: 'Have 5 assignments marked' }, icon: ClipboardCheck, from: '#FF9B7A', to: '#E23D6D', href: '/student/assignments' },
  'attendance-20': { name: { km: 'មករៀនទៀងទាត់', en: 'Always present' }, how: { km: 'មករៀន ២០ លើក', en: 'Attend 20 classes' }, icon: UserCheck, from: '#7FD98A', to: '#1E9E6A', href: '/student/attendance' },
  'skills-10': { name: { km: 'អ្នកហ្វឹកហាត់', en: 'Skill trainer' }, how: { km: 'បញ្ចប់លំហាត់ជំនាញ ១០ លើក', en: 'Complete 10 skill exercises' }, icon: Dumbbell, from: '#FF8FC4', to: '#C22BA8', href: '/student/skill-practice' },
  'labs-3': { name: { km: 'អ្នកពិសោធន៍', en: 'Lab explorer' }, how: { km: 'មានការងារអនុវត្ត ៣ ដែលបានពិន្ទុ', en: 'Have 3 lab works graded' }, icon: FlaskConical, from: '#6FE3A1', to: '#0F8F9C', href: '/student/practice-lab' },
  'portfolio-1': { name: { km: 'ស្នាដៃដំបូង', en: 'First project' }, how: { km: 'គ្រូអនុម័តគម្រោង ១ ក្នុងសំណុំស្នាដៃ', en: 'Have a portfolio project approved' }, icon: Briefcase, from: '#F2B36B', to: '#B45A1E', href: '/student/portfolio' },
  'course-1': { name: { km: 'បញ្ចប់វគ្គដំបូង', en: 'First course finished' }, how: { km: 'រៀនចប់វគ្គសិក្សា ១', en: 'Finish a course' }, icon: GraduationCap, from: '#6F8BFF', to: '#2A3FC4', href: '/student/my-courses/enrolled' },
  'certificate-1': { name: { km: 'ទទួលវិញ្ញាបនបត្រ', en: 'Certified' }, how: { km: 'ទទួលវិញ្ញាបនបត្រដំបូង', en: 'Receive your first certificate' }, icon: Award, from: '#FFC24A', to: '#C98A12', href: '/student/certificates/my-certificates?tab=eligibility' },
}
