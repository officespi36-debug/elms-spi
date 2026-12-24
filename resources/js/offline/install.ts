import { ref } from 'vue'

// The browser offers the install once, soon after the first page loads, so it is kept here (imported
// by app.ts) until the student opens the Offline Learning page.
interface InstallPromptEvent extends Event {
  prompt: () => Promise<void>
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>
}

let offer: InstallPromptEvent | null = null
export const canInstall = ref(false)
export const isInstalled = ref(false)

if (typeof window !== 'undefined') {
  isInstalled.value = window.matchMedia('(display-mode: standalone)').matches || (navigator as any).standalone === true
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    offer = event as InstallPromptEvent
    canInstall.value = true
  })
  window.addEventListener('appinstalled', () => {
    offer = null
    canInstall.value = false
    isInstalled.value = true
  })
}

export const installApp = async () => {
  if (!offer) return
  const current = offer
  // An offer can be used only once.
  offer = null
  canInstall.value = false
  await current.prompt()
}
