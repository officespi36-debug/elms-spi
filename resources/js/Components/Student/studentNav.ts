import type { NavGlyphName } from '@/Components/Student/navGlyphs'

export interface NavItem {
  key: string
  name: string
  khName: string
  href: string
  icon: NavGlyphName
  badge?: string
}

export interface NavSection {
  key: string
  label: string
  items: NavItem[]
}

export interface NavGroup {
  key: string
  name: string
  khName: string
  // Stays at the foot of the sidebar, outside the scrolling list.
  pinned?: boolean
  items: NavItem[]
}

// The 18 student features, in the order of the master requirements (v4.2).
export const STUDENT_NAV: NavGroup[] = [
  {
    key: 'overview', name: 'Overview', khName: 'ទូទៅ',
    items: [
      { key: 'dashboard', name: 'Student Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/student/dashboard', icon: 'squares-four' },
    ],
  },
  {
    key: 'learning', name: 'Learning', khName: 'ការសិក្សា',
    items: [
      { key: 'explore', name: 'Explore Courses', khName: 'ស្វែងរកវគ្គសិក្សា', href: '/student/browse', icon: 'magnifying-glass' },
      { key: 'myCourses', name: 'My Courses', khName: 'វគ្គសិក្សារបស់ខ្ញុំ', href: '/student/my-courses/enrolled', icon: 'books' },
      { key: 'progress', name: 'Learning Progress', khName: 'វឌ្ឍនភាពការសិក្សា', href: '/student/progress/learning-time', icon: 'chart-line-up' },
    ],
  },
  {
    key: 'assessment', name: 'Assessment & Practice', khName: 'ការវាយតម្លៃ និងអនុវត្ត',
    items: [
      { key: 'assignments', name: 'Assignments', khName: 'កិច្ចការសិក្សា', href: '/student/assignments', icon: 'note-pencil' },
      { key: 'quizzes', name: 'Quizzes & Exams', khName: 'កម្រងសំណួរ និងប្រឡង', href: '/student/quizzes/practice', icon: 'question' },
      { key: 'results', name: 'My Results', khName: 'លទ្ធផលរបស់ខ្ញុំ', href: '/student/quizzes/scores', icon: 'trophy' },
      { key: 'skillPractice', name: 'Skill Practice', khName: 'អនុវត្តជំនាញ', href: '/student/skill-practice', icon: 'barbell' },
    ],
  },
  {
    key: 'ai', name: 'AI Learning', khName: 'ការរៀនជាមួយ AI',
    items: [
      { key: 'aiAssistant', name: 'AI Assistant', khName: 'ជំនួយការ AI', href: '/student/ai-tutor/chat', icon: 'brain' },
      { key: 'aiRecommendations', name: 'AI Study Recommendations', khName: 'ការណែនាំសិក្សា AI', href: '/student/ai-path/recommended', icon: 'lightbulb' },
    ],
  },
  {
    key: 'class', name: 'Class & Communication', khName: 'ថ្នាក់រៀន និងទំនាក់ទំនង',
    items: [
      { key: 'calendar', name: 'Schedule & Calendar', khName: 'កាលវិភាគ និងប្រតិទិន', href: '/student/calendar', icon: 'calendar-dots' },
      { key: 'notifications', name: 'Notifications', khName: 'ការជូនដំណឹង', href: '/student/notifications', icon: 'bell' },
      { key: 'communication', name: 'Communication', khName: 'ទំនាក់ទំនង', href: '/student/discussions', icon: 'chats-circle' },
      { key: 'resources', name: 'Learning Resources', khName: 'ធនធានសិក្សា', href: '/student/content', icon: 'folder-open' },
      { key: 'attendance', name: 'Attendance', khName: 'វត្តមានសិក្សា', href: '/student/attendance', icon: 'user-check' },
    ],
  },
  {
    key: 'account', name: 'Account', khName: 'គណនី',
    items: [
      { key: 'profile', name: 'Student Profile', khName: 'ព័ត៌មានផ្ទាល់ខ្លួន', href: '/student/profile', icon: 'identification-card' },
    ],
  },
  {
    key: 'support', name: 'Settings & Support', khName: 'ការកំណត់ និងជំនួយ', pinned: true,
    items: [
      { key: 'settings', name: 'Settings', khName: 'ការកំណត់', href: '/student/profile?tab=security', icon: 'gear-six' },
      { key: 'help', name: 'Help & Support', khName: 'ជំនួយ និងការគាំទ្រ', href: '/student/discussions/tickets', icon: 'lifebuoy' },
    ],
  },
]

// Which feature each address belongs to. The longest matching path wins.
const NAV_PATHS: Record<string, string> = {
  '/student/browse': 'explore',
  '/student/my-courses/browse': 'explore',
  '/student/my-courses': 'myCourses',
  '/student/courses': 'myCourses',
  '/student/learn': 'myCourses',
  '/student/progress': 'progress',
  '/student/assignments': 'assignments',
  '/student/quizzes/assignments': 'assignments',
  '/student/simulations': 'assignments',
  '/student/simulation-attempts': 'assignments',
  '/student/quizzes': 'quizzes',
  '/student/quiz': 'quizzes',
  '/student/quizzes/scores': 'results',
  '/student/certificates': 'results',
  '/student/skill-practice': 'skillPractice',
  '/student/practice-lab': 'skillPractice',
  '/student/ai-tutor': 'aiAssistant',
  '/student/ai-path': 'aiRecommendations',
  '/student/calendar': 'calendar',
  '/student/notifications': 'notifications',
  '/student/discussions': 'communication',
  '/student/discussions/tickets': 'help',
  '/student/discussions/faq': 'help',
  '/student/content': 'resources',
  '/student/materials': 'resources',
  '/student/learning-content': 'resources',
  '/student/attendance': 'attendance',
  '/student/profile': 'profile',
}

export const navKeyOf = (url: string): string | null => {
  const [path, query = ''] = url.split('#')[0].split('?')
  if (path === '/student/profile' && new URLSearchParams(query).get('tab') === 'security') return 'settings'
  if (path === '/student' || path === '/student/dashboard') return 'dashboard'
  let best = ''
  for (const prefix of Object.keys(NAV_PATHS)) {
    if (prefix.length > best.length && (path === prefix || path.startsWith(`${prefix}/`))) best = prefix
  }
  return best ? NAV_PATHS[best] : null
}
