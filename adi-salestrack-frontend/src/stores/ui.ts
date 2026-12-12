import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface Toast {
  id: number
  type: 'success' | 'error' | 'info'
  message: string
  duration: number
}

export type ConfirmVariant = 'delete' | 'logout' | 'warning' | 'info'

export interface ConfirmState {
  open: boolean
  title: string
  message: string
  confirmLabel: string
  danger: boolean
  variant: ConfirmVariant
  resolve: ((value: boolean) => void) | null
}

/** Jenis popup animasi di tengah layar setelah aksi berhasil/gagal. */
export type FeedbackKind = 'delete' | 'create' | 'update' | 'success' | 'logout' | 'error'

export interface FeedbackState {
  id: number
  kind: FeedbackKind
  title: string
  message: string
}

const FEEDBACK_TITLES: Record<FeedbackKind, string> = {
  delete: 'Berhasil Dihapus',
  create: 'Berhasil Dibuat',
  update: 'Perubahan Tersimpan',
  success: 'Berhasil',
  logout: 'Sampai Jumpa!',
  error: 'Terjadi Kesalahan',
}

const FEEDBACK_DURATION: Record<FeedbackKind, number> = {
  delete: 2400,
  create: 2000,
  update: 2000,
  success: 2000,
  logout: 2000,
  error: 2600,
}

const CONFIRM_TITLES: Record<ConfirmVariant, string> = {
  delete: 'Hapus data ini?',
  logout: 'Keluar dari aplikasi?',
  warning: 'Konfirmasi',
  info: 'Konfirmasi',
}

let toastId = 0
let feedbackId = 0
let feedbackTimer: ReturnType<typeof setTimeout> | null = null

export const useUiStore = defineStore('ui', () => {
  const sidebarOpen = ref(true)

  /** Sidebar desktop diciutkan jadi rail ikon. Diingat per browser. */
  const SIDEBAR_KEY = 'salestrack.sidebarCollapsed'
  const sidebarCollapsed = ref(readSidebarCollapsed())
  function readSidebarCollapsed(): boolean {
    try {
      return localStorage.getItem(SIDEBAR_KEY) === '1'
    } catch {
      return false
    }
  }
  function setSidebarCollapsed(value: boolean) {
    sidebarCollapsed.value = value
    try {
      localStorage.setItem(SIDEBAR_KEY, value ? '1' : '0')
    } catch {
      // localStorage tidak tersedia (mode privat) -> cukup simpan di memori
    }
  }
  function toggleSidebar() {
    setSidebarCollapsed(!sidebarCollapsed.value)
  }
  const toasts = ref<Toast[]>([])
  const feedback = ref<FeedbackState | null>(null)
  const confirm = ref<ConfirmState>({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Hapus',
    danger: true,
    variant: 'delete',
    resolve: null,
  })

  /** Toast kecil di pojok kanan atas. Timer dikelola oleh ToastItem (bisa di-pause saat hover). */
  function notify(type: Toast['type'], message: string, duration = type === 'error' ? 6000 : 4500) {
    const id = ++toastId
    toasts.value.push({ id, type, message, duration })
    if (toasts.value.length > 4) toasts.value.splice(0, toasts.value.length - 4)
  }

  function dismiss(id: number) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  /**
   * Popup animasi di tengah layar, mis. dokumen "terbuang" ke tong sampah setelah hapus.
   * Menutup sendiri setelah animasi selesai, atau saat diklik.
   */
  function celebrate(kind: FeedbackKind, message: string, title?: string) {
    if (feedbackTimer) clearTimeout(feedbackTimer)
    feedback.value = { id: ++feedbackId, kind, title: title ?? FEEDBACK_TITLES[kind], message }
    feedbackTimer = setTimeout(dismissFeedback, FEEDBACK_DURATION[kind])
  }

  function dismissFeedback() {
    if (feedbackTimer) clearTimeout(feedbackTimer)
    feedbackTimer = null
    feedback.value = null
  }

  function askConfirmation(opts: {
    title?: string
    message: string
    confirmLabel?: string
    danger?: boolean
    variant?: ConfirmVariant
  }): Promise<boolean> {
    // Jawab permintaan sebelumnya (jika ada) agar promise lama tidak menggantung.
    confirm.value.resolve?.(false)
    const danger = opts.danger ?? true
    const confirmLabel = opts.confirmLabel ?? 'Hapus'
    const variant: ConfirmVariant =
      opts.variant ?? (danger ? (/hapus/i.test(confirmLabel) ? 'delete' : 'warning') : 'info')
    return new Promise((resolve) => {
      confirm.value = {
        open: true,
        title: opts.title ?? CONFIRM_TITLES[variant],
        message: opts.message,
        confirmLabel,
        danger,
        variant,
        resolve,
      }
    })
  }

  function closeConfirm(result: boolean) {
    confirm.value.resolve?.(result)
    confirm.value.open = false
    confirm.value.resolve = null
  }

  return {
    sidebarOpen,
    sidebarCollapsed,
    setSidebarCollapsed,
    toggleSidebar,
    toasts,
    feedback,
    confirm,
    notify,
    dismiss,
    celebrate,
    dismissFeedback,
    askConfirmation,
    closeConfirm,
  }
})
