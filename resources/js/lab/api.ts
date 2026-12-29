import { i18n } from '@/Services/i18n'

const csrfToken = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || ''

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
export const labRequest = <T>(path: string, method: Method = 'GET', body?: unknown) => request<T>(`/student/practice-lab${path}`, method, body)

// The server answers "Khmer (English)"; the reader sees their own language.
export const ownWords = (message: string, km: boolean) => {
  const both = /^(.*[\u1780-\u17ff].*?)\s*\(([^()\u1780-\u17ff]+)\)[.។]?$/s.exec(message)
  return both ? (km ? both[1] : both[2]) : message
}

// Sends a request. Throws an Error whose message can be shown to the person.
export async function request<T>(url: string, method: Method = 'GET', body?: unknown): Promise<T> {
  return read<T>(await send(url, method, body))
}

export async function send(url: string, method: Method, body?: unknown): Promise<Response> {
  const km = i18n.locale.value === 'km'
  try {
    return await fetch(url, {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken(), ...(body instanceof FormData ? {} : { 'Content-Type': 'application/json' }) },
      body: body === undefined ? undefined : body instanceof FormData ? body : JSON.stringify(body),
    })
  } catch {
    throw new Error(km ? 'មិនមានអ៊ីនធឺណិត សូមពិនិត្យការតភ្ជាប់។' : 'No connection. Check your internet and try again.')
  }
}

export async function read<T>(response: Response): Promise<T> {
  const km = i18n.locale.value === 'km'
  const data = await response.json().catch(() => null)
  if (response.ok && data) return data as T
  if (response.status === 419 || response.status === 401) throw new Error(km ? 'វគ្គចូលប្រើបានផុតកំណត់ សូមផ្ទុកទំព័រឡើងវិញ។' : 'Your session has expired. Reload the page.')
  // A limit of ours says which one it is; the general one does not.
  if (response.status === 429 && /[\u1780-\u17ff]/.test(data?.message ?? '')) throw new Error(ownWords(data.message, km))
  if (response.status === 429) throw new Error(km ? 'អ្នកបានផ្ញើញឹកញាប់ពេក សូមរង់ចាំមួយនាទី។' : 'Too many requests. Wait a minute and try again.')
  if (response.status === 413) throw new Error(km ? 'ឯកសារធំពេក។' : 'The file is too large.')
  if (response.status === 404) throw new Error(km ? 'រកមិនឃើញទិន្នន័យនេះទេ។' : 'This was not found.')
  if (response.status === 422 && data?.errors) throw new Error(ownWords(String(Object.values(data.errors as Record<string, string[]>)[0]?.[0] ?? data.message), km))
  if (data?.message && response.status < 500 || response.status === 503 && data?.message) throw new Error(ownWords(data.message, km))
  throw new Error(km ? 'មានបញ្ហា សូមសាកល្បងម្ដងទៀត។' : 'Something went wrong. Try again.')
}
