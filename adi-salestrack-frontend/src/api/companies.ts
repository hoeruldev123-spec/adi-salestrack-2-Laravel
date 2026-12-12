import { apiDelete, apiGet, apiList, apiPost, apiPut } from './http'

export type CompanyVerification = 'VERIFIED' | 'UNVERIFIED'

export interface Company {
  id: number
  name: string
  npwp?: string | null
  industry?: string
  email?: string
  phone?: string
  address?: string
  status: string
  verification_status?: CompanyVerification
  verification_label?: string
  created_by?: number | null
  creator?: { id: number; name: string } | null
  verified_by?: number | null
  verifier?: { id: number; name: string } | null
  verified_at?: string | null
  can?: { update: boolean; delete: boolean; verify: boolean } | null
  created_at?: string
}

export const companiesApi = {
  list: (params?: Record<string, unknown>) =>
    apiList<Company>('/companies', { params }),
  create: (payload: Partial<Company>) => apiPost<Company>('/companies', payload),
  update: (id: number, payload: Partial<Company>) => apiPut<Company>(`/companies/${id}`, payload),
  remove: (id: number) => apiDelete(`/companies/${id}`),
  verify: (id: number) => apiPost<Company>(`/companies/${id}/verify`),
  duplicates: (params: { name?: string; npwp?: string; ignore_id?: number }) =>
    apiGet<Company[]>('/companies/duplicates', { params }),
}
