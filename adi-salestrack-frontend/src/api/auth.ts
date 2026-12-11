import { apiGet, apiPost } from './http'
import type { RoleObject } from '@/constants'

export interface LoginResponse {
  token: string
  user: {
    id: number
    name: string
    email: string
    role: string | RoleObject
    status: string
  }
}

export const authApi = {
  login: (email: string, password: string, recaptchaToken?: string) =>
    apiPost<LoginResponse>('/auth/login', { email, password, recaptcha_token: recaptchaToken }),
  logout: () => apiPost('/auth/logout'),
  me: () => apiGet('/auth/me'),
}
