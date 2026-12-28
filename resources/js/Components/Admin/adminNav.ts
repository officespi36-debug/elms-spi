import type { NavItem } from '@/Components/Student/studentNav'

// The 6 admin menus. The server refuses closed addresses too (ADMIN in app/Support/FeatureAccess.php);
// keep the permissions in step. A menu is shown while at least one of its pages may be opened.
export const ADMIN_NAV: NavItem[] = [
  { key: 'dashboard', name: 'Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/admin/dashboard', icon: 'squares-four' },
  { key: 'users', name: 'Users & Permissions', khName: 'អ្នកប្រើប្រាស់ និងសិទ្ធិ', href: '/admin/user-management/students', icon: 'users-three' },
  {
    key: 'academicManagement', name: 'Academic Management', khName: 'ការគ្រប់គ្រងការសិក្សា', icon: 'graduation-cap',
    children: [
      { key: 'academics', name: 'Academic Administration', khName: 'គ្រប់គ្រងរចនាសម្ព័ន្ធ និងវគ្គសិក្សា', href: '/admin/course-module/all', icon: 'books' },
      { key: 'assessment', name: 'Assessment & Results Administration', khName: 'គ្រប់គ្រងការវាយតម្លៃ និងលទ្ធផល', href: '/admin/quizzes', icon: 'clipboard-text' },
      { key: 'support', name: 'Attendance & Support Operations', khName: 'គ្រប់គ្រងវត្តមាន និងការគាំទ្រ', href: '/admin/calendar', icon: 'lifebuoy' },
    ],
  },
  { key: 'communication', name: 'Communication & Digital Library', khName: 'ទំនាក់ទំនង និងបណ្ណាល័យ', href: '/admin/notifications/announcements', icon: 'megaphone' },
  { key: 'aiCredentials', name: 'AI Governance & Credentials', khName: 'គ្រប់គ្រង AI និងវិញ្ញាបនបត្រ', href: '/admin/ai-rules', icon: 'brain' },
  { key: 'system', name: 'System Security & Operations', khName: 'ការគ្រប់គ្រងប្រព័ន្ធ និងសុវត្ថិភាព', href: '/admin/settings', icon: 'shield-check' },
]

export interface AdminPage {
  menu: string
  name: string
  khName: string
  href: string
  permission?: string
  // Changes who may do what.
  fullOnly?: boolean
  // Concerns the whole institution, so an administrator of one faculty does not get it.
  institution?: boolean
  // Found by search only; the page it belongs to has its own tabs.
  searchOnly?: boolean
  badge?: 'courses' | 'payments' | 'tickets' | 'reports' | 'attendance' | 'certificates' | 'corrections'
}

// Every admin page. The ones that share a menu are tabs at the top of each other's page.
export const ADMIN_PAGES: AdminPage[] = [
  { menu: 'dashboard', name: 'Dashboard', khName: 'ផ្ទាំងគ្រប់គ្រង', href: '/admin/dashboard', permission: 'View Dashboard' },

  { menu: 'users', name: 'Students', khName: 'និស្សិត', href: '/admin/user-management/students', permission: 'Manage Users' },
  { menu: 'users', name: 'Teachers', khName: 'សាស្ត្រាចារ្យ', href: '/admin/user-management/teachers', permission: 'Manage Users' },
  { menu: 'users', name: 'Administrators', khName: 'អ្នកគ្រប់គ្រង', href: '/admin/user-management/administrators', permission: 'Manage Users' },
  { menu: 'users', name: 'Record Corrections', khName: 'សំណើកែព័ត៌មាន', href: '/admin/user-management/requests', permission: 'Manage Users', badge: 'corrections' },
  { menu: 'users', name: 'Roles & Permissions', khName: 'តួនាទី និងសិទ្ធិ', href: '/admin/auth/roles', fullOnly: true },
  { menu: 'users', name: 'All Users', khName: 'អ្នកប្រើប្រាស់ទាំងអស់', href: '/admin/user-management/all', permission: 'Manage Users', searchOnly: true },
  { menu: 'users', name: 'Suspended Users', khName: 'គណនីផ្អាក', href: '/admin/user-management/suspended', permission: 'Manage Users', searchOnly: true },
  { menu: 'users', name: 'Import & Export Users', khName: 'នាំចូល និងនាំចេញអ្នកប្រើប្រាស់', href: '/admin/user-management/import-export', permission: 'Manage Users', searchOnly: true },

  { menu: 'academics', name: 'Courses', khName: 'វគ្គសិក្សា', href: '/admin/course-module/all', permission: 'View Courses' },
  { menu: 'academics', name: 'Course Approval', khName: 'អនុម័តវគ្គសិក្សា', href: '/admin/course-module/approval', permission: 'Approve Courses', badge: 'courses' },
  { menu: 'academics', name: 'Enrollment', khName: 'ការចុះឈ្មោះ', href: '/admin/enrollment/courses', permission: 'Manage Enrollment' },
  { menu: 'academics', name: 'Faculties', khName: 'មហាវិទ្យាល័យ', href: '/admin/academic-structure/faculties', permission: 'Manage Academic Structure' },
  { menu: 'academics', name: 'Departments', khName: 'ដេប៉ាតឺម៉ង់', href: '/admin/academic-structure/departments', permission: 'Manage Academic Structure' },
  { menu: 'academics', name: 'Majors', khName: 'ជំនាញ', href: '/admin/academic-structure/majors', permission: 'Manage Academic Structure' },
  { menu: 'academics', name: 'Subjects', khName: 'មុខវិជ្ជា', href: '/admin/academic-structure/subjects', permission: 'Manage Academic Structure' },
  { menu: 'academics', name: 'Academic Years', khName: 'ឆ្នាំសិក្សា', href: '/admin/academic-structure/academic-years', permission: 'Manage Academic Structure' },
  { menu: 'academics', name: 'Semesters', khName: 'ឆមាស', href: '/admin/academic-structure/semesters', permission: 'Manage Academic Structure' },

  { menu: 'assessment', name: 'Quizzes & Assignments', khName: 'កម្រងសំណួរ និងកិច្ចការ', href: '/admin/quizzes', permission: 'Create Quiz' },
  { menu: 'assessment', name: 'Assignments', khName: 'កិច្ចការ', href: '/admin/quizzes?tab=assignments', permission: 'Create Quiz', searchOnly: true },
  { menu: 'assessment', name: 'Quiz Results', khName: 'លទ្ធផលកម្រងសំណួរ', href: '/admin/quizzes?tab=results', permission: 'Create Quiz', searchOnly: true },
  { menu: 'assessment', name: 'Learning Progress', khName: 'វឌ្ឍនភាពសិក្សា', href: '/admin/progress', permission: 'View All Analytics' },
  { menu: 'assessment', name: 'Student Progress', khName: 'វឌ្ឍនភាពនិស្សិត', href: '/admin/progress?tab=student', permission: 'View All Analytics', searchOnly: true },
  { menu: 'assessment', name: 'Course Completion', khName: 'ការបញ្ចប់វគ្គសិក្សា', href: '/admin/progress?tab=course', permission: 'View All Analytics', searchOnly: true },
  { menu: 'assessment', name: 'Reports', khName: 'របាយការណ៍', href: '/admin/reports', permission: 'View All Analytics' },
  { menu: 'assessment', name: 'Student Analytics', khName: 'ការវិភាគនិស្សិត', href: '/admin/reports?tab=students', permission: 'View All Analytics', searchOnly: true },
  { menu: 'assessment', name: 'Course Analytics', khName: 'ការវិភាគវគ្គសិក្សា', href: '/admin/reports?tab=courses', permission: 'View All Analytics', searchOnly: true },
  { menu: 'assessment', name: 'Teacher Analytics', khName: 'ការវិភាគសាស្ត្រាចារ្យ', href: '/admin/reports?tab=teachers', permission: 'View All Analytics', searchOnly: true },

  { menu: 'support', name: 'Class Calendar', khName: 'កាលវិភាគថ្នាក់', href: '/admin/calendar', permission: 'View Courses' },
  { menu: 'support', name: 'Attendance', khName: 'វត្តមាន', href: '/admin/attendance', permission: 'View Courses', badge: 'attendance' },
  { menu: 'support', name: 'Support Tickets', khName: 'សំណើជំនួយ', href: '/admin/discussions/tickets', permission: 'Manage Support', badge: 'tickets' },
  { menu: 'support', name: 'Student Questions', khName: 'សំណួរនិស្សិត', href: '/admin/discussions/questions', permission: 'Manage Support' },

  { menu: 'communication', name: 'Announcements', khName: 'សេចក្តីប្រកាស', href: '/admin/notifications/announcements', permission: 'Send Notifications', institution: true },
  { menu: 'communication', name: 'Notifications', khName: 'ការជូនដំណឹង', href: '/admin/notifications', permission: 'Send Notifications', institution: true },
  { menu: 'communication', name: 'Discussions', khName: 'ការពិភាក្សា', href: '/admin/discussions/board', permission: 'Send Notifications' },
  { menu: 'communication', name: 'Reported Content', khName: 'មាតិកាត្រូវបានរាយការណ៍', href: '/admin/discussions/reports', permission: 'Send Notifications', institution: true, badge: 'reports' },
  { menu: 'communication', name: 'Digital Library', khName: 'បណ្ណាល័យឌីជីថល', href: '/admin/content', permission: 'Upload Content', institution: true },
  { menu: 'communication', name: 'Email Notifications', khName: 'ការជូនដំណឹងតាមអ៊ីមែល', href: '/admin/notifications/emails', permission: 'Send Notifications', institution: true, searchOnly: true },
  { menu: 'communication', name: 'Push Notifications', khName: 'ការជូនដំណឹងលើទូរស័ព្ទ', href: '/admin/notifications/push', permission: 'Send Notifications', institution: true, searchOnly: true },
  { menu: 'communication', name: 'Scheduled Notifications', khName: 'ការជូនដំណឹងតាមកាលកំណត់', href: '/admin/notifications/scheduled', permission: 'Send Notifications', institution: true, searchOnly: true },

  { menu: 'aiCredentials', name: 'AI Governance', khName: 'ការគ្រប់គ្រង AI', href: '/admin/ai-rules', permission: 'Configure AI Rules', institution: true },
  { menu: 'aiCredentials', name: 'Virtual Labs', khName: 'មន្ទីរអនុវត្តនិម្មិត', href: '/admin/labs', permission: 'Configure AI Rules', institution: true },
  { menu: 'aiCredentials', name: 'AI Recommendations', khName: 'ការណែនាំដោយ AI', href: '/admin/ai-rules?tab=rules', permission: 'Configure AI Rules', institution: true, searchOnly: true },
  { menu: 'aiCredentials', name: 'At-Risk Students', khName: 'និស្សិតប្រឈមហានិភ័យ', href: '/admin/ai-rules?tab=at_risk', permission: 'Configure AI Rules', institution: true, searchOnly: true },
  { menu: 'aiCredentials', name: 'Difficult Topics', khName: 'ប្រធានបទពិបាក', href: '/admin/ai-rules?tab=difficult_topics', permission: 'Configure AI Rules', institution: true, searchOnly: true },
  { menu: 'aiCredentials', name: 'AI Configuration', khName: 'ការកំណត់ AI', href: '/admin/ai-rules?tab=config', permission: 'Configure AI Rules', institution: true, searchOnly: true },
  { menu: 'aiCredentials', name: 'Certificates', khName: 'វិញ្ញាបនបត្រ', href: '/admin/certificates', permission: 'Issue Certificate', badge: 'certificates' },
  { menu: 'aiCredentials', name: 'Issued Certificates', khName: 'វិញ្ញាបនបត្របានចេញ', href: '/admin/certificates?tab=issued', permission: 'Issue Certificate', searchOnly: true },
  { menu: 'aiCredentials', name: 'Certificate Templates', khName: 'គំរូវិញ្ញាបនបត្រ', href: '/admin/certificates/templates', permission: 'Issue Certificate', searchOnly: true },
  { menu: 'aiCredentials', name: 'Verify Certificate', khName: 'ផ្ទៀងផ្ទាត់វិញ្ញាបនបត្រ', href: '/admin/certificates?tab=checks', permission: 'Issue Certificate', searchOnly: true },

  { menu: 'system', name: 'System Settings', khName: 'ការកំណត់ប្រព័ន្ធ', href: '/admin/settings', permission: 'System Settings', institution: true },
  { menu: 'system', name: 'General Settings', khName: 'ការកំណត់ទូទៅ', href: '/admin/settings?tab=general', permission: 'System Settings', institution: true, searchOnly: true },
  { menu: 'system', name: 'Academic Settings', khName: 'ការកំណត់ការសិក្សា', href: '/admin/settings?tab=academic', permission: 'System Settings', institution: true, searchOnly: true },
  { menu: 'system', name: 'Login & Security', khName: 'ការចូល និងសុវត្ថិភាព', href: '/admin/auth-logs', permission: 'System Settings', institution: true },
  { menu: 'system', name: 'System Logs', khName: 'កំណត់ហេតុប្រព័ន្ធ', href: '/admin/settings?tab=logs', permission: 'System Settings', institution: true, searchOnly: true },
  { menu: 'system', name: 'Payments', khName: 'ការបង់ប្រាក់', href: '/admin/payments', permission: 'Manage Payments', badge: 'payments' },
  { menu: 'system', name: 'Active Sessions', khName: 'ការចូលប្រើសកម្ម', href: '/admin/auth/sessions', permission: 'System Settings', institution: true, searchOnly: true },
  { menu: 'system', name: 'Login History & Audit', khName: 'ប្រវត្តិចូល និងសវនកម្ម', href: '/admin/auth/history', permission: 'System Settings', institution: true, searchOnly: true },
  { menu: 'system', name: 'Security Policies', khName: 'គោលការណ៍សុវត្ថិភាព', href: '/admin/auth/policies', permission: 'System Settings', institution: true, searchOnly: true },
  { menu: 'system', name: 'Cyber Security', khName: 'សន្តិសុខសាយប័រ', href: '/admin/auth/cyber-security', permission: 'System Settings', institution: true, searchOnly: true },
]

export interface AdminAccess {
  full: boolean
  role: string | null
  permissions: string[] | null
  faculty: string | null
}

const mayOpen = (page: AdminPage, access: AdminAccess) =>
  access.full || (!page.fullOnly
    && !(page.institution && access.faculty)
    && (!page.permission || !access.permissions || access.permissions.includes(page.permission)))

export const adminPagesFor = (access: AdminAccess) => ADMIN_PAGES.filter(page => mayOpen(page, access))

// Menus without an open page are left out; the others lead to the first page that is open.
export const adminNavFor = (pages: AdminPage[]): NavItem[] => {
  const settle = <T extends { key: string; href?: string }>(row: T): T | null => {
    const own = pages.filter(page => page.menu === row.key)
    if (!own.length) return null
    return own.some(page => page.href === row.href) ? row : { ...row, href: own[0].href }
  }
  return ADMIN_NAV.flatMap(item => {
    if (!item.children) return settle(item) ?? []
    const children = item.children.flatMap(child => settle(child) ?? [])
    return children.length ? { ...item, children } : []
  })
}

// Which menu row an address belongs to.
export const adminKeyOf = (url: string): string | null => {
  const path = url.split(/[?#]/)[0]
  const [, root, area = '', second = ''] = path.split('/')
  if (root !== 'admin') return null
  switch (area) {
    case '': case 'dashboard': return 'dashboard'
    case 'users': case 'user-management': return 'users'
    case 'auth': return second === 'roles' ? 'users' : 'system'
    case 'academic-structure': case 'faculties': case 'departments': case 'subjects':
    case 'course-module': case 'courses': case 'enrollment': return 'academics'
    case 'quizzes': case 'progress': case 'reports': return 'assessment'
    case 'calendar': case 'attendance': return 'support'
    case 'discussions': return second === 'tickets' || second === 'questions' ? 'support' : 'communication'
    case 'notifications': case 'content': case 'content-delivery': return 'communication'
    case 'ai-rules': case 'labs': case 'certificates': return 'aiCredentials'
    case 'settings': case 'auth-logs': case 'payments': return 'system'
    default: return null
  }
}

// Addresses that show the same page as a listed one, or a part of it.
const SAME_PAGE: Record<string, string> = {
  '/admin/courses': '/admin/course-module/all',
  '/admin/subjects': '/admin/academic-structure/subjects',
  '/admin/course-module/subjects': '/admin/academic-structure/subjects',
  '/admin/faculties': '/admin/academic-structure/faculties',
  '/admin/departments': '/admin/academic-structure/departments',
  '/admin/discussions': '/admin/discussions/board',
  '/admin/content-delivery': '/admin/content',
  '/admin/user-management': '/admin/user-management/all',
}
const WHOLE_AREA: [string, string][] = [
  ['/admin/certificates', '/admin/certificates'],
  ['/admin/course-module', '/admin/course-module/all'],
  ['/admin/enrollment', '/admin/enrollment/courses'],
  ['/admin/reports', '/admin/reports'],
  ['/admin/progress', '/admin/progress'],
  ['/admin/ai-rules', '/admin/ai-rules'],
  ['/admin/settings', '/admin/settings'],
  ['/admin/quizzes', '/admin/quizzes'],
  ['/admin/payments', '/admin/payments'],
  ['/admin/auth', '/admin/auth-logs'],
  ['/admin/notifications', '/admin/notifications'],
]

// The listed page an address shows: exactly, or the page it is part of.
export const adminPageOf = (url: string, pages: AdminPage[]): AdminPage | undefined => {
  const [typed, query = ''] = url.split('#')[0].split('?')
  const path = SAME_PAGE[typed] ?? typed
  const tab = new URLSearchParams(query).get('tab')
  // A page with tabs of its own is one link here, whichever of its tabs is open.
  const at = (href: string) => pages.find(page => page.href === href)
  const area = WHOLE_AREA.find(([start]) => path === start || path.startsWith(`${start}/`) || path.startsWith(`${start}-`))
  return (tab && at(`${path}?tab=${tab}`)) || at(path) || (area && at(area[1])) || undefined
}
