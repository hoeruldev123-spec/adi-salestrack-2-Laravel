/**
 * Tiket verifikasi reCAPTCHA dari POST /auth/captcha.
 * Disimpan di sessionStorage (hilang saat tab ditutup) dan wajib dikirim ke /auth/login.
 */
const KEY = 'adcaptchapass'

// Set VITE_RECAPTCHA_ENABLED=false bila backend memakai RECAPTCHA_ENABLED=false.
export const recaptchaEnabled = import.meta.env.VITE_RECAPTCHA_ENABLED !== 'false'

interface StoredPass {
  pass: string
  expiresAt: string
}

export function saveCaptchaPass(pass: string, expiresAt: string) {
  sessionStorage.setItem(KEY, JSON.stringify({ pass, expiresAt } satisfies StoredPass))
}

/** Tiket yang masih berlaku (dengan jeda aman 15 detik), atau null. */
export function getCaptchaPass(): string | null {
  try {
    const raw = sessionStorage.getItem(KEY)
    if (!raw) return null
    const data = JSON.parse(raw) as StoredPass
    if (new Date(data.expiresAt).getTime() - 15_000 <= Date.now()) {
      sessionStorage.removeItem(KEY)
      return null
    }
    return data.pass
  } catch {
    sessionStorage.removeItem(KEY)
    return null
  }
}

export function clearCaptchaPass() {
  sessionStorage.removeItem(KEY)
}
