import { apiGet, apiPost, apiPut } from './http'
import type { AvatarSubject } from '@/utils/avatar'

export interface SalesTargetRow {
  /** null = target untuk Sales ini belum ditetapkan pada tahun terpilih. */
  id: number | null
  user: AvatarSubject & { id: number; name: string }
  year: number
  target_amount: number | null
  realization: number
  achievement: number | null
}

export const salesTargetsApi = {
  list: (year: number) => apiGet<SalesTargetRow[]>('/sales-targets', { params: { year } }),
  create: (payload: { user_id: number; year: number; target_amount: number }) => apiPost('/sales-targets', payload),
  update: (id: number, targetAmount: number) => apiPut(`/sales-targets/${id}`, { target_amount: targetAmount }),
}
