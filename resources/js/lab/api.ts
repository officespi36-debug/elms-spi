import { i18n } from '@/Services/i18n'

const csrfToken = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || ''

// Sends a request of the practice lab. Throws an Error whose message can be shown to the student.
export async function labRequest<T>(path: string, method: 'GET' | 'POST' | 'PUT' | 'DELETE' = 'GET', body?: unknown): Promise<T> {
  const km = i18n.locale.value === 'km'
  let response: Response
  try {
    response = await fetch(`/student/practice-lab${path}`, {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new Error(km ? 'មិនមានអ៊ីនធឺណិត សូមពិនិត្យការតភ្ជាប់។' : 'No connection. Check your internet and try again.')
  }
  const data = await response.json().catch(() => null)
  if (response.ok && data) return data as T
  if (response.status === 419 || response.status === 401) throw new Error(km ? 'វគ្គចូលប្រើបានផុតកំណត់ សូមផ្ទុកទំព័រឡើងវិញ។' : 'Your session has expired. Reload the page.')
  if (response.status === 429) throw new Error(km ? 'អ្នកបានផ្ញើញឹកញាប់ពេក សូមរង់ចាំមួយនាទី។' : 'Too many requests. Wait a minute and try again.')
  if (data?.message && response.status < 500 || response.status === 503 && data?.message) throw new Error(data.message)
  throw new Error(km ? 'មានបញ្ហា សូមសាកល្បងម្ដងទៀត។' : 'Something went wrong. Try again.')
}
