import type { NavGlyphName } from '@/Components/Student/navGlyphs'

export interface NavPage {
  key: string
  name: string
  khName: string
  href: string
  icon: NavGlyphName
  badge?: string
  // Permission of the Student role (Admin > Roles & Permissions) this row needs. None: always shown.
  permission?: string
}

// A menu row: a page of its own (href), or a section that opens its pages (children).
export interface NavItem extends Omit<NavPage, 'href'> {
  href?: string
  children?: NavPage[]
  // Stays at the foot of the sidebar, outside the scrolling list.
  pinned?: boolean
}

// All 18 student features of the master requirements, grouped under 8 menus.
export const STUDENT_NAV: NavItem[] = [
  { key: 'dashboard', name: 'Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/student/dashboard', icon: 'squares-four' },
  {
    key: 'myLearning', name: 'My Learning', khName: 'ការសិក្សា', icon: 'graduation-cap',
    children: [
      { key: 'explore', name: 'Explore Courses', khName: 'ស្វែងរកវគ្គសិក្សា', href: '/student/browse', icon: 'magnifying-glass', permission: 'View Courses' },
      { key: 'myCourses', name: 'My Courses', khName: 'វគ្គសិក្សារបស់ខ្ញុំ', href: '/student/my-courses/enrolled', icon: 'books', permission: 'View Courses' },
      { key: 'progress', name: 'Learning Progress', khName: 'វឌ្ឍនភាពការសិក្សា', href: '/student/progress/learning-time', icon: 'chart-line-up', permission: 'View Own Analytics' },
      { key: 'skillPractice', name: 'Skill Practice', khName: 'អនុវត្តជំនាញ', href: '/student/skill-practice', icon: 'barbell' },
      { key: 'resources', name: 'Learning Resources', khName: 'ធនធានសិក្សា', href: '/student/content', icon: 'folder-open', permission: 'Download Content' },
    ],
  },
  {
    key: 'assessment', name: 'Assessment', khName: 'ការវាយតម្លៃ', icon: 'clipboard-text',
    children: [
      { key: 'assignments', name: 'Assignments', khName: 'កិច្ចការសិក្សា', href: '/student/assignments', icon: 'note-pencil' },
      { key: 'quizzes', name: 'Quizzes & Exams', khName: 'កម្រងសំណួរ និងប្រឡង', href: '/student/quizzes/practice', icon: 'question', permission: 'Take Quiz' },
      { key: 'results', name: 'My Results', khName: 'លទ្ធផលរបស់ខ្ញុំ', href: '/student/quizzes/scores', icon: 'trophy' },
    ],
  },
  {
    key: 'aiLearning', name: 'AI Learning', khName: 'ការរៀនជាមួយ AI', icon: 'brain',
    children: [
      { key: 'aiAssistant', name: 'AI Assistant', khName: 'ជំនួយការ AI', href: '/student/ai-tutor/chat', icon: 'chat-circle-dots' },
      { key: 'aiRecommendations', name: 'AI Study Recommendations', khName: 'ការណែនាំសិក្សា AI', href: '/student/ai-path/recommended', icon: 'lightbulb' },
    ],
  },
  {
    key: 'schedule', name: 'Schedule & Attendance', khName: 'កាលវិភាគ និងវត្តមាន', icon: 'calendar-dots',
    children: [
      { key: 'calendar', name: 'Schedule & Calendar', khName: 'កាលវិភាគ និងប្រតិទិន', href: '/student/calendar', icon: 'calendar-dots' },
      { key: 'attendance', name: 'Attendance', khName: 'វត្តមានសិក្សា', href: '/student/attendance', icon: 'user-check' },
    ],
  },
  {
    key: 'communication', name: 'Communication', khName: 'ទំនាក់ទំនង', icon: 'chats-circle',
    children: [
      { key: 'notifications', name: 'Notifications', khName: 'ការជូនដំណឹង', href: '/student/notifications', icon: 'bell' },
      { key: 'messages', name: 'Messages & Community', khName: 'សារ និងក្រុមសិក្សា', href: '/student/discussions', icon: 'chat-circle-dots' },
    ],
  },
  {
    key: 'account', name: 'My Account', khName: 'គណនីរបស់ខ្ញុំ', icon: 'user-circle', pinned: true,
    children: [
      { key: 'profile', name: 'Student Profile', khName: 'ព័ត៌មានផ្ទាល់ខ្លួន', href: '/student/profile', icon: 'identification-card' },
      { key: 'settings', name: 'Settings', khName: 'ការកំណត់', href: '/student/profile?tab=security', icon: 'gear-six' },
    ],
  },
  { key: 'help', name: 'Help & Support', khName: 'ជំនួយ និងការគាំទ្រ', href: '/student/discussions/tickets', icon: 'lifebuoy', pinned: true },
]

// The server refuses closed addresses too (app/Support/FeatureAccess.php); keep the two in step.
// The menu for the permissions the Admin saved for students; null means none were saved, so all is shown.
// A section left without pages goes too.
export const studentNavFor = (permissions: string[] | null): NavItem[] => {
  if (!permissions) return STUDENT_NAV
  const allowed = (row: { permission?: string }) => !row.permission || permissions.includes(row.permission)
  return STUDENT_NAV
    .filter(allowed)
    .map(item => (item.children ? { ...item, children: item.children.filter(allowed) } : item))
    .filter(item => !item.children || item.children.length > 0)
}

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
  '/student/discussions': 'messages',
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

// Whether the student may open the feature behind an address (used to skip closed pages in advance loading).
export const canOpen = (href: string, permissions: string[] | null): boolean => {
  const key = navKeyOf(href)
  const row = STUDENT_NAV.flatMap(item => item.children ?? []).find(page => page.key === key)
  return !permissions || !row?.permission || permissions.includes(row.permission)
}
