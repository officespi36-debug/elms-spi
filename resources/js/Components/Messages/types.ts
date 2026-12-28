import { t, type Text } from '@/Components/Student/Lab/work'

export interface Talk {
  id: number; kind: 'direct' | 'class'; with: number; title: Text; avatar: string | null; write: boolean; unread: number
  last: { id: number; me: boolean; by: string | null; text: string | null; at: string } | null
}
export interface Person { id: number; name: Text; avatar: string | null; code: string | null; courses: Text[] }
export interface Room { id: number; title: Text; members: number }
export interface Desk { talks: Talk[]; people: Person[]; classes: Room[] }
export interface Message { id: number; me: boolean; by: Text; avatar: string | null; teacher: boolean; text: string | null; at: string; waiting?: boolean }
export interface Found extends Message { talk: number; kind: Talk['kind']; title: Text }
export interface Report { id: number; code: string; reason: Reason; text: string; author: string; state: 'waiting' | 'removed' | 'kept'; answer: string | null; at: string }

export const REASONS = ['harassment', 'spam', 'cheating', 'inappropriate', 'other'] as const
export type Reason = typeof REASONS[number]
export const reasonName = (reason: string) => ({
  harassment: t('បៀតបៀន ឬគំរាមកំហែង', 'Harassment or threats'), spam: t('សារឥតប្រយោជន៍ ឬពាណិជ្ជកម្ម', 'Spam or advertising'), cheating: t('លួចចម្លង ឬចែកចម្លើយប្រឡង', 'Cheating or sharing exam answers'),
  inappropriate: t('ពាក្យ ឬខ្លឹមសារមិនសមរម្យ', 'Inappropriate content'), other: t('ផ្សេងទៀត', 'Something else'),
} as Record<string, string>)[reason] ?? reason
export const reportState = (state: Report['state']) => ({ waiting: t('រង់ចាំរដ្ឋបាលពិនិត្យ', 'Waiting for the school'), removed: t('សារត្រូវបានលុប', 'The message was removed'), kept: t('សារត្រូវបានរក្សាទុក', 'The message was kept') })[state]
