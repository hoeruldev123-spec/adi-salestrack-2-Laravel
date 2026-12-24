<script lang="ts">
export const title = 'Pengujian Sistem'
export const notes = `
(Tab Black Box) Untuk RM-02, fungsi sistem diuji dengan Black Box Testing (Tabel 4.28). Ada 21 skenario: 12 skenario fungsi utama dan 9 skenario fitur hasil revisi hak akses, yaitu penguncian dan validasi transaksi, target penjualan, impor data, publikasi prediksi, laporan, riwayat aktivitas, serta konfigurasi sistem. Seluruh 21 skenario berstatus valid. Kode backend juga diuji otomatis dengan PHPUnit.

(Tab UAT) Penerimaan pengguna diuji dengan UAT kepada 6 responden di PT All Data International: 1 Manager Sales dan 5 Sales. Kuesioner skala Likert 1–5 dengan 4 aspek. Persentase kelayakan P = skor aktual / skor maksimum × 100%, dengan kategori Tabel 4.30 (81–100% Sangat Baik). Hasil (Tabel 4.31): kesesuaian fungsional 92,0%, kemudahan penggunaan 88,5%, kejelasan informasi prediksi 87,5%, kemanfaatan keputusan 90,0%. Rata-rata 89,5%, kategori Sangat Baik.
`
</script>

<script setup lang="ts">
import { CheckCircle2, ClipboardCheck, Users } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import { uat } from '../data'

// Ringkasan Tabel 4.28 (Black Box Testing).
const cases = [
  { m: 'Autentikasi & RBAC', s: 'Login dengan email & kata sandi valid' },
  { m: 'Autentikasi & RBAC', s: 'Role Sales membuka /users → ditolak' },
  { m: 'Master Data Katalog', s: 'Tambah produk + spesifikasi + price list' },
  { m: 'Snapshot Pricing', s: 'Ubah harga, penawaran lama tetap' },
  { m: 'Opportunity Pipeline', s: 'Opportunity multi-item, total otomatis' },
  { m: 'Opportunity Tracking', s: 'Ubah stage, riwayat tercatat' },
  { m: 'Sales Activities', s: 'Catat meeting klien pada opportunity' },
  { m: 'Sales Transaction', s: 'Transaksi PAID divalidasi → deal WON' },
  { m: 'Simulasi Monte Carlo', s: '10.000 iterasi via job queue' },
  { m: 'Skenario What-If', s: 'Win rate +10% dibanding baseline' },
  { m: 'Rekomendasi Preskriptif', s: '6 rekomendasi (4 HIGH, 2 MEDIUM)' },
  { m: 'Dashboard & Analitik', s: '69 bulan data, total Rp 52,974 M' },
  { m: 'Kunci Transaksi', s: 'Ubah transaksi tervalidasi → ditolak' },
  { m: 'Validasi Transaksi', s: 'Manager menolak dengan alasan' },
  { m: 'Target Penjualan', s: 'Isi target, pencapaian terhitung' },
  { m: 'Impor Data Historis', s: 'CSV: hanya baris valid tersimpan' },
  { m: 'Publikasi Prediksi', s: 'Terbit → Sales melihat, batal → hilang' },
  { m: 'Laporan Penjualan', s: 'Sales hanya datanya sendiri' },
  { m: 'Riwayat Aktivitas', s: 'Aksi tercatat dan dapat difilter' },
  { m: 'Konfigurasi Sistem', s: 'Alamat baru tampil di kop laporan' },
  { m: 'Akses Tiga Role', s: 'URL di luar hak akses → dashboard' },
]

const tabs = [
  { key: 'blackbox', label: 'Black Box Testing', icon: ClipboardCheck },
  { key: 'uat', label: 'User Acceptance Testing', icon: Users },
]
const fmt = (v: number) => v.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
const scaleColors = ['#fecaca', '#fed7aa', '#fde68a', '#bbf7d0', '#34d399']
</script>

<template>
  <SlideFrame kicker="Hasil · RM-02" title="Pengujian Sistem">
    <SlideTabs :tabs="tabs" class="h-full">
      <template #blackbox>
        <div class="grid h-full gap-5 md:grid-cols-[1fr_3.6fr]">
          <div class="rv-zoom flex flex-col items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 to-emerald-700 p-6 text-center text-white shadow-xl shadow-emerald-700/25" style="--d: 1">
            <svg viewBox="0 0 120 120" class="h-[8rem] w-[8rem]" aria-hidden="true">
              <circle cx="60" cy="60" r="50" fill="none" stroke="rgb(255 255 255 / 0.2)" stroke-width="10" />
              <circle cx="60" cy="60" r="50" fill="none" stroke="white" stroke-width="10" stroke-linecap="round" transform="rotate(-90 60 60)" class="draw" style="--len: 315; --d: 3" />
              <text x="60" y="58" text-anchor="middle" fill="white" font-size="26" font-weight="800">21/21</text>
              <text x="60" y="78" text-anchor="middle" fill="white" font-size="11" opacity="0.85">skenario</text>
            </svg>
            <p class="mt-3 text-2xl font-extrabold">100% Valid</p>
            <p class="mt-1 text-sm text-emerald-50">Tabel 4.28 · semua fungsi berjalan sesuai skenario uji</p>
          </div>
          <div class="grid content-start gap-1.5 sm:grid-cols-3">
            <div
              v-for="(c, i) in cases"
              :key="i"
              class="rv flex items-center gap-2.5 rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200"
              :style="{ '--d': i * 0.3 + 2 }"
            >
              <span class="font-mono text-xs font-bold text-slate-400">{{ String(i + 1).padStart(2, '0') }}</span>
              <div class="min-w-0 flex-1">
                <p class="truncate text-[0.88rem] font-semibold text-slate-900">{{ c.m }}</p>
                <p class="truncate text-[0.76rem] text-slate-500">{{ c.s }}</p>
              </div>
              <CheckCircle2 class="pop h-5 w-5 shrink-0 text-emerald-500" :style="{ animationDelay: `${i * 0.08 + 1}s` }" />
            </div>
          </div>
        </div>
      </template>

      <template #uat>
        <div class="grid h-full gap-5 md:grid-cols-[1fr_2.2fr]">
          <div class="rv-zoom flex flex-col items-center justify-center rounded-3xl bg-gradient-to-br from-primary-500 to-primary-700 p-6 text-center text-white shadow-xl shadow-primary-700/25" style="--d: 1">
            <svg viewBox="0 0 120 120" class="h-[8rem] w-[8rem]" aria-hidden="true">
              <circle cx="60" cy="60" r="50" fill="none" stroke="rgb(255 255 255 / 0.2)" stroke-width="10" />
              <circle cx="60" cy="60" r="50" fill="none" stroke="white" stroke-width="10" stroke-linecap="round" transform="rotate(-90 60 60)" class="draw" :style="{ '--len': 315 * uat.average / 100, '--d': 3, strokeDasharray: `${315 * uat.average / 100} 315` }" />
              <text x="60" y="64" text-anchor="middle" fill="white" font-size="24" font-weight="800">{{ fmt(uat.average) }}%</text>
            </svg>
            <p class="mt-3 text-2xl font-extrabold">Sangat Baik</p>
            <p class="mt-1 text-sm text-primary-100">{{ uat.respondents }} responden: 1 Manager Sales + 5 Sales · Likert 1–5</p>
          </div>
          <div class="flex min-h-0 flex-col gap-3">
            <div v-for="(a, i) in uat.aspects" :key="a.name" class="rv-right rounded-xl bg-white px-4 py-2.5 ring-1 ring-slate-200" :style="{ '--d': i + 2 }">
              <div class="flex items-baseline justify-between gap-3">
                <p class="font-semibold text-slate-900">{{ a.name }} <span class="text-sm font-normal italic text-slate-400">({{ a.en }})</span></p>
                <p class="text-lg font-extrabold tabular-nums text-primary-700">{{ fmt(a.value) }}%</p>
              </div>
              <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                <div class="bar h-full rounded-full bg-primary-500" :style="{ width: `${a.value}%`, animationDelay: `${i * 0.15 + 0.6}s` }"></div>
              </div>
            </div>
            <div class="rv mt-auto rounded-xl bg-white p-3 ring-1 ring-slate-200" style="--d: 7">
              <div class="flex items-center justify-between text-xs text-slate-500">
                <span class="font-mono">{{ uat.formula }}</span>
                <span>Tabel 4.30 – 4.31</span>
              </div>
              <div class="mt-2 flex overflow-hidden rounded-lg text-center text-[0.7rem] font-semibold">
                <div v-for="(s, i) in uat.scale" :key="s.label" class="flex-1 px-1 py-1" :style="{ background: scaleColors[i] }" :class="i === 4 ? 'text-emerald-950 ring-2 ring-inset ring-emerald-700' : 'text-slate-700'">
                  {{ s.label }}<br /><span class="font-normal">{{ s.from }}–{{ s.to }}%</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>

<style scoped>
.pop {
  animation: pop 0.45s cubic-bezier(0.3, 1.6, 0.5, 1) both;
}
@keyframes pop {
  from {
    opacity: 0;
    transform: scale(0);
  }
}
.bar {
  animation: grow 0.9s cubic-bezier(0.2, 0.8, 0.2, 1) both;
  transform-origin: left;
}
@keyframes grow {
  from {
    transform: scaleX(0);
  }
}
</style>
