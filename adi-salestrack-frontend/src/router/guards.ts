import type { Router } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getCaptchaPass, recaptchaEnabled } from '@/utils/captchaPass'

const AUTH_PAGES = ['landing', 'verify', 'login']

export function installRouterGuards(router: Router) {
  router.beforeEach(async (to) => {
    const auth = useAuthStore()
    const isPublic = to.meta.public === true

    if (isPublic) {
      if (AUTH_PAGES.includes(to.name as string) && auth.isAuthenticated) {
        return { name: 'dashboard' }
      }
      // Halaman login hanya tampil setelah lolos verifikasi reCAPTCHA.
      if (to.name === 'login' && recaptchaEnabled && !getCaptchaPass()) {
        return { name: 'verify', query: to.query }
      }
      if (to.name === 'verify' && !recaptchaEnabled) {
        return { name: 'login', query: to.query }
      }
      return true
    }

    if (!auth.isAuthenticated) {
      return { name: 'landing', query: to.fullPath === '/' ? {} : { redirect: to.fullPath } }
    }

    if (!auth.user) {
      await auth.fetchMe()
    }

    const roles = (to.meta.roles as string[] | undefined) ?? []
    if (roles.length > 0 && !auth.hasRole(roles)) {
      return { name: 'dashboard' }
    }

    return true
  })
}
