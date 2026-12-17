import type { Component } from 'vue'

// One figure on the dashboard, shared by StatStrip (the four main ones) and StatCard (the compact ones).
export interface Stat {
  key: string
  label: string
  value: string | number
  caption: string
  icon: Component
  href?: string
  // Signed change such as "+51%" or "-4%". Its colour is the only colour a figure gets.
  delta?: string | null
  // Something that needs the student now, e.g. "1 urgent"
  alert?: string | null
}

export const isDown = (delta?: string | null) => /^[-\u2212]/.test(delta ?? '')
export const deltaText = (delta?: string | null) => (delta ?? '').replace(/^[+\-\u2212]\s*/, '')

// "26 ថ្ងៃ" -> number and a word set smaller; "47h 37m", "90%" and "—" stay whole.
export const splitValue = (value: string | number) => {
  const raw = String(value ?? '—')
  const m = raw.match(/^([\d.,]+)\s+([^\d\s]{2,}.*)$/)
  return m ? { number: m[1], unit: m[2] } : { number: raw, unit: '' }
}
