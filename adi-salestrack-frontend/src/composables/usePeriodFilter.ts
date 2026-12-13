import { ref, watch } from 'vue'
import { ALL_PERIOD, type YearPeriod } from '@/utils/period'

/**
 * Filter periode yang dipakai bersama oleh Dashboard dan Analytics. Disimpan di
 * sessionStorage (hanya di browser, tanpa request ke server) sehingga tetap sama saat
 * pindah halaman atau refresh, dan hilang saat tab ditutup atau logout.
 */
export const PERIOD_STORAGE_KEY = 'salestrack.periodFilter'

function isYear(v: unknown): v is number | 'ALL' {
  return v === 'ALL' || (typeof v === 'number' && Number.isInteger(v) && v > 1900 && v < 3000)
}

function load(): YearPeriod {
  try {
    const raw = JSON.parse(sessionStorage.getItem(PERIOD_STORAGE_KEY) ?? 'null')
    if (raw && isYear(raw.from) && isYear(raw.to)) return { from: raw.from, to: raw.to }
  } catch {
    // nilai rusak: kembali ke default
  }
  return { ...ALL_PERIOD }
}

const period = ref<YearPeriod>(load())

watch(
  period,
  (value) => sessionStorage.setItem(PERIOD_STORAGE_KEY, JSON.stringify(value)),
  { deep: true },
)

export function usePeriodFilter() {
  return period
}

export function resetPeriodFilter() {
  period.value = { ...ALL_PERIOD }
  sessionStorage.removeItem(PERIOD_STORAGE_KEY)
}
