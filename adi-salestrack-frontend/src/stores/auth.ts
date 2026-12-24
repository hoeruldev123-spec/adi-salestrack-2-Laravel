import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authApi, type LoginOptions, type LoginResponse } from '@/api/auth'
import { roleNameOf, type Role, type RoleObject } from '@/constants'
import { resetPeriodFilter } from '@/composables/usePeriodFilter'

const TOKEN_KEY = 'adtoken'

// "Ingat saya" -> localStorage (bertahan setelah browser ditutup);
// selain itu sessionStorage (hilang saat tab/browser ditutup).
function readToken(): string | null {
  return localStorage.getItem(TOKEN_KEY) ?? sessionStorage.getItem(TOKEN_KEY)
}

export interface AuthUser {
  id: number
  name: string
  email: string
  role: Role | RoleObject | string
  status: string
  gender?: 'MALE' | 'FEMALE' | null
  phone?: string | null
  position?: string | null
  address?: string | null
  bio?: string | null
  avatar?: string | null
  avatar_upload?: string | null
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(readToken())
  const user = ref<AuthUser | null>(null)

  const isAuthenticated = computed(() => !!token.value)
  const roleName = computed(() => roleNameOf(user.value?.role))
  const isAdmin = computed(() => roleName.value === 'ADMIN')
  const isSales = computed(() => roleName.value === 'SALES')
  const isSalesManager = computed(() => roleName.value === 'SALES_MANAGER')

  function setSession(res: LoginResponse, remember = false) {
    token.value = res.token
    user.value = res.user
    localStorage.removeItem(TOKEN_KEY)
    sessionStorage.removeItem(TOKEN_KEY)
    ;(remember ? localStorage : sessionStorage).setItem(TOKEN_KEY, res.token)
  }

  async function login(email: string, password: string, opts: LoginOptions = {}) {
    const res = await authApi.login(email, password, opts)
    setSession(res, opts.remember ?? false)
    return res
  }

  async function fetchMe() {
    try {
      user.value = (await authApi.me()) as AuthUser
    } catch {
      clearSession()
    }
  }

  /** Perbarui data user di store (mis. setelah edit profil) tanpa login ulang. */
  function setUser(next: AuthUser) {
    user.value = { ...(user.value ?? {}), ...next } as AuthUser
  }

  async function logout() {
    try {
      await authApi.logout()
    } catch {
      // ignore
    }
    clearSession()
  }

  function clearSession() {
    token.value = null
    user.value = null
    localStorage.removeItem(TOKEN_KEY)
    sessionStorage.removeItem(TOKEN_KEY)
    resetPeriodFilter()
  }

  function hasRole(roles?: string[]) {
    if (!roles || roles.length === 0) return true
    return roles.includes(roleName.value)
  }

  function canAccess(menu: string): boolean {
    // Sesuai matriks hak akses tiga role (Tabel 4.19 pada laporan).
    const matrix: Record<string, Role[]> = {
      dashboard: ['ADMIN', 'SALES', 'SALES_MANAGER'],
      master: ['ADMIN'],
      catalog: ['ADMIN', 'SALES', 'SALES_MANAGER'],
      opportunities: ['SALES', 'SALES_MANAGER'],
      activities: ['SALES', 'SALES_MANAGER'],
      transactions: ['ADMIN', 'SALES', 'SALES_MANAGER'],
      transaction_validation: ['SALES_MANAGER'],
      sales_targets: ['SALES_MANAGER'],
      sales_imports: ['ADMIN'],
      analytics: ['ADMIN', 'SALES', 'SALES_MANAGER'],
      forecast: ['SALES_MANAGER'],
      simulation_results: ['SALES_MANAGER'],
      recommendations: ['SALES_MANAGER'],
      scenario: ['SALES_MANAGER'],
      evaluation: ['SALES_MANAGER'],
      published_forecasts: ['SALES', 'SALES_MANAGER'],
      reports: ['ADMIN', 'SALES', 'SALES_MANAGER'],
      activity_logs: ['ADMIN'],
      settings: ['ADMIN'],
    }
    return (matrix[menu] ?? []).includes(roleName.value as Role)
  }

  return {
    token,
    user,
    isAuthenticated,
    roleName,
    isAdmin,
    isSales,
    isSalesManager,
    login,
    logout,
    fetchMe,
    setUser,
    setSession,
    clearSession,
    hasRole,
    canAccess,
  }
})
