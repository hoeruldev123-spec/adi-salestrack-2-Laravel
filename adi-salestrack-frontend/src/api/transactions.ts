import { apiDelete, apiGet, apiList, apiPost, apiPut } from './http'

export type ValidationStatus = 'PENDING' | 'VALIDATED' | 'REJECTED'

interface ValidationInfo {
  validation_status: ValidationStatus
  validation_label: string
  validation_note?: string | null
  validated_at?: string | null
  validator?: { id: number; name: string } | null
  import_id?: number | null
}

export interface TransactionPayload {
  opportunity_id: number | null
  company_id: number | null
  transaction_date: string
  status: string
  items: Array<{ product_id: number | null; quantity: number; unit_price: number }>
}

export interface TransactionItem {
  id?: number
  product_id: number | null
  product?: { id: number; name: string } | null
  name?: string
  quantity: number
  unit_price: number
  subtotal: number
}

export interface SalesTransaction extends ValidationInfo {
  id: number
  opportunity_id: number | null
  opportunity?: { id: number; title: string; principal?: { id: number; name: string } | null } | null
  company?: { id: number; name: string } | null
  user?: { id: number; name: string } | null
  sales?: { id: number; name: string } | null
  transaction_number?: string
  transaction_date?: string | null
  status: string
  total_amount: number
  items?: TransactionItem[]
  created_at?: string
}

interface RawTransaction extends ValidationInfo {
  id: number
  transaction_number?: string | null
  opportunity?: { id: number; title: string; principal?: { id: number; name: string } | null } | null
  company?: { id: number; name: string } | null
  user?: { id: number; name: string } | null
  sales?: { id: number; name: string } | null
  transaction_date?: string | null
  total_amount: number
  status: string
  items_count?: number
  created_at?: string
}

interface RawTransactionItem {
  id: number
  product?: { id: number; name: string; sku?: string; type?: string } | null
  quantity: number
  unit_price: number
  subtotal: number
}

function mapTransaction(raw: RawTransaction): SalesTransaction {
  return {
    id: raw.id,
    opportunity_id: raw.opportunity?.id ?? null,
    opportunity: raw.opportunity,
    company: raw.company,
    user: raw.user,
    sales: raw.sales ?? raw.user,
    transaction_number: raw.transaction_number ?? undefined,
    transaction_date: raw.transaction_date,
    status: raw.status,
    total_amount: raw.total_amount,
    validation_status: raw.validation_status,
    validation_label: raw.validation_label,
    validation_note: raw.validation_note,
    validated_at: raw.validated_at,
    validator: raw.validator,
    import_id: raw.import_id,
    created_at: raw.created_at,
  }
}

function mapItem(raw: RawTransactionItem): TransactionItem {
  return {
    id: raw.id,
    product_id: raw.product?.id ?? null,
    product: raw.product,
    quantity: raw.quantity,
    unit_price: raw.unit_price,
    subtotal: raw.subtotal,
  }
}

export const transactionsApi = {
  list: async (params?: Record<string, unknown>) => {
    const res = await apiList<RawTransaction>('/transactions', { params })
    return { data: res.data.map(mapTransaction), meta: res.meta }
  },
  get: async (id: number) => {
    const raw = await apiGet<RawTransaction>(`/transactions/${id}`)
    return mapTransaction(raw)
  },
  create: (payload: TransactionPayload) =>
    apiPost<RawTransaction>('/transactions', payload).then(mapTransaction),
  update: (id: number, payload: TransactionPayload) =>
    apiPut<RawTransaction>(`/transactions/${id}`, payload).then(mapTransaction),
  /** Keputusan Manager Sales; dapat dipakai untuk satu atau banyak transaksi. */
  validate: (payload: { ids: number[]; decision: 'VALIDATED' | 'REJECTED'; reason?: string }) =>
    apiPost('/transactions/validate', payload),
  remove: (id: number) => apiDelete(`/transactions/${id}`),
  items: async (id: number) => {
    const res = await apiGet<RawTransactionItem[]>(`/transactions/${id}/items`)
    return res.map(mapItem)
  },
}
