/** Filter periode berbasis tahun: semua periode, satu tahun, atau rentang tahun. */
export interface YearPeriod {
  from: number | 'ALL'
  to: number | 'ALL'
}

export const ALL_PERIOD: YearPeriod = { from: 'ALL', to: 'ALL' }

/** Parameter query untuk endpoint /analytics/*. */
export function periodParams(period: YearPeriod): Record<string, number | string> {
  if (period.from === 'ALL') return { year: 'ALL' }
  const to = period.to === 'ALL' ? period.from : period.to
  if (to === period.from) return { year: period.from }
  const [a, b] = period.from <= to ? [period.from, to] : [to, period.from]
  return { year_from: a, year_to: b }
}

export function isAllPeriod(period: YearPeriod): boolean {
  return period.from === 'ALL'
}

/** Label singkat, mis. "Semua Periode", "2024", "2022–2024". */
export function periodLabel(period: YearPeriod): string {
  const params = periodParams(period)
  if ('year_from' in params) return `${params.year_from}–${params.year_to}`
  return params.year === 'ALL' ? 'Semua Periode' : String(params.year)
}
