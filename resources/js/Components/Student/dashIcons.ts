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

// One colour per topic. A topic keeps its colour everywhere: the KPI card and the section below it
// that is about the same thing use the same entry.
// - light: KPI card paint in Light Mode, and icons on white
// - dark: icons on navy
// - surface: KPI card paint in Dark Mode, deep enough to rest the eyes
export const DASH_HUES: Record<DashIconName, { light: string; dark: string; surface: string }> = {
  enrolled: { light: '#3568ee', dark: '#8bb9ff', surface: '#024635' },
  in_progress: { light: '#7956ec', dark: '#b8a3ff', surface: '#044444' },
  completed: { light: '#0e9b82', dark: '#68dfc0', surface: '#014252' },
  study_time: { light: '#1995dc', dark: '#7ddaff', surface: '#1a3d5c' },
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
}
