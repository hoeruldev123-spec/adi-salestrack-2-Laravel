<script lang="ts">
export const title = 'Kesimpulan'
export const notes = `
[DRAFT — BAB V belum ditulis. Sesuaikan setelah BAB V selesai.]

Kesimpulan menjawab keempat rumusan masalah:

1. Monte Carlo klasik berhasil diterapkan pada data historis 2020–2025: distribusi frekuensi, probabilitas, kumulatif, interval bilangan acak, dan 10.000 iterasi menghasilkan estimasi per produk, per jasa, dan total. Komponen tren menyesuaikan pola pendapatan yang tumbuh.
2. ADI SalesTrack berhasil dibangun sebagai sistem web (Laravel + Vue) yang mengelola data penjualan dan menampilkan hasil prediksi; 12 skenario Black Box Testing valid dan UAT dengan 6 pengguna menghasilkan 89,5% (Sangat Baik).
3. Backtest tahunan memberi MAPE 18,72% dengan tren (akurasi 81,28%, kategori baik) dan 21,00% tanpa tren (kategori cukup).
4. Proyeksi 2027 (P10 Rp 10,02 M, P50 Rp 13,63 M, P90 Rp 17,42 M) dan estimasi produk/jasa dapat dipakai manajemen untuk menyusun target, anggaran, stok, dan strategi penjualan.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import { forecast2027 as f, mape, pct, rp } from '../data'

const tabs = [
  { key: 'rm1', label: 'RM-01 · Algoritma' },
  { key: 'rm2', label: 'RM-02 · Sistem Web' },
  { key: 'rm3', label: 'RM-03 · Akurasi' },
  { key: 'rm4', label: 'RM-04 · Keputusan' },
]
</script>

<template>
  <SlideFrame kicker="Penutup · BAB V" title="Kesimpulan" draft>
    <SlideTabs :tabs="tabs" vertical class="h-full">
      <template #rm1>
        <div class="rv rounded-2xl bg-white p-7 shadow-sm ring-1 ring-slate-200">
          <p class="text-[1.3rem] font-semibold leading-relaxed text-slate-900">
            Algoritma Monte Carlo klasik berhasil diterapkan pada data historis penjualan 2020–2025 melalui distribusi frekuensi, probabilitas, probabilitas kumulatif, interval bilangan acak, dan 10.000 iterasi simulasi.
          </p>
          <p class="mt-4 text-[1.05rem] leading-relaxed text-slate-600">
            Hasilnya berupa estimasi pendapatan per produk, per jasa, dan total dalam skenario worst case, most likely, dan best case. Opsi komponen tren membuat simulasi mengikuti pola pendapatan yang tumbuh.
          </p>
        </div>
      </template>
      <template #rm2>
        <div class="rv rounded-2xl bg-white p-7 shadow-sm ring-1 ring-slate-200">
          <p class="text-[1.3rem] font-semibold leading-relaxed text-slate-900">
            ADI SalesTrack berhasil dirancang dan dibangun sebagai sistem berbasis web (Laravel REST API + Vue 3) yang mengelola data penjualan secara terpusat dan menampilkan hasil prediksi.
          </p>
          <p class="mt-4 text-[1.05rem] leading-relaxed text-slate-600">12 dari 12 skenario Black Box Testing berstatus valid, termasuk hak akses per role dan simulasi Monte Carlo. UAT oleh 1 Manager Sales dan 5 Sales menghasilkan rata-rata 89,5% (Sangat Baik).</p>
        </div>
      </template>
      <template #rm3>
        <div class="rv rounded-2xl bg-white p-7 shadow-sm ring-1 ring-slate-200">
          <p class="text-[1.3rem] font-semibold leading-relaxed text-slate-900">
            Backtest tahunan 2022–2025 menghasilkan MAPE <span class="text-primary-700">{{ pct(mape.trend) }}</span> dengan komponen tren (akurasi {{ pct(100 - mape.trend) }}, kategori <b>baik</b>).
          </p>
          <p class="mt-4 text-[1.05rem] leading-relaxed text-slate-600">Metode klasik tanpa tren menghasilkan MAPE {{ pct(mape.plain) }} (kategori cukup).</p>
        </div>
      </template>
      <template #rm4>
        <div class="rv rounded-2xl bg-white p-7 shadow-sm ring-1 ring-slate-200">
          <p class="text-[1.3rem] font-semibold leading-relaxed text-slate-900">
            Proyeksi 2027 — P10 {{ rp(f.trend.p10) }}, P50 {{ rp(f.trend.p50) }}, P90 {{ rp(f.trend.p90) }} — tersedia di dashboard dan laporan sebagai bahan pertimbangan manajemen.
          </p>
          <p class="mt-4 text-[1.05rem] leading-relaxed text-slate-600">Estimasi produk ({{ rp(f.produk) }}) dan jasa ({{ rp(f.jasa) }}) membantu perencanaan target, anggaran, stok, dan strategi penjualan.</p>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
