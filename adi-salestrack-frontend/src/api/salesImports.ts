import { apiGet, http, type ApiResponse } from './http'

export interface ImportRow {
  line: number
  nomor_referensi: string
  tanggal: string
  pelanggan: string
  sales: string
  produk: string
  jumlah: number
  harga_satuan: number
  subtotal: number
  status: string
}

export interface ImportPreview {
  file_name: string
  total_rows: number
  valid_rows: number
  invalid_rows: number
  transaction_count: number
  total_amount: number
  rows: ImportRow[]
  errors: Array<{ line: number; nomor_referensi: string; messages: string[] }>
}

export interface SalesImport {
  id: number
  file_name: string
  total_rows: number
  success_rows: number
  failed_rows: number
  status: string
  user?: { id: number; name: string } | null
  created_at: string
}

function fileBody(file: File): FormData {
  const body = new FormData()
  body.append('file', file)
  return body
}

export const salesImportsApi = {
  history: () => apiGet<SalesImport[]>('/sales-imports'),
  preview: (file: File) =>
    http.post<ApiResponse<ImportPreview>>('/sales-imports/preview', fileBody(file)).then((r) => r.data.data),
  import: (file: File) => http.post<ApiResponse<SalesImport>>('/sales-imports', fileBody(file)).then((r) => r.data),
}
