import type { NavItem } from '@/Components/Student/studentNav'

// The 6 teacher menus. The server refuses closed addresses too (app/Support/FeatureAccess.php);
// keep the permissions in step.
export const TEACHER_NAV: NavItem[] = [
  { key: 'dashboard', name: 'Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/teacher/dashboard', icon: 'squares-four' },
  { key: 'teaching', name: 'Teaching Courses & Lessons', khName: 'វគ្គសិក្សា និងមេរៀន', href: '/teacher/courses', icon: 'books', permission: 'View Courses' },
  {
    key: 'assessment', name: 'Assessments & Results', khName: 'ការវាយតម្លៃ និងលទ្ធផល', icon: 'clipboard-text',
    children: [
      { key: 'assignments', name: 'Assignments & Grading', khName: 'កិច្ចការ និងដាក់ពិន្ទុ', href: '/teacher/assessment?tab=assignments', icon: 'note-pencil', permission: 'Create Quiz' },
      { key: 'quizzes', name: 'Quizzes & Exams', khName: 'កម្រងសំណួរ និងការប្រឡង', href: '/teacher/assessment?tab=quizzes', icon: 'question', permission: 'Create Quiz' },
      { key: 'results', name: 'Results & Academic Reports', khName: 'លទ្ធផល និងរបាយការណ៍សិក្សា', href: '/teacher/reports', icon: 'chart-line-up', permission: 'View Own Analytics' },
    ],
  },
  {
    key: 'classroom', name: 'Classroom Management', khName: 'ការគ្រប់គ្រងថ្នាក់', icon: 'graduation-cap',
    children: [
      { key: 'calendar', name: 'Calendar & Attendance', khName: 'កាលវិភាគ និងវត្តមាន', href: '/teacher/calendar', icon: 'calendar-dots' },
      { key: 'communication', name: 'Communication & Resources', khName: 'ទំនាក់ទំនង និងធនធានសិក្សា', href: '/teacher/discussions', icon: 'chats-circle' },
    ],
  },
  { key: 'aiTeaching', name: 'AI Teaching & Practice', khName: 'ការបង្រៀនជាមួយ AI', href: '/teacher/content?tab=ai-content', icon: 'brain', permission: 'Upload Content' },
  { key: 'account', name: 'Teacher Profile & Settings', khName: 'គណនី និងការកំណត់', href: '/teacher/profile', icon: 'user-circle', pinned: true },
]

export interface TeacherPage {
  menu: string
  name: string
  khName: string
  href: string
  permission?: string
  // Found by search only; the page it belongs to has its own tabs.
  searchOnly?: boolean
}

// Every teacher page. The ones that share a menu are linked at the top of each other's page.
export const TEACHER_PAGES: TeacherPage[] = [
  { menu: 'dashboard', name: 'Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/teacher/dashboard' },

  { menu: 'teaching', name: 'My Courses', khName: 'វគ្គសិក្សារបស់ខ្ញុំ', href: '/teacher/courses', permission: 'View Courses' },
  { menu: 'teaching', name: 'Create Course', khName: 'បង្កើតវគ្គសិក្សា', href: '/teacher/courses/create', permission: 'Create Courses' },
  { menu: 'teaching', name: 'Lesson Content', khName: 'មាតិកាមេរៀន', href: '/teacher/content?tab=videos', permission: 'Upload Content' },
  { menu: 'teaching', name: 'Draft Courses', khName: 'វគ្គសិក្សាព្រាង', href: '/teacher/courses?tab=drafts', permission: 'View Courses', searchOnly: true },
  { menu: 'teaching', name: 'Pending Approval', khName: 'រង់ចាំការអនុម័ត', href: '/teacher/courses?tab=pending', permission: 'View Courses', searchOnly: true },
  { menu: 'teaching', name: 'Published Courses', khName: 'វគ្គសិក្សាបានផ្សព្វផ្សាយ', href: '/teacher/courses?tab=published', permission: 'View Courses', searchOnly: true },
  { menu: 'teaching', name: 'Course Settings', khName: 'ការកំណត់វគ្គសិក្សា', href: '/teacher/courses?tab=settings', permission: 'View Courses', searchOnly: true },
  { menu: 'teaching', name: 'PDFs', khName: 'ឯកសារ PDF', href: '/teacher/content?tab=pdfs', permission: 'Upload Content', searchOnly: true },
  { menu: 'teaching', name: 'Slides', khName: 'ស្លាយមេរៀន', href: '/teacher/content?tab=slides', permission: 'Upload Content', searchOnly: true },
  { menu: 'teaching', name: 'Modules & Chapters', khName: 'ជំពូក និងម៉ូឌុល', href: '/teacher/content?tab=modules', permission: 'Upload Content', searchOnly: true },

  { menu: 'assignments', name: 'Assignments', khName: 'កិច្ចការ', href: '/teacher/assessment?tab=assignments', permission: 'Create Quiz' },
  { menu: 'assignments', name: 'Lab Work & Projects', khName: 'ការអនុវត្ត និងគម្រោង', href: '/teacher/practice-work', permission: 'Create Quiz' },
  { menu: 'assignments', name: 'Field Sensors', khName: 'សេនស័រចម្ការ', href: '/teacher/sensors', permission: 'Create Quiz' },
  { menu: 'quizzes', name: 'Quizzes', khName: 'កម្រងសំណួរ', href: '/teacher/assessment?tab=quizzes', permission: 'Create Quiz' },
  { menu: 'quizzes', name: 'Pre-Test', khName: 'តេស្តមុនរៀន', href: '/teacher/assessment?tab=quizzes&type=pre_test', permission: 'Create Quiz', searchOnly: true },
  { menu: 'quizzes', name: 'Practice Quiz', khName: 'សំណួរអនុវត្ត', href: '/teacher/assessment?tab=quizzes&type=practice', permission: 'Create Quiz', searchOnly: true },
  { menu: 'quizzes', name: 'Exams', khName: 'ប្រឡង', href: '/teacher/assessment?tab=quizzes&type=post_test', permission: 'Create Quiz', searchOnly: true },

  { menu: 'results', name: 'Students & Reports', khName: 'សិស្ស និងរបាយការណ៍', href: '/teacher/reports', permission: 'View Own Analytics' },
  { menu: 'results', name: 'Quiz Results', khName: 'លទ្ធផលកម្រងសំណួរ', href: '/teacher/assessment?tab=results', permission: 'Create Quiz' },

  { menu: 'results', name: 'Certificates', khName: 'វិញ្ញាបនបត្រ', href: '/teacher/certificates' },

  { menu: 'calendar', name: 'Calendar', khName: 'កាលវិភាគ និងប្រតិទិន', href: '/teacher/calendar' },
  { menu: 'calendar', name: 'Attendance', khName: 'វត្តមាន', href: '/teacher/attendance' },

  { menu: 'communication', name: 'Discussions & Announcements', khName: 'ការពិភាក្សា និងសេចក្តីប្រកាស', href: '/teacher/discussions' },
  { menu: 'communication', name: 'Messages', khName: 'សារ', href: '/teacher/messages' },
  { menu: 'communication', name: 'Notifications', khName: 'ការជូនដំណឹង', href: '/teacher/notifications' },
  { menu: 'communication', name: 'Resources', khName: 'ធនធានសិក្សា', href: '/teacher/content?tab=notes', permission: 'Upload Content' },

  { menu: 'aiTeaching', name: 'AI Content', khName: 'មាតិកាជំនួយដោយ AI', href: '/teacher/content?tab=ai-content', permission: 'Upload Content' },
  { menu: 'aiTeaching', name: 'Labs by Program', khName: 'បន្ទប់អនុវត្តតាមជំនាញ', href: '/teacher/practice-labs', permission: 'Create Quiz' },
  { menu: 'aiTeaching', name: 'Course Labs', khName: 'បន្ទប់អនុវត្តក្នុងវគ្គ', href: '/teacher/content?tab=coding-lab', permission: 'Upload Content' },

  { menu: 'account', name: 'Profile & Settings', khName: 'គណនី និងការកំណត់', href: '/teacher/profile' },
  { menu: 'account', name: 'Earnings & ABA', khName: 'ប្រាក់ចំណូល និង ABA', href: '/teacher/earnings' },
]

const AI_PAGE = '/teacher/content?tab=ai-content'
const may = (row: { permission?: string }, permissions: string[] | null) =>
  !permissions || !row.permission || permissions.includes(row.permission)

// null: the Admin never saved permissions for teachers, so all is shown.
// Without AI for teachers (Admin > Programs & Labs) the AI page is left out and the menu leads to the labs.
export const teacherPagesFor = (permissions: string[] | null, ai = true) => TEACHER_PAGES.filter(page => may(page, permissions) && (ai || page.href !== AI_PAGE))

export const teacherNavFor = (permissions: string[] | null, ai = true): NavItem[] => TEACHER_NAV
  .map(item => (ai || item.href !== AI_PAGE ? item : { ...item, name: 'Practice Labs', khName: 'បន្ទប់អនុវត្ត', href: '/teacher/practice-labs', permission: 'Create Quiz' }))
  .filter(item => may(item, permissions))
  .map(item => (item.children ? { ...item, children: item.children.filter(page => may(page, permissions)) } : item))
  .filter(item => !item.children || item.children.length > 0)

const ofContentTab = (tab: string) =>
  /^(ai|coding-lab|practice-lab)/.test(tab) ? 'aiTeaching' : /^notes/.test(tab) ? 'communication' : 'teaching'
const ofAssessmentTab = (tab: string) => (tab === 'assignments' || tab === 'results' ? tab : 'quizzes')

// Which menu row an address belongs to.
export const teacherKeyOf = (url: string): string | null => {
  const [path, query = ''] = url.split('#')[0].split('?')
  const tab = new URLSearchParams(query).get('tab') ?? ''
  const [, root, area = '', second = '', third = ''] = path.split('/')
  if (root !== 'teacher') return null
  switch (area) {
    case '': case 'dashboard': return 'dashboard'
    case 'courses':
      if (third === 'assignments') return 'assignments'
      if (third === 'quiz-results') return 'results'
      if (/^(quizzes|pretest|practice-quiz|posttest|coding-assessments)$/.test(third)) return 'quizzes'
      if (third === 'content') return ofContentTab(tab)
      return 'teaching'
    case 'modules': case 'lessons': return 'teaching'
    case 'content': case 'content-delivery': return ofContentTab(tab || second)
    case 'assessment': return ofAssessmentTab(tab)
    case 'quizzes': return second ? 'quizzes' : ofAssessmentTab(tab)
    case 'practice-labs': return 'aiTeaching'
    case 'practice-work': case 'sensors': return 'assignments'
    case 'questions': case 'question-bank': return 'quizzes'
    case 'reports': case 'students': case 'progress': case 'certificates': return 'results'
    case 'calendar': case 'attendance': return 'calendar'
    case 'discussions': case 'discussion': case 'notifications': case 'messages': return 'communication'
    case 'profile': case 'earnings': return 'account'
    default: return null
  }
}

// The page link to mark among the ones that share a menu.
export const teacherPageOf = (url: string, pages: TeacherPage[]): TeacherPage | undefined => {
  const [path, query = ''] = url.split('#')[0].split('?')
  const tab = new URLSearchParams(query).get('tab')
  const exact = pages.find(page => page.href === `${path}${tab ? `?tab=${tab}` : ''}`)
  return exact ?? pages.filter(page => {
    const base = page.href.split('?')[0]
    return path === base || path.startsWith(`${base}/`)
  }).sort((a, b) => b.href.split('?')[0].length - a.href.split('?')[0].length)[0]
}
