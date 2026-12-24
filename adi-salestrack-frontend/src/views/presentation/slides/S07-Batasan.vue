<script lang="ts">
export const title = 'Batasan Penelitian'
export const notes = `
Batasan penelitian (BAB I 1.4):

Objek: ADI SalesTrack di PT All Data International. Pengguna: Admin, tim Sales, dan Manager Sales.
Data: data simulasi (dummy) yang merepresentasikan data historis penjualan dan sales opportunity 2020–2025, karena data asli perusahaan bersifat rahasia. Strukturnya mengikuti data perusahaan.
Perangkat lunak: aplikasi web, PHP/Laravel di backend, JavaScript di frontend, MySQL.
Metode: Monte Carlo pada variabel pendapatan/nilai transaksi, status, progres, dan probabilitas. Evaluasi dengan Black Box Testing dan MAPE.
Tidak dicakup: load testing, skalabilitas, uji keamanan menyeluruh, dan faktor eksternal seperti ekonomi atau kebijakan principal. Hasil hanya berlaku untuk data dan parameter pengujian ini.
`
</script>

<script setup lang="ts">
import { Ban, Building2, Code2, Database, Sigma } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import { brandIcons, type BrandKey } from '../brandIcons'

const software: { t: string; d: string; icons: BrandKey[] }[] = [
  { t: 'Backend', d: 'PHP · Laravel (REST API)', icons: ['php', 'laravel'] },
  { t: 'Frontend', d: 'JavaScript · Vue 3 SPA', icons: ['javascript', 'vue'] },
  { t: 'Basis data', d: 'MySQL', icons: ['mysql'] },
  { t: 'Modul', d: 'Data penjualan, opportunity, dashboard & laporan, prediksi pendapatan', icons: [] },
]

const tabs = [
  { key: 'objek', label: 'Objek & Pengguna', icon: Building2 },
  { key: 'data', label: 'Data', icon: Database },
  { key: 'software', label: 'Perangkat Lunak', icon: Code2 },
  { key: 'metode', label: 'Metode & Evaluasi', icon: Sigma },
  { key: 'tidak', label: 'Tidak Dicakup', icon: Ban },
]
</script>

<template>
  <SlideFrame kicker="Pendahuluan · 1.4" title="Batasan Penelitian">
    <SlideTabs :tabs="tabs" class="h-full">
      <template #objek>
        <div class="grid gap-5 md:grid-cols-2">
          <div class="rv rounded-2xl bg-white p-6 ring-1 ring-slate-200">
            <Building2 class="h-8 w-8 text-primary-600" />
            <p class="mt-3 text-lg font-bold text-slate-900">PT All Data International</p>
            <p class="mt-1 text-slate-500">Objek: sistem manajemen penjualan berbasis web <b>ADI SalesTrack</b>.</p>
          </div>
          <div class="rv rounded-2xl bg-white p-6 ring-1 ring-slate-200" style="--d: 2">
            <p class="text-sm font-bold uppercase tracking-wider text-primary-600">Sales</p>
            <p class="mt-2 text-slate-600">Mencatat & memperbarui aktivitas serta opportunity penjualan.</p>
          </div>
          <div class="rv rounded-2xl bg-white p-6 ring-1 ring-slate-200" style="--d: 3">
            <p class="text-sm font-bold uppercase tracking-wider text-primary-600">Manager Sales</p>
            <p class="mt-2 text-slate-600">Memvalidasi transaksi, menetapkan target, menjalankan prediksi, dan mempublikasikan hasilnya.</p>
          </div>
          <div class="rv rounded-2xl bg-white p-6 ring-1 ring-slate-200" style="--d: 4">
            <p class="text-sm font-bold uppercase tracking-wider text-primary-600">Admin</p>
            <p class="mt-2 text-slate-600">Mengelola pengguna, master data, impor data historis, dan konfigurasi sistem.</p>
          </div>
        </div>
      </template>
      <template #data>
        <div class="grid gap-5 md:grid-cols-[1fr_1.2fr]">
          <div class="rv-zoom flex flex-col items-center justify-center rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800 p-8 text-center text-white">
            <p class="text-sm uppercase tracking-[0.25em] text-primary-200">Periode data</p>
            <p class="mt-2 text-[3.2rem] font-extrabold leading-none">2020–2025</p>
            <p class="mt-3 text-primary-100">Data simulasi (dummy) berstruktur data perusahaan</p>
          </div>
          <div class="space-y-3">
            <p class="rv text-[1.05rem] text-slate-700" style="--d: 1">Data asli perusahaan bersifat rahasia, sehingga digunakan data dummy (simulasi) yang mengikuti karakteristik data penjualan perusahaan:</p>
            <div class="rv flex flex-wrap gap-2" style="--d: 2">
              <span v-for="t in ['Aktivitas penjualan', 'Status opportunity', 'Tahapan / progres', 'Persentase keberhasilan', 'Nilai estimasi transaksi']" :key="t" class="rounded-full bg-white px-3 py-1.5 text-sm font-medium text-slate-700 ring-1 ring-slate-200">{{ t }}</span>
            </div>
            <p class="rv text-[0.95rem] text-slate-500" style="--d: 3">Data historis membentuk distribusi probabilitas Monte Carlo; data opportunity mendukung estimasi dari pipeline yang berjalan.</p>
          </div>
        </div>
      </template>
      <template #software>
        <div class="grid gap-4 md:grid-cols-4">
          <div v-for="(s, i) in software" :key="s.t" class="rv flex flex-col rounded-2xl bg-white p-5 ring-1 ring-slate-200" :style="{ '--d': i }">
            <div class="flex items-center gap-2">
              <template v-if="s.icons.length">
                <span
                  v-for="k in s.icons"
                  :key="k"
                  class="flex h-11 w-11 items-center justify-center rounded-xl"
                  :style="{ background: `${brandIcons[k].hex}1a` }"
                  :title="brandIcons[k].title"
                >
                  <svg viewBox="0 0 24 24" class="h-6 w-6" :fill="brandIcons[k].hex" role="img" :aria-label="brandIcons[k].title"><path :d="brandIcons[k].path" /></svg>
                </span>
              </template>
              <img v-else src="/favicon.svg" alt="ADI SalesTrack" class="h-11 w-11 rounded-xl" />
            </div>
            <p class="mt-4 text-sm font-bold uppercase tracking-wider text-primary-600">{{ s.t }}</p>
            <p class="mt-1.5 text-[1.05rem] text-slate-700">{{ s.d }}</p>
          </div>
        </div>
      </template>
      <template #metode>
        <div class="grid gap-5 md:grid-cols-2">
          <div class="rv rounded-2xl bg-white p-6 ring-1 ring-slate-200">
            <p class="text-lg font-bold text-slate-900">Algoritma Monte Carlo</p>
            <p class="mt-2 text-slate-600">Dibatasi pada variabel yang ada di model: nilai pendapatan / estimasi transaksi, status, progres, dan parameter probabilitas dari data penelitian.</p>
          </div>
          <div class="rv rounded-2xl bg-white p-6 ring-1 ring-slate-200" style="--d: 2">
            <p class="text-lg font-bold text-slate-900">Evaluasi</p>
            <p class="mt-2 text-slate-600">Black Box Testing untuk fungsi sistem dan MAPE untuk kesalahan prediksi terhadap realisasi pendapatan.</p>
          </div>
        </div>
      </template>
      <template #tidak>
        <div class="grid gap-4 md:grid-cols-3">
          <div v-for="(s, i) in [
            'Pengujian beban (load testing) & skalabilitas',
            'Pengujian keamanan secara menyeluruh',
            'Faktor eksternal: ekonomi, kebijakan principal, persaingan pasar',
          ]" :key="s" class="rv flex items-start gap-3 rounded-2xl bg-white p-5 ring-1 ring-slate-200" :style="{ '--d': i }">
            <Ban class="h-6 w-6 shrink-0 text-red-500" />
            <p class="text-[1.05rem] text-slate-700">{{ s }}</p>
          </div>
          <p class="rv md:col-span-3 rounded-2xl bg-amber-50 px-5 py-3 text-[0.95rem] text-amber-800 ring-1 ring-amber-200" style="--d: 4">
            Hasil prediksi berlaku pada data, parameter, dan kondisi pengujian penelitian ini; tidak langsung menjamin pendapatan aktual.
          </p>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
