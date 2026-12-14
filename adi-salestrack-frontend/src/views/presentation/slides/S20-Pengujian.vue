<script lang="ts">
export const title = 'Pengujian Sistem'
export const notes = `
Untuk RM-02, sistem diuji dengan Black Box Testing (Tabel 4.12). Ada 12 skenario yang mencakup autentikasi dan hak akses, master data, snapshot harga, opportunity, aktivitas, transaksi, simulasi Monte Carlo, skenario what-if, rekomendasi, dan dashboard. Seluruh 12 skenario berstatus valid.

Contoh: login dengan kredensial valid menerbitkan token Sanctum dan membuka dashboard sesuai role; akses menu pengguna oleh role Sales ditolak; simulasi 10.000 iterasi berjalan asinkron lewat job queue dan menampilkan P10/P50/P90; dashboard menampilkan 69 bulan data dengan total Rp 52,974 miliar.

Selain itu, perhitungan algoritma diverifikasi lewat backtest (slide sebelumnya) dan kode backend juga diuji dengan pengujian otomatis PHPUnit.
`
</script>

<script setup lang="ts">
import { CheckCircle2 } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'

// Ringkasan Tabel 4.12 (Black Box Testing).
const cases = [
  { m: 'Autentikasi & RBAC', s: 'Login dengan email & kata sandi valid' },
  { m: 'Autentikasi & RBAC', s: 'Role Sales membuka /users → ditolak' },
  { m: 'Master Data Katalog', s: 'Tambah produk + spesifikasi + price list' },
  { m: 'Snapshot Pricing', s: 'Ubah harga, penawaran lama tetap' },
  { m: 'Opportunity Pipeline', s: 'Opportunity multi-item, total otomatis' },
  { m: 'Opportunity Tracking', s: 'Ubah stage, riwayat tercatat' },
  { m: 'Sales Activities', s: 'Catat meeting klien pada opportunity' },
  { m: 'Sales Transaction', s: 'Deal WON → transaksi PAID' },
  { m: 'Simulasi Monte Carlo', s: '10.000 iterasi via job queue' },
  { m: 'Skenario What-If', s: 'Win rate +10% dibanding baseline' },
  { m: 'Rekomendasi Preskriptif', s: '6 rekomendasi (4 HIGH, 2 MEDIUM)' },
  { m: 'Dashboard & Analitik', s: '69 bulan data, total Rp 52,974 M' },
]
</script>

<template>
  <SlideFrame kicker="Hasil · RM-02" title="Pengujian Fungsional (Black Box Testing)">
    <div class="grid h-full gap-5 md:grid-cols-[1fr_2.4fr]">
      <div class="rv-zoom flex flex-col items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 to-emerald-700 p-6 text-center text-white shadow-xl shadow-emerald-700/25" style="--d: 1">
        <svg viewBox="0 0 120 120" class="h-[9rem] w-[9rem]" aria-hidden="true">
          <circle cx="60" cy="60" r="50" fill="none" stroke="rgb(255 255 255 / 0.2)" stroke-width="10" />
          <circle cx="60" cy="60" r="50" fill="none" stroke="white" stroke-width="10" stroke-linecap="round" transform="rotate(-90 60 60)" class="draw" style="--len: 315; --d: 3" />
          <text x="60" y="58" text-anchor="middle" fill="white" font-size="26" font-weight="800">12/12</text>
          <text x="60" y="78" text-anchor="middle" fill="white" font-size="11" opacity="0.85">skenario</text>
        </svg>
        <p class="mt-3 text-2xl font-extrabold">100% Valid</p>
        <p class="mt-1 text-sm text-emerald-50">Semua fungsi berjalan sesuai kebutuhan dan skenario uji</p>
      </div>
      <div class="grid content-start gap-2 sm:grid-cols-2">
        <div
          v-for="(c, i) in cases"
          :key="i"
          class="rv flex items-center gap-3 rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200"
          :style="{ '--d': i * 0.45 + 2 }"
        >
          <span class="font-mono text-xs font-bold text-slate-400">{{ String(i + 1).padStart(2, '0') }}</span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-[0.9rem] font-semibold text-slate-900">{{ c.m }}</p>
            <p class="truncate text-[0.78rem] text-slate-500">{{ c.s }}</p>
          </div>
          <CheckCircle2 class="pop h-5 w-5 shrink-0 text-emerald-500" :style="{ animationDelay: `${i * 0.08 + 1}s` }" />
        </div>
      </div>
    </div>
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
</style>
