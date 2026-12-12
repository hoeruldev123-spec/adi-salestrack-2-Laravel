import { apiDelete, apiGet, apiPost, apiPut } from './http'
import type { AuthUser } from '@/stores/auth'

export interface ProfileUpdatePayload {
  name: string
  email: string
  gender: string | null
  phone: string | null
  position: string | null
  address: string | null
  bio: string | null
  avatar: string | null
  current_password?: string
  password?: string
  password_confirmation?: string
}

export const profileApi = {
  show: () => apiGet<AuthUser>('/profile'),
  update: (payload: ProfileUpdatePayload) => apiPut<AuthUser>('/profile', payload),
  uploadAvatar: (photo: Blob, filename: string) => {
    const fd = new FormData()
    fd.append('photo', photo, filename)
    return apiPost<AuthUser>('/profile/avatar', fd)
  },
  removeAvatar: () => apiDelete<AuthUser>('/profile/avatar'),
}
