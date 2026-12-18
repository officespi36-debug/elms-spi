import { i18n } from '@/Services/i18n'

/**
 * Translate a key from resources/js/locales/{km,en}.json and fill {placeholders}.
 * Reactive inside templates and computed(), because i18n.t reads the current locale.
 *   tr('dash.lessonN', { n: 2 }) -> "មេរៀនទី 2" / "Lesson 2"
 */
export function tr(key: string, params?: Record<string, string | number>): string {
  let text = i18n.t(key)
  if (params) {
    for (const [name, value] of Object.entries(params)) text = text.split(`{${name}}`).join(String(value))
  }
  return text
}
