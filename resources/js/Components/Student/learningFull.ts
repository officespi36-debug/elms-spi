import { ref } from 'vue'

// My Learning opens over the whole window, with its own menu, like the AI Assistant. Leaving it holds
// for this visit; My Learning in the menu brings it back.
const KEY = 'elms_learning_full'
const read = () => { try { return sessionStorage.getItem(KEY) !== 'off' } catch { return true } }

export const learningFull = ref(read())
export const setLearningFull = (on: boolean) => {
  learningFull.value = on
  try { sessionStorage.setItem(KEY, on ? 'on' : 'off') } catch {}
}

// True while the wide learning menu is on screen: a page may put its own list inside it (#learning-side).
export const learningSide = ref(false)

// The courses still being studied, for that menu. The last list stays while a new one is fetched, and when it fails.
export interface LearningCourse { id: number; title: string; titleKh: string; major: string | null; href: string; done: number; total: number }
export const learningCourses = ref<LearningCourse[]>([])
let owner = 0
let loadedAt = 0
export const loadLearningCourses = async (userId: number) => {
  if (userId !== owner) { learningCourses.value = []; owner = userId; loadedAt = 0 }
  if (Date.now() - loadedAt < 20_000) return
  loadedAt = Date.now()
  try {
    const response = await fetch('/student/my-courses/studying', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    if (!response.ok || response.redirected) return
    const data = await response.json()
    if (userId === owner && Array.isArray(data.courses)) learningCourses.value = data.courses
  } catch {}
}
// After a lesson is finished the numbers in the menu have moved.
export const refreshLearningCourses = () => {
  loadedAt = 0
  if (owner) void loadLearningCourses(owner)
}
