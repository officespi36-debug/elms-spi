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
