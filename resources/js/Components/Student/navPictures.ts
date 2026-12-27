import { NAV_GLYPHS } from '@/Components/Student/navGlyphs'

// The student menu in colour, one entry per menu row. Drawings on the 32 grid are our own, the same as
// public/images/glyphs; the rest are the filled Phosphor forms (MIT) on their 256 grid.
// `url(#g)` is the row's gradient; NavIcon.vue gives it a name of its own on the page.
export interface NavPicture { from: string; to: string; grid: 32 | 256; art: string; cut?: string }

const art = {
  courses: { from: '#D58BFF', to: '#7C9BFF', grid: 32, art: '<path d="M16 3 29 9.6 16 16.2 3 9.6Z"/><path d="M3 14.2 6.6 12.4 16 17.2 25.4 12.4 29 14.2 16 20.8Z" transform="translate(0 1.4)"/><path d="M3 14.2 6.6 12.4 16 17.2 25.4 12.4 29 14.2 16 20.8Z" transform="translate(0 7.6)"/>' },
  assignment: { from: '#FFB52E', to: '#F2562B', grid: 32, art: '<rect x="9.5" y="3" width="17.5" height="22" rx="4"/><path d="M5 9.5V24.5A4.5 4.5 0 0 0 9.5 29H21A1.6 1.6 0 0 0 21 26.9H9.6A2.5 2.5 0 0 1 7.1 24.4V9.5A1.05 1.05 0 0 0 5 9.5Z"/>', cut: '<path d="M14 14.4 17.2 17.6 23 11.2" fill="none" stroke="#000" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>' },
  quiz: { from: '#FF8FB8', to: '#D94BD0', grid: 32, art: '<path d="M13.8 2.9Q16 1.7 18.2 2.9L26.4 7.6Q28.4 8.8 28.4 11.2V20.8Q28.4 23.2 26.4 24.4L18.2 29.1Q16 30.3 13.8 29.1L5.6 24.4Q3.6 23.2 3.6 20.8V11.2Q3.6 8.8 5.6 7.6Z"/>', cut: '<path d="M12.2 12.6C12.2 7.6 19.9 7.8 19.8 12.6C19.7 15.4 16 15.6 16 18.4" fill="none" stroke="#000" stroke-width="2.9" stroke-linecap="round" stroke-linejoin="round"/><circle cx="16" cy="23.2" r="1.85"/>' },
  results: { from: '#5CC8FF', to: '#4A6CF7', grid: 32, art: '<path d="M3.4 19.4 9.6 15.6V27A2 2 0 0 1 7.6 29H5.4A2 2 0 0 1 3.4 27Z"/><path d="M12.9 13.6 19.1 9.8V27A2 2 0 0 1 17.1 29H14.9A2 2 0 0 1 12.9 27Z"/><path d="M22.4 7.8 28.6 4V27A2 2 0 0 1 26.6 29H24.4A2 2 0 0 1 22.4 27Z"/>' },
  lesson: { from: '#5CC8FF', to: '#4A6CF7', grid: 32, art: '<path d="M2.8 7.6C6.8 5 11.4 5 15 7.8V27C11.4 24.4 6.8 24.4 2.8 26.6Z"/><path d="M29.2 7.6C25.2 5 20.6 5 17 7.8V27C20.6 24.4 25.2 24.4 29.2 26.6Z"/>', cut: '<path d="M20.6 12.4C22 11.7 23.8 11.6 25.4 12.1" fill="none" stroke="#000" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/><path d="M20.6 17C22 16.3 23.8 16.2 25.4 16.7" fill="none" stroke="#000" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' },
  library: { from: '#5CC8FF', to: '#4A6CF7', grid: 32, art: '<rect x="3" y="4" width="7.6" height="24.4" rx="2.4"/><rect x="12" y="8" width="6.8" height="20.4" rx="2.2"/><rect x="-3.6" y="-10.6" width="7.2" height="21.2" rx="2.3" transform="translate(24.7 17.7) rotate(-14)"/>', cut: '<path d="M5.6 9.4H8M5.6 13H8M14.2 23.2H16.6M22.3 11.6 24.7 11" fill="none" stroke="#000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' },
  lab: { from: '#7FD98A', to: '#2B9BE8', grid: 32, art: '<path d="M10.6 3H21.4A1.5 1.5 0 0 1 21.4 6H20.4V12L27.6 24.4C28.9 26.7 27.3 29.4 24.7 29.4H7.3C4.7 29.4 3.1 26.7 4.4 24.4L11.6 12V6H10.6A1.5 1.5 0 0 1 10.6 3Z"/>', cut: '<path d="M9.4 19.4C12.6 17.2 15.4 21.4 22.6 19.2L21.7 17.4C16 19.2 13.6 15.4 10.4 17.4Z"/><circle cx="13" cy="24.4" r="1.7"/><circle cx="18.8" cy="24" r="2.1"/>' },
  agriculture: { from: '#86DB3A', to: '#2FAE4E', grid: 32, art: '<path d="M6.4 29C8.6 21 14 14.6 22 10.6" fill="none" stroke="url(#g)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M0 0C-5.2-2.6-6-8.4 0-13C6-8.4 5.2-2.6 0 0Z" transform="translate(22 11.4) rotate(48) scale(0.86)"/><path d="M0 0C-5.2-2.6-6-8.4 0-13C6-8.4 5.2-2.6 0 0Z" transform="translate(17.2 13.8) rotate(-14) scale(0.82)"/><path d="M0 0C-5.2-2.6-6-8.4 0-13C6-8.4 5.2-2.6 0 0Z" transform="translate(18.6 14.6) rotate(112) scale(0.8)"/><path d="M0 0C-5.2-2.6-6-8.4 0-13C6-8.4 5.2-2.6 0 0Z" transform="translate(11 20) rotate(-50) scale(0.78)"/><path d="M0 0C-5.2-2.6-6-8.4 0-13C6-8.4 5.2-2.6 0 0Z" transform="translate(12 20.8) rotate(100) scale(0.82)"/>' },
  social: { from: '#FF8FB8', to: '#D94BD0', grid: 32, art: '<circle cx="11.6" cy="9.4" r="5.4"/><path d="M2.4 26.4C2.4 20.4 6.4 16.6 11.6 16.6C16.8 16.6 20.8 20.4 20.8 26.4A1.8 1.8 0 0 1 19 28.2H4.2A1.8 1.8 0 0 1 2.4 26.4Z"/><path d="M19 4.7A5 5 0 1 1 19 14A8.2 8.2 0 0 0 19 4.7Z"/><path d="M19.4 16.4C25.4 15.6 29.8 19.8 29.8 25.6A1.8 1.8 0 0 1 28 27.4H23.2C23.4 22.6 22 18.8 19.4 16.4Z"/>' },
  english: { from: '#D58BFF', to: '#7C9BFF', grid: 32, art: '<path d="M8 3.4H20.6A5 5 0 0 1 25.6 8.4V15A5 5 0 0 1 20.6 20H13.2L7.4 24.8V20A5 5 0 0 1 3 15V8.4A5 5 0 0 1 8 3.4Z"/><path d="M27.6 11.2A4.6 4.6 0 0 1 29.6 15V19.6A4.8 4.8 0 0 1 26 24.2V28.6L20.6 24.4H15.4L18 22.2H21A6.6 6.6 0 0 0 27.6 15.6Z"/>', cut: '<path d="M10.6 15.8 14.3 7.8 18 15.8M12 13.2H16.6" fill="none" stroke="#000" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>' },
  tourism: { from: '#7FD98A', to: '#2B9BE8', grid: 32, art: '<circle cx="16" cy="16" r="13.4"/>', cut: '<path d="M23.6 8.4 18.7 18.7 8.4 23.6 13.3 13.3Z"/>' },
  code: { from: '#D58BFF', to: '#7C9BFF', grid: 32, art: '<path d="M10.4 8.6 3.8 16 10.4 23.4" fill="none" stroke="url(#g)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><path d="M21.6 8.6 28.2 16 21.6 23.4" fill="none" stroke="url(#g)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.4 5.6 13.6 26.4" fill="none" stroke="url(#g)" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>' },
  ai: { from: '#D58BFF', to: '#7C9BFF', grid: 32, art: '<path d="M13.4 5.799999999999999Q15.72 15.079999999999998 25.0 17.4Q15.72 19.72 13.4 29.0Q11.08 19.72 1.8000000000000007 17.4Q11.08 15.079999999999998 13.4 5.799999999999999Z"/><path d="M25.4 1.5999999999999996Q26.439999999999998 5.76 30.599999999999998 6.8Q26.439999999999998 7.84 25.4 12.0Q24.36 7.84 20.2 6.8Q24.36 5.76 25.4 1.5999999999999996Z"/>' },
  progress: { from: '#7FD98A', to: '#2B9BE8', grid: 32, art: '<path d="M4 23.6 11.6 16 17 21.2 26.6 10.4" fill="none" stroke="url(#g)" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.8 7.6H28V16.8" fill="none" stroke="url(#g)" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>' },
  score: { from: '#FFD04A', to: '#F58A1F', grid: 32, art: '<g mask="url(#h)"><path d="M8.6 18.6 5.4 28.4 10.4 27.4 13.4 31 16 22.6Z"/><path d="M23.4 18.6 26.6 28.4 21.6 27.4 18.6 31 16 22.6Z"/></g><circle cx="16" cy="12.4" r="9.9"/><mask id="h" maskUnits="userSpaceOnUse" x="0" y="0" width="32" height="32"><path fill="#fff" d="M0 0H32V32H0Z"/><circle cx="16" cy="12.4" r="11.4" fill="#000"/></mask>', cut: '<path d="M16 6.4 17.9 10.3 22.2 10.9 19.1 13.9 19.8 18.2 16 16.2 12.2 18.2 12.9 13.9 9.8 10.9 14.1 10.3Z"/>' },
  discussion: { from: '#7FD98A', to: '#2B9BE8', grid: 32, art: '<path d="M8 4H21A5 5 0 0 1 26 9V13.6A5 5 0 0 1 21 18.6H13L7 23.4V18.5A5 5 0 0 1 3 13.6V9A5 5 0 0 1 8 4Z"/><path d="M28.1 11.6A4.6 4.6 0 0 1 29.6 15V19.4A4.8 4.8 0 0 1 26.4 24V28.4L21 24.2H14.6L18.4 21H21.4A6.7 6.7 0 0 0 28.1 14.3Z"/>', cut: '<circle cx="9.4" cy="11.4" r="1.6"/><circle cx="14.5" cy="11.4" r="1.6"/><circle cx="19.6" cy="11.4" r="1.6"/>' },
  home: { from: '#5CC8FF', to: '#4A6CF7', grid: 32, art: '<rect x="3.4" y="3.4" width="11.4" height="11.4" rx="3.4"/><rect x="17.2" y="3.4" width="11.4" height="11.4" rx="3.4"/><rect x="3.4" y="17.2" width="11.4" height="11.4" rx="3.4"/><rect x="17.2" y="17.2" width="11.4" height="11.4" rx="3.4"/>' },
} satisfies Record<string, NavPicture>

const filled = (art: string, from: string, to: string): NavPicture => ({ from, to, grid: 256, art })

export const NAV_PICTURES: Record<string, NavPicture> = {
  myCourses: art.courses,
  assignments: art.assignment,
  quizzes: art.quiz,
  results: art.results,
  library: art.library,
  virtualLab: art.lab,
  practiceHub: art.lab,
  labAgriculture: art.agriculture,
  labSocialWork: art.social,
  labEnglish: art.english,
  labTourism: art.tourism,
  labIt: art.code,
  aiAssistant: art.ai,
  analytics: art.progress,
  achievements: art.score,
  communication: art.discussion,
  dashboard: art.home,
  myLearning: filled(NAV_GLYPHS['graduation-cap'].fill, '#D58BFF', '#7C9BFF'),
  academic: filled(NAV_GLYPHS['calendar-dots'].fill, '#FF8FB8', '#D94BD0'),
  calendar: filled(NAV_GLYPHS['calendar-dots'].fill, '#7FD98A', '#2B9BE8'),
  attendance: filled(NAV_GLYPHS['user-check'].fill, '#86DB3A', '#2FAE4E'),
  resources: filled(NAV_GLYPHS['folder-open'].fill, '#FFD04A', '#F58A1F'),
  skillPractice: filled(NAV_GLYPHS['barbell'].fill, '#FFB52E', '#F2562B'),
  portfolio: filled(NAV_GLYPHS['briefcase'].fill, '#FFD04A', '#F58A1F'),
  smartAi: filled(NAV_GLYPHS['brain'].fill, '#D58BFF', '#7C9BFF'),
  aiRecommendations: filled(NAV_GLYPHS['lightbulb'].fill, '#FFD04A', '#F58A1F'),
  notifications: filled(NAV_GLYPHS['bell'].fill, '#FFB52E', '#F2562B'),
  messages: filled(NAV_GLYPHS['chats-circle'].fill, '#5CC8FF', '#4A6CF7'),
  account: filled(NAV_GLYPHS['user-circle'].fill, '#5CC8FF', '#4A6CF7'),
  profile: filled(NAV_GLYPHS['identification-card'].fill, '#D58BFF', '#7C9BFF'),
  settings: filled(NAV_GLYPHS['gear-six'].fill, '#7FD98A', '#2B9BE8'),
  help: filled(NAV_GLYPHS['lifebuoy'].fill, '#FF8FB8', '#D94BD0'),
  offline: filled(NAV_GLYPHS['cloud-arrow-down'].fill, '#5CC8FF', '#4A6CF7'),
  logout: filled(NAV_GLYPHS['sign-out'].line, '#FF8A7A', '#E5364F'),
}
