import { apiGet, apiPost } from './http'
import type { RoleObject } from '@/constants'

export interface LoginResponse {
  token: string
  expires_at?: string
  remember?: boolean
  user: {
    id: number
    name: string
    email: string
    role: string | RoleObject
    status: string
  }
}

export interface CaptchaPassResponse {
  captcha_pass: string
  expires_at: string
}

export interface LoginOptions {
  /** Tiket dari verifyCaptcha (wajib bila reCAPTCHA aktif). */
  captchaPass?: string
  /** "Ingat saya": token berlaku lebih lama dan disimpan di localStorage. */
  remember?: boolean
}

export const authApi = {
  verifyCaptcha: (recaptchaToken: string) =>
    apiPost<CaptchaPassResponse>('/auth/captcha', { recaptcha_token: recaptchaToken }),
  login: (email: string, password: string, opts: LoginOptions = {}) =>
    apiPost<LoginResponse>('/auth/login', {
      email,
      password,
      remember: opts.remember ?? false,
      captcha_pass: opts.captchaPass,
    }),
  logout: () => apiPost('/auth/logout'),
  me: () => apiGet('/auth/me'),
}
