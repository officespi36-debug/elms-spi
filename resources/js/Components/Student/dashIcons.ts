export type DashIconName =
  | 'enrolled'
  | 'in_progress'
  | 'completed'
  | 'study_time'
  | 'quiz'
  | 'certificates'
  | 'streak'
  | 'upcoming'
  | 'goals'
  | 'recent'
  | 'shortcuts'
  | 'materials'
  | 'tutor'
  | 'home'
  | 'bell'
  | 'mail'
  | 'id_card'
  | 'gear'
  | 'search'
  | 'courses'
  | 'progress'
  | 'question'
  | 'assignment'
  | 'results'
  | 'idea'
  | 'live_class'
  | 'deadline'
  | 'activity'
  | 'megaphone'
  | 'messages'

// One colour per topic, from a single sweep: green, teal, blue, violet, pink. Every step has the same
// lightness (OKLCH), so no card shouts louder than its neighbour. The eight KPI cards follow that order.
// - light: KPI card paint in Light Mode, and icons on white
// - dark: icons on navy
// - surface: KPI card paint in Dark Mode, deep enough to rest the eyes
export const DASH_HUES: Record<DashIconName, { light: string; dark: string; surface: string }> = {
  enrolled: { light: '#047a5e', dark: '#71d4b3', surface: '#024635' },
  in_progress: { light: '#047777', dark: '#5ed3d3', surface: '#044444' },
  completed: { light: '#01738e', dark: '#68cdee', surface: '#014252' },
  study_time: { light: '#046bb1', dark: '#86c4fe', surface: '#1a3d5c' },
  quiz: { light: '#4f5db9', dark: '#aab9fe', surface: '#30375e' },
  certificates: { light: '#7351af', dark: '#c6aff9', surface: '#3f3259' },
  streak: { light: '#8f4596', dark: '#e0a7e4', surface: '#4c2d4e' },
  upcoming: { light: '#a23d70', dark: '#f2a1c5', surface: '#552a3e' },
  goals: { light: '#01738e', dark: '#68cdee', surface: '#014252' },
  recent: { light: '#01738e', dark: '#68cdee', surface: '#014252' },
  shortcuts: { light: '#4f5db9', dark: '#aab9fe', surface: '#30375e' },
  materials: { light: '#01738e', dark: '#68cdee', surface: '#014252' },
  tutor: { light: '#046bb1', dark: '#86c4fe', surface: '#1a3d5c' },
  // Menu only
  home: { light: '#01738e', dark: '#68cdee', surface: '#014252' },
  bell: { light: '#7351af', dark: '#c6aff9', surface: '#3f3259' },
  mail: { light: '#047777', dark: '#5ed3d3', surface: '#044444' },
  id_card: { light: '#8f4596', dark: '#e0a7e4', surface: '#4c2d4e' },
  gear: { light: '#4d5f8c', dark: '#b9c5e3', surface: '#2b3756' },
  // Pages inside a menu section: each takes the colour of its section
  search: { light: '#047a5e', dark: '#71d4b3', surface: '#024635' },
  courses: { light: '#047a5e', dark: '#71d4b3', surface: '#024635' },
  progress: { light: '#047a5e', dark: '#71d4b3', surface: '#024635' },
  question: { light: '#4f5db9', dark: '#aab9fe', surface: '#30375e' },
  assignment: { light: '#4f5db9', dark: '#aab9fe', surface: '#30375e' },
  results: { light: '#4f5db9', dark: '#aab9fe', surface: '#30375e' },
  idea: { light: '#046bb1', dark: '#86c4fe', surface: '#1a3d5c' },
  live_class: { light: '#a23d70', dark: '#f2a1c5', surface: '#552a3e' },
  deadline: { light: '#a23d70', dark: '#f2a1c5', surface: '#552a3e' },
  activity: { light: '#a23d70', dark: '#f2a1c5', surface: '#552a3e' },
  megaphone: { light: '#047777', dark: '#5ed3d3', surface: '#044444' },
  messages: { light: '#047777', dark: '#5ed3d3', surface: '#044444' },
}
