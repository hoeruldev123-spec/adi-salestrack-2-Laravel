import { apiDelete, apiList, apiPost, apiPut } from './http'
import type { RoleObject } from '@/constants'

export interface User {
  id: number
  name: string
  email: string
  role: string | RoleObject
  status: string
  gender?: 'MALE' | 'FEMALE' | null
  phone?: string | null
  position?: string | null
  avatar?: string | null
  avatar_upload?: string | null
  created_at?: string
}

export interface UserExtraFields {
  gender?: 'MALE' | 'FEMALE' | null
  phone?: string | null
  position?: string | null
}

export const usersApi = {
  list: (params?: Record<string, unknown>) =>
    apiList<User>('/users', { params }),
  create: (payload: { name: string; email: string; role_id: number; status: string; password: string } & UserExtraFields) =>
    apiPost<User>('/users', payload),
  update: (id: number, payload: { name: string; email: string; role_id?: number; status: string } & UserExtraFields) =>
    apiPut<User>(`/users/${id}`, payload),
  remove: (id: number) => apiDelete(`/users/${id}`),
}
