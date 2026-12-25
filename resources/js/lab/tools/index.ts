import type { Tool } from './types'

// Only the program that is opened is loaded.
export const loadTool = async (program: string, code: string): Promise<Tool | undefined> => {
  switch (program) {
    case 'AG': return (await import('./ag')).ag[code]
    case 'SW': return (await import('./sw')).sw[code]
    case 'ENG': return (await import('./eng')).eng[code]
    case 'TUM': return (await import('./tum')).tum[code]
    default: return (await import('./it')).it[code]
  }
}
