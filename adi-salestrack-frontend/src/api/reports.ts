import { apiGet, http } from './http'
import type { ForecastResultSummary, MonthlyEvaluationPeriod } from './forecasts'

export interface ReportCompany {
  name: string
  address: string
}

export interface SalesReport {
  company: ReportCompany
  period: { start_date: string; end_date: string }
  summary: { transaction_count: number; total_revenue: number; average: number }
  by_sales: Array<{ name: string | null; transaction_count: number; total_revenue: number }>
  rows: Array<{
    transaction_number: string
    transaction_date: string
    company: string | null
    sales: string | null
    products: string
    total_amount: number
  }>
}

export interface ForecastReport {
  company: ReportCompany
  forecast: Omit<ForecastResultSummary, 'opportunities'> | null
  periods: MonthlyEvaluationPeriod[]
  mape: number | null
}

export interface SalesReportFilter {
  start_date: string
  end_date: string
  sales_id?: number
}

async function downloadCsv(url: string, fileName: string, params?: SalesReportFilter) {
  const res = await http.get<Blob>(url, { params, responseType: 'blob' })
  saveBlob(res.data, fileName)
}

export function saveBlob(blob: Blob, fileName: string) {
  const link = document.createElement('a')
  link.href = URL.createObjectURL(blob)
  link.download = fileName
  link.click()
  URL.revokeObjectURL(link.href)
}

export const reportsApi = {
  sales: (params: SalesReportFilter) => apiGet<SalesReport>('/reports/sales', { params }),
  forecast: (id: number) => apiGet<ForecastReport>(`/reports/forecast/${id}`),
  downloadSales: (params: SalesReportFilter) =>
    downloadCsv('/reports/sales/export', `laporan-penjualan-${params.start_date}-${params.end_date}.csv`, params),
  downloadForecast: (id: number) => downloadCsv(`/reports/forecast/${id}/export`, `laporan-prediksi-${id}.csv`),
}
