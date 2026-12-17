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

// One colour per topic. `light` also paints the KPI cards; `dark` is the step for icons on navy.
export const DASH_HUES: Record<DashIconName, { light: string; dark: string }> = {
  enrolled: { light: '#0b7a4f', dark: '#3cc48b' },
  in_progress: { light: '#2459d8', dark: '#7ba3ff' },
  completed: { light: '#0b7480', dark: '#45c0cc' },
  study_time: { light: '#c4460c', dark: '#f4905c' },
  quiz: { light: '#6b3fd9', dark: '#ab93ff' },
  certificates: { light: '#a65c00', dark: '#e2a650' },
  streak: { light: '#0a6cad', dark: '#5fb5ec' },
  upcoming: { light: '#c9264f', dark: '#f57f9b' },
  goals: { light: '#0b7480', dark: '#45c0cc' },
  recent: { light: '#0a6cad', dark: '#5fb5ec' },
  shortcuts: { light: '#6b3fd9', dark: '#ab93ff' },
  materials: { light: '#a65c00', dark: '#e2a650' },
  tutor: { light: '#6b3fd9', dark: '#ab93ff' },
}
