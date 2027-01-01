import { labImage } from '@/Components/Student/Lab/work'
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
  // Shown instead of the drawing of the key.
  image?: string
  // One step further in: belongs to the page above it.
  nested?: boolean
}

// A menu row: a page of its own (href), or a section that opens its pages (children).
export interface NavItem extends Omit<NavPage, 'href'> {
  href?: string
  children?: NavPage[]
  // Stays at the foot of the sidebar, outside the scrolling list.
  pinned?: boolean
}

// The 21 student features, grouped by section. One section opens at a time, so the menu stays short.
export const STUDENT_NAV: NavItem[] = [
  { key: 'dashboard', name: 'Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/student/dashboard', icon: 'squares-four' },
  {
    key: 'myLearning', name: 'My Learning', khName: 'ការសិក្សារបស់ខ្ញុំ', icon: 'graduation-cap',
    children: [
      { key: 'myCourses', name: 'My Learning & Courses', khName: 'វគ្គសិក្សារបស់ខ្ញុំ', href: '/student/my-courses/enrolled', icon: 'books', permission: 'View Courses' },
      { key: 'assignments', name: 'Assignments', khName: 'កិច្ចការសិក្សា', href: '/student/assignments', icon: 'note-pencil' },
      { key: 'quizzes', name: 'Quizzes & Exams', khName: 'កម្រងសំណួរ និងការប្រឡង', href: '/student/quizzes/practice', icon: 'question', permission: 'Take Quiz' },
      { key: 'results', name: 'My Results', khName: 'លទ្ធផលរបស់ខ្ញុំ', href: '/student/quizzes/scores', icon: 'trophy' },
    ],
  },
  {
    key: 'academic', name: 'Academic', khName: 'កិច្ចការសាលា', icon: 'calendar-dots',
    children: [
      { key: 'calendar', name: 'Calendar & Schedule', khName: 'ប្រតិទិន និងកាលវិភាគ', href: '/student/calendar', icon: 'calendar-dots' },
      { key: 'attendance', name: 'Attendance', khName: 'វត្តមានសិក្សា', href: '/student/attendance', icon: 'user-check' },
    ],
  },
  {
    key: 'resources', name: 'Resources', khName: 'ធនធានសិក្សា', icon: 'folder-open',
    children: [
      { key: 'library', name: 'Digital Library', khName: 'បណ្ណាល័យឌីជីថល', href: '/student/content', icon: 'books', permission: 'Download Content' },
      { key: 'skillPractice', name: 'Skill Practice', khName: 'អនុវត្តជំនាញ', href: '/student/skill-practice', icon: 'barbell' },
    ],
  },
  {
    key: 'virtualLab', name: 'Virtual Lab & Projects', khName: 'បន្ទប់ពិសោធន៍ និងគម្រោង', icon: 'flask',
    children: [
      { key: 'practiceHub', name: 'Virtual Practice Hub', khName: 'មជ្ឈមណ្ឌលអនុវត្ត', href: '/student/practice-lab', icon: 'flask', permission: 'Use Practice Lab' },
      { key: 'labAgriculture', name: 'Agriculture (AG)', khName: 'កសិកម្ម (AG)', href: '/student/practice-lab/agronomy', icon: 'plant', permission: 'Use Practice Lab', nested: true },
      { key: 'labSocialWork', name: 'Social Work (SW)', khName: 'ការងារសង្គម (SW)', href: '/student/practice-lab/social-work', icon: 'hand-heart', permission: 'Use Practice Lab', nested: true },
      { key: 'labEnglish', name: 'English (ENG)', khName: 'ភាសាអង់គ្លេស (ENG)', href: '/student/practice-lab/english', icon: 'translate', permission: 'Use Practice Lab', nested: true },
      { key: 'labTourism', name: 'Tourism (TUM)', khName: 'ទេសចរណ៍ (TUM)', href: '/student/practice-lab/tourism', icon: 'airplane-tilt', permission: 'Use Practice Lab', nested: true },
      { key: 'labIt', name: 'IT / Digital Skills', khName: 'ជំនាញឌីជីថល (IT)', href: '/student/practice-lab/it', icon: 'code', permission: 'Use Practice Lab', nested: true },
      { key: 'portfolio', name: 'Project Portfolio', khName: 'សំណុំស្នាដៃគម្រោង', href: '/student/portfolio', icon: 'briefcase' },
    ],
  },
  {
    key: 'smartAi', name: 'Smart AI', khName: 'ការរៀនជាមួយ AI', icon: 'brain',
    children: [
      { key: 'aiAssistant', name: 'AI Assistant', khName: 'ជំនួយការ AI', href: '/student/ai-tutor/chat', icon: 'chat-circle-dots', permission: 'Use AI Assistant' },
      { key: 'aiRecommendations', name: 'AI Recommendations', khName: 'ការណែនាំពី AI', href: '/student/ai-path/recommended', icon: 'lightbulb' },
      { key: 'analytics', name: 'Learning Analytics', khName: 'ការវិភាគការសិក្សា', href: '/student/progress/learning-time', icon: 'chart-line-up', permission: 'View Own Analytics' },
    ],
  },
  // The Achievements section has one page, so it opens straight away.
  { key: 'achievements', name: 'Achievements & Certificates', khName: 'សមិទ្ធផល និងវិញ្ញាបនបត្រ', href: '/student/certificates/my-certificates', icon: 'medal' },
  {
    key: 'communication', name: 'Communication', khName: 'ទំនាក់ទំនង', icon: 'chats-circle',
    children: [
      { key: 'notifications', name: 'Notifications', khName: 'ការជូនដំណឹង', href: '/student/notifications', icon: 'bell' },
      { key: 'messages', name: 'Communication', khName: 'សារ និងការពិភាក្សា', href: '/student/messages', icon: 'chat-circle-dots' },
    ],
  },
  {
    key: 'account', name: 'Account & Help', khName: 'គណនី និងជំនួយ', icon: 'user-circle', pinned: true,
    children: [
      { key: 'profile', name: 'My Profile', khName: 'ព័ត៌មានផ្ទាល់ខ្លួន', href: '/student/profile', icon: 'identification-card' },
      { key: 'settings', name: 'Settings', khName: 'ការកំណត់', href: '/student/settings', icon: 'gear-six' },
      { key: 'help', name: 'Help & Support', khName: 'ជំនួយ និងការគាំទ្រ', href: '/student/discussions/tickets', icon: 'lifebuoy' },
      { key: 'offline', name: 'Offline Learning / PWA', khName: 'រៀនក្រៅបណ្តាញ', href: '/student/offline', icon: 'cloud-arrow-down' },
    ],
  },
]

// The program on the student's record, with its labs (student_program in HandleInertiaRequests.php).
export interface StudentProgram { key: string; km: string; en: string; slug: string; labs: { code: string; km: string; en: string; href: string }[] }

// One menu for every program: with a program, its own labs stand where the five programs are otherwise.
const withProgram = (program: StudentProgram | null): NavItem[] => (!program ? STUDENT_NAV : STUDENT_NAV.map(item => (item.key !== 'virtualLab' ? item : {
  ...item,
  children: item.children!.flatMap(row => (row.nested ? [] : row.key !== 'practiceHub' ? [row] : [
    { ...row, name: `${program.en} Labs`, khName: `អនុវត្ត${program.km}` },
    ...program.labs.map(lab => ({ key: `lab:${lab.code}`, name: lab.en, khName: lab.km, href: lab.href, icon: 'flask' as const, image: labImage(lab.code), permission: 'Use Practice Lab', nested: true })),
  ])),
})))

// The row of the student's own menu an address belongs to.
export const studentKeyOf = (url: string, program: StudentProgram | null): string | null => {
  const key = navKeyOf(url)
  if (!program || !url.startsWith('/student/practice-lab')) return key
  const [path, query = ''] = url.split('#')[0].split('?')
  const tool = new URLSearchParams(query).get('tool')
  const lab = program.labs.find(row => {
    const [own, wanted = ''] = row.href.split('?')
    const asked = new URLSearchParams(wanted).get('tool')
    return (path === own || path.startsWith(`${own}/`)) && (!asked || asked === tool)
  })
  return lab ? `lab:${lab.code}` : 'practiceHub'
}

// The server refuses closed addresses too (app/Support/FeatureAccess.php); keep the two in step.
// The menu for the permissions the Admin saved for students; null means none were saved, so all is shown.
// A section left without pages goes too.
export const studentNavFor = (permissions: string[] | null, program: StudentProgram | null = null): NavItem[] => {
  const menu = withProgram(program)
  if (!permissions) return menu
  const allowed = (row: { permission?: string }) => !row.permission || permissions.includes(row.permission)
  return menu
    .filter(allowed)
    .map(item => (item.children ? { ...item, children: item.children.filter(allowed) } : item))
    .filter(item => !item.children || item.children.length > 0)
}

// Which feature each address belongs to. The longest matching path wins.
const NAV_PATHS: Record<string, string> = {
  '/student/browse': 'myCourses',
  '/student/my-courses': 'myCourses',
  '/student/courses': 'myCourses',
  '/student/learn': 'myCourses',
  '/student/progress': 'analytics',
  '/student/assignments': 'assignments',
  '/student/quizzes/assignments': 'assignments',
  '/student/quizzes': 'quizzes',
  '/student/quiz': 'quizzes',
  '/student/quizzes/scores': 'results',
  '/student/certificates': 'achievements',
  '/student/skill-practice': 'skillPractice',
  '/student/practice-lab': 'practiceHub',
  '/student/practice-lab/agronomy': 'labAgriculture',
  '/student/practice-lab/sensors': 'labAgriculture',
  '/student/practice-lab/social-work': 'labSocialWork',
  '/student/practice-lab/english': 'labEnglish',
  '/student/practice-lab/tourism': 'labTourism',
  '/student/practice-lab/it': 'labIt',
  '/student/practice-lab/terminal': 'labIt',
  '/student/portfolio': 'portfolio',
  '/student/offline': 'offline',
  '/student/ai-tutor': 'aiAssistant',
  '/student/ai-path': 'aiRecommendations',
  '/student/calendar': 'calendar',
  '/student/notifications': 'notifications',
  '/student/messages': 'messages',
  '/student/discussions': 'messages',
  '/student/discussions/tickets': 'help',
  '/student/content': 'library',
  '/student/materials': 'library',
  '/student/learning-content': 'library',
  '/student/attendance': 'attendance',
  '/student/profile': 'profile',
  '/student/settings': 'settings',
}

export const navKeyOf = (url: string): string | null => {
  const [path] = url.split(/[?#]/)
  if (path === '/student' || path === '/student/dashboard') return 'dashboard'
  let best = ''
  for (const prefix of Object.keys(NAV_PATHS)) {
    if (prefix.length > best.length && (path === prefix || path.startsWith(`${prefix}/`))) best = prefix
  }
  return best ? NAV_PATHS[best] : null
}

// The menu of My Learning when it fills the window: its pages, with finding a course beside them.
const LEARNING_NAV: NavItem[] = [
  STUDENT_NAV[1].children![0],
  { key: 'browse', name: 'Browse Courses', khName: 'ស្វែងរកវគ្គសិក្សា', href: '/student/browse', icon: 'books', permission: 'View Courses' },
  ...STUDENT_NAV[1].children!.slice(1),
]
export const learningNavFor = (permissions: string[] | null) => LEARNING_NAV.filter(row => !permissions || !row.permission || permissions.includes(row.permission))
// The row of that menu an address belongs to; null outside My Learning.
export const learningKeyOf = (url: string): string | null => {
  if (/^\/student\/browse(?![\w-])/.test(url)) return 'browse'
  const key = navKeyOf(url)
  return LEARNING_NAV.some(row => row.key === key) ? key : null
}

// Whether the student may open the feature behind an address (used to skip closed pages in advance loading).
export const canOpen = (href: string, permissions: string[] | null): boolean => {
  const key = navKeyOf(href)
  const row = STUDENT_NAV.flatMap(item => item.children ?? []).find(page => page.key === key)
  return !permissions || !row?.permission || permissions.includes(row.permission)
}
