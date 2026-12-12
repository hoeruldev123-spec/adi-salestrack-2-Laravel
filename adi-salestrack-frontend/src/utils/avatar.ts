import { roleNameOf } from '@/constants'

export type Gender = 'MALE' | 'FEMALE'

export const GENDER_OPTIONS: { value: Gender; label: string }[] = [
  { value: 'MALE', label: 'Laki-laki' },
  { value: 'FEMALE', label: 'Perempuan' },
]

export function genderLabel(value?: string | null): string {
  return GENDER_OPTIONS.find((g) => g.value === value)?.label ?? '-'
}

/**
 * Foto profil bawaan ada di src/assets/avatars dan dibaca otomatis oleh Vite.
 * Pengelompokan berdasarkan awalan nama file:
 *   admin-*          -> ADMIN
 *   manager-sales-*  -> SALES_MANAGER
 *   management-*     -> MANAGEMENT (belum ada; sementara memakai inisial)
 *   sales-pria-*     -> SALES laki-laki
 *   sales-wanita-*   -> SALES perempuan
 * Untuk menambah foto cukup taruh file baru dengan awalan di atas.
 */
const AVATAR_MODULES = import.meta.glob('../assets/avatars/*.{jpg,jpeg,png,webp}', {
  eager: true,
  import: 'default',
}) as Record<string, string>

const AVATAR_URLS: Record<string, string> = Object.fromEntries(
  Object.entries(AVATAR_MODULES).map(([path, url]) => [path.split('/').pop() as string, url]),
)

const byPrefix = (prefix: string) =>
  Object.keys(AVATAR_URLS)
    .filter((f) => f.startsWith(prefix))
    .sort()

export const AVATAR_FILES = {
  ADMIN: byPrefix('admin-'),
  SALES_MANAGER: byPrefix('manager-sales-'),
  MANAGEMENT: byPrefix('management-'),
  SALES_MALE: byPrefix('sales-pria-'),
  SALES_FEMALE: byPrefix('sales-wanita-'),
} as const

export interface AvatarSubject {
  id?: number
  name?: string
  role?: unknown
  gender?: string | null
  avatar?: string | null
  /** Nama file foto yang diunggah user sendiri (prioritas utama). */
  avatar_upload?: string | null
}

/** Foto yang boleh dipilih untuk kombinasi role + jenis kelamin. */
export function avatarOptions(role: unknown, gender?: string | null): readonly string[] {
  switch (roleNameOf(role)) {
    case 'ADMIN':
      return AVATAR_FILES.ADMIN
    case 'SALES_MANAGER':
      return AVATAR_FILES.SALES_MANAGER
    case 'MANAGEMENT':
      return AVATAR_FILES.MANAGEMENT
    case 'SALES':
      if (gender === 'MALE') return AVATAR_FILES.SALES_MALE
      if (gender === 'FEMALE') return AVATAR_FILES.SALES_FEMALE
      return []
    default:
      return []
  }
}

/**
 * Nama file foto untuk user: pilihan user sendiri bila masih cocok dengan
 * role/gender-nya, selain itu dipilih otomatis (tetap sama untuk user yang
 * sama, berdasarkan id). null = tampilkan inisial.
 */
export function resolveAvatarFile(user?: AvatarSubject | null): string | null {
  if (!user) return null
  const options = avatarOptions(user.role, user.gender)
  if (!options.length) return null
  if (user.avatar && options.includes(user.avatar)) return user.avatar
  return options[Math.abs(user.id ?? 0) % options.length]
}

export function avatarSrc(file: string): string {
  return AVATAR_URLS[file] ?? ''
}

const API_BASE = (import.meta.env.VITE_API_BASE_URL || '/api/v1').replace(/\/+$/, '')

/** URL foto yang diunggah user (disajikan lewat API, tanpa storage:link). */
export function uploadedAvatarSrc(file: string): string {
  return `${API_BASE}/avatars/${encodeURIComponent(file)}`
}

export function avatarUrl(user?: AvatarSubject | null): string | null {
  if (user?.avatar_upload) return uploadedAvatarSrc(user.avatar_upload)
  const file = resolveAvatarFile(user)
  return file ? avatarSrc(file) : null
}

export function initialsOf(name?: string | null): string {
  const parts = (name ?? '').trim().split(/\s+/).filter(Boolean)
  if (!parts.length) return 'U'
  return (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase()
}
