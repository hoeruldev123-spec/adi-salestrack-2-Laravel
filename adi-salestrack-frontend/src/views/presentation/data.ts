/**
 * Semua angka & teks identitas presentasi dikumpulkan di sini supaya revisi cukup di satu tempat.
 * Sumber: laporan TA (halaman judul, persetujuan, BAB I, BAB IV) dan data seeder aplikasi
 * (database/data/sales_pipeline.json). Data penelitian 2020–2025, cut-off 30 September 2025.
 */

export const identity = {
  title: 'Implementasi Algoritma Monte Carlo untuk Prediksi Pendapatan Penjualan pada Sistem Berbasis Web',
  caseStudy: 'Studi Kasus: PT All Data International',
  student: 'Hoerul Umam',
  nim: '411222003',
  peminatan: 'Software Engineering',
  prodi: 'Program Studi Teknik Informatika',
  fakultas: 'Fakultas Teknik dan Informatika',
  kampus: 'Universitas Dian Nusantara',
  kota: 'Jakarta',
  periode: 'Januari 2027',
  pembimbing: 'Bias Yulisa Geni, M.Kom.',
  kaprodi: 'Anita Ratnasari, M.Kom.',
  app: 'ADI SalesTrack',
  appUrl: 'salestrack.digitalpresisi.com',
}

/** Logo kampus: file lokal (opsional, taruh di public/presentasi/) lalu fallback ke URL kampus. */
export const logoUndira = {
  local: '/presentasi/logo-undira.png',
  remote: 'https://undira.ac.id/assets/image/logo/LOGO%20UNDIRA.png',
}

/** Ringkasan data penelitian (seeder = Google Sheet Sales_Pipeline). */
export const dataset = {
  totalDeals: 167,
  wonDeals: 138,
  wonRevenue: 52.97, // miliar Rupiah
  lostDeals: 15,
  openDeals: 14,
  openPipeline: 6.77, // miliar Rupiah
  months: 69, // titik data pendapatan bulanan
  cutoff: '30 September 2025',
}

/** Pendapatan tercatat (transaksi PAID) per tahun, miliar Rupiah. 2025 hanya Jan–Sep. */
export const yearlyRevenue = [
  { year: '2020', value: 6.15, deals: 14 },
  { year: '2021', value: 7.85, deals: 25 },
  { year: '2022', value: 9.43, deals: 28 },
  { year: '2023', value: 10.13, deals: 26 },
  { year: '2024', value: 12.12, deals: 26 },
  { year: '2025*', value: 7.3, deals: 19 },
]

/** Proyeksi 2027 (10.000 iterasi), miliar Rupiah. */
export const forecast2027 = {
  plain: { p10: 6.55, p50: 8.93, p90: 11.6 },
  trend: { p10: 10.02, p50: 13.63, p90: 17.42 },
  trendDetail: { min: 5.36, p25: 11.61, p75: 15.46, max: 26.85, mean: 13.68 },
  produk: 11.47,
  jasa: 2.34,
  target: 12,
  targetProbability: 71.31,
}

/** Backtest tahunan (Tabel 4.13): P50 dibandingkan realisasi, miliar Rupiah. */
export const backtest = [
  { year: '2022', actual: 9.43, plain: 7.04, trend: 6.77, errPlain: 25.32, errTrend: 28.18 },
  { year: '2023', actual: 10.13, plain: 8.19, trend: 10.86, errPlain: 19.16, errTrend: 7.23 },
  { year: '2024', actual: 12.12, plain: 8.33, trend: 11.61, errPlain: 31.28, errTrend: 4.21 },
  { year: '2025*', actual: 7.3, plain: 6.69, trend: 9.87, errPlain: 8.25, errTrend: 35.26 },
]

export const mape = {
  plain: 21.0,
  trend: 18.72,
  plainGap: 26.45,
  trendGap: 21.63,
}

/** Skala interpretasi MAPE sesuai BAB I. */
export const mapeScale = [
  { label: 'Sangat baik', range: '< 10%', from: 0, to: 10, color: '#10b981' },
  { label: 'Baik', range: '10–20%', from: 10, to: 20, color: '#6366f1' },
  { label: 'Cukup', range: '20–50%', from: 20, to: 50, color: '#f59e0b' },
  { label: 'Buruk', range: '> 50%', from: 50, to: 60, color: '#ef4444' },
]

export function rp(value: number, digits = 2): string {
  return `Rp ${value.toLocaleString('id-ID', { minimumFractionDigits: digits, maximumFractionDigits: digits })} M`
}

export function pct(value: number, digits = 2): string {
  return `${value.toLocaleString('id-ID', { minimumFractionDigits: digits, maximumFractionDigits: digits })}%`
}

/** Palet warna yang sama dengan tema frontend (Tailwind indigo/slate). */
export const palette = {
  primary: '#4f46e5',
  primarySoft: '#a5b4fc',
  primaryLight: '#e0e7ff',
  slate: '#94a3b8',
  slateDark: '#334155',
  emerald: '#10b981',
  amber: '#f59e0b',
  red: '#ef4444',
  cyan: '#06b6d4',
}

/**
 * Pendapatan bulanan (juta Rupiah) Jan 2020 – Sep 2025 = 69 titik data (bulan tanpa transaksi = 0).
 * Dihitung dari database/data/sales_pipeline.json (deal Closed Won / PO Released, tanggal closing).
 * Nilai 2020–2023 sama persis dengan Tabel 4.12 laporan.
 */
const monthlyRaw: Record<string, number> = {
  '2020-01': 450, '2020-02': 750, '2020-03': 1100, '2020-04': 750, '2020-05': 400, '2020-06': 1600,
  '2020-07': 275, '2020-08': 825, '2021-01': 850, '2021-02': 225, '2021-03': 272, '2021-04': 1197,
  '2021-05': 800, '2021-06': 825, '2021-07': 207.6, '2021-08': 900, '2021-09': 857.4, '2021-10': 150,
  '2021-11': 1175, '2021-12': 390, '2022-01': 587.4, '2022-02': 225, '2022-03': 870, '2022-04': 800,
  '2022-05': 177.6, '2022-06': 550, '2022-07': 1197, '2022-08': 157.6, '2022-09': 1862.4, '2022-10': 450,
  '2022-11': 600, '2022-12': 1950, '2023-01': 620, '2023-02': 112.4, '2023-03': 1200, '2023-04': 570,
  '2023-05': 1462.4, '2023-06': 447, '2023-07': 2975, '2023-08': 745, '2023-09': 300, '2023-10': 1012.4,
  '2023-11': 450, '2023-12': 237.4, '2024-01': 1900, '2024-02': 358, '2024-03': 1350, '2024-04': 672,
  '2024-05': 1050, '2024-06': 747, '2024-07': 537, '2024-08': 350, '2024-09': 850, '2024-10': 457,
  '2024-11': 2075, '2024-12': 1775, '2025-01': 1350, '2025-02': 547, '2025-03': 600, '2025-04': 352,
  '2025-05': 1000, '2025-06': 347, '2025-07': 537, '2025-08': 1375, '2025-09': 1187,
}

export const monthlyRevenue: { month: string; value: number }[] = (() => {
  const out: { month: string; value: number }[] = []
  for (let y = 2020; y <= 2025; y++) {
    for (let m = 1; m <= 12; m++) {
      if (y === 2025 && m > 9) break
      const key = `${y}-${String(m).padStart(2, '0')}`
      out.push({ month: key, value: monthlyRaw[key] ?? 0 })
    }
  }
  return out
})()

/**
 * Perhitungan manual Monte Carlo (laporan 4.3.1, Tabel 4.12–4.18):
 * data latih Jan 2020 – Des 2023 (48 bulan), prediksi 2024. Nilai dalam juta Rupiah.
 */
export const manualCalc = {
  trainFrom: '2020-01',
  trainTo: '2023-12',
  /** 12 bilangan acak iterasi ke-1 (Tabel 4.14), sama dengan yang dibangkitkan aplikasi (mt_rand, seed 20282). */
  r1: [0.1517, 0.9746, 0.9543, 0.0164, 0.7341, 0.5805, 0.7162, 0.676, 0.65, 0.7171, 0.0045, 0.5016],
  iterations: [
    { no: 1, classes: '1-7-7-1-3-3-3-3-3-3-1-3', total: 9520 },
    { no: 2, classes: '1-2-2-4-2-3-1-3-1-2-3-3', total: 6247.5 },
    { no: 3, classes: '1-3-1-3-2-1-1-3-2-1-7-3', total: 6545 },
  ],
  expected: 8330,
  appMean: 8346.1245,
  app: { p10: 5950, p50: 8330, p90: 11007.5 },
  actual2024: 12121.4,
  ape2024: 31.28,
  trend: { a: 498.1483, b: 8.5518, iter1: 14505.53, p50: 11611.398123, ape2024: 4.21 },
}

/** Tabel 4.18: validasi perhitungan manual terhadap keluaran aplikasi. */
export const manualValidation = [
  { k: 'Lebar kelas tanpa tren (Rp juta)', manual: '297,50', app: '297,50', note: 'Sama' },
  { k: 'Total iterasi ke-1 tanpa tren', manual: '9.520,00', app: '9.520,00', note: 'Sama' },
  { k: 'Total iterasi ke-2 tanpa tren', manual: '6.247,50', app: '6.247,50', note: 'Sama' },
  { k: 'Total iterasi ke-3 tanpa tren', manual: '6.545,00', app: '6.545,00', note: 'Sama' },
  { k: 'Total iterasi ke-1 tren', manual: '14.505,53', app: '14.505,53', note: 'Sama' },
  { k: 'Total iterasi ke-2 tren', manual: '8.979,15', app: '8.979,15', note: 'Sama' },
  { k: 'Total iterasi ke-3 tren', manual: '9.392,39', app: '9.392,39', note: 'Sama' },
  { k: 'Garis tren a', manual: '498,15', app: '498,15', note: 'Sama' },
  { k: 'Garis tren b', manual: '8,55', app: '8,55', note: 'Sama' },
  { k: 'Nilai harapan 2024 vs rata-rata 10.000 iterasi (tanpa tren)', manual: '8.330,00', app: '8.346,12', note: 'Selisih 0,19%' },
  { k: 'MAPE tanpa tren', manual: '21,00%', app: '21,00%', note: 'Sama' },
  { k: 'MAPE dengan tren', manual: '18,72%', app: '18,72%', note: 'Sama' },
]

/** UAT (Tabel 4.21–4.22): 1 Manager Sales + 5 Sales, skala Likert 1–5. */
export const uat = {
  respondents: 6,
  formula: 'P = (Skor Aktual / Skor Maksimum) × 100%',
  aspects: [
    { name: 'Kesesuaian Fungsional', en: 'Functional Suitability', value: 92.0 },
    { name: 'Kemudahan Penggunaan', en: 'Usability', value: 88.5 },
    { name: 'Kejelasan Informasi Prediksi', en: 'Clarity of Prediction', value: 87.5 },
    { name: 'Kemanfaatan Keputusan', en: 'Business Utility', value: 90.0 },
  ],
  average: 89.5,
  scale: [
    { from: 0, to: 20, label: 'Sangat Buruk' },
    { from: 21, to: 40, label: 'Buruk' },
    { from: 41, to: 60, label: 'Cukup' },
    { from: 61, to: 80, label: 'Baik' },
    { from: 81, to: 100, label: 'Sangat Baik' },
  ],
}
