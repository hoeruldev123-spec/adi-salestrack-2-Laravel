import { inject, onBeforeUnmount, type InjectionKey, type Ref } from 'vue'

/**
 * Langkah di dalam slide (mis. tab). Tombol "next" mengisi langkah dulu,
 * baru pindah slide saat semua langkah habis. Shift+panah melewati langkah.
 */
export interface StepHandler {
  next: () => boolean
  prev: () => boolean
}

export interface PresentationContext {
  registerStep: (handler: StepHandler) => () => void
  /** Ukuran 1rem saat ini (px), dipakai untuk font grafik. */
  remPx: Ref<number>
  /** true pada layar sempit: slide mengalir dan bisa di-scroll. */
  compact: Ref<boolean>
}

export const PRESENTATION_KEY: InjectionKey<PresentationContext> = Symbol('presentation')

export function usePresentation(): PresentationContext | null {
  return inject(PRESENTATION_KEY, null)
}

/** Daftarkan langkah di slide aktif; otomatis dilepas saat komponen dilepas. */
export function useSlideSteps(handler: StepHandler) {
  const ctx = usePresentation()
  if (!ctx) return
  const off = ctx.registerStep(handler)
  onBeforeUnmount(off)
}
