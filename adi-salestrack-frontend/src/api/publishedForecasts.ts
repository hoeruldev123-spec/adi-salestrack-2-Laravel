import { apiGet, apiList } from './http'

export interface PublishedForecast {
  id: number
  name: string
  forecast_type: string
  forecast_start_date: string | null
  forecast_end_date: string | null
  simulation_count: number
  use_trend: boolean
  p10: number
  p50: number
  p90: number
  mean: number
  published_at: string | null
  publisher?: { id: number; name: string } | null
}

export interface PublishedForecastDetail {
  forecast: PublishedForecast
  histogram: Array<{ bin_start: number; bin_end: number; count: number }>
}

export const publishedForecastsApi = {
  list: (params?: Record<string, unknown>) => apiList<PublishedForecast>('/published-forecasts', { params }),
  get: (id: number) => apiGet<PublishedForecastDetail>(`/published-forecasts/${id}`),
}
