<script lang="ts">
export const title = 'Penelitian Terdahulu'
export const notes = `
Ada tiga penelitian terdahulu yang menjadi acuan.

Muhammad Faisal (2023) memakai Monte Carlo untuk memprediksi permintaan aksesoris mobil dari data historis penjualan.
Fikri Algifari (2021) memprediksi pendapatan penjualan handphone di Atha Cell dari data 2018–2020, dengan akurasi 97,18%, 94,62%, dan 95,76%.
Al Farisi, Karim, dan Hadi (2024) membangun aplikasi web prediksi permintaan produk dengan simulasi Monte Carlo.

Celahnya: penelitian tersebut fokus pada data permintaan atau pendapatan yang sudah terealisasi. Penerapan pada penjualan B2B yang memanfaatkan data sales opportunity (status, tahapan, probabilitas, nilai estimasi) belum menjadi fokus. Di situlah posisi penelitian ini.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'

const studies = [
  {
    who: 'Muhammad Faisal (2023)',
    topic: 'Prediksi permintaan aksesoris mobil',
    obj: 'Toko ADS Variasi & AC Mobil',
    data: 'Data historis penjualan',
  },
  {
    who: 'Fikri Algifari (2021)',
    topic: 'Pendapatan penjualan handphone',
    obj: 'Atha Cell',
    data: 'Pendapatan 2018–2020 · akurasi 94,62–97,18%',
  },
  {
    who: 'Al Farisi, Karim & Hadi (2024)',
    topic: 'Aplikasi web prediksi permintaan produk',
    obj: 'CV Green Belt',
    data: 'Riwayat penjualan',
  },
]
</script>

<template>
  <SlideFrame kicker="Pendahuluan · 1.1" title="Penelitian Terdahulu & Celah Penelitian">
    <div class="grid h-full gap-5 md:grid-cols-[1fr_1fr_1fr_1.15fr]">
      <div
        v-for="(s, i) in studies"
        :key="s.who"
        class="rv flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200"
        :style="{ '--d': i * 1.5 }"
      >
        <span class="self-start rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">[{{ i + 1 }}]</span>
        <p class="mt-3 text-lg font-bold leading-snug text-slate-900">{{ s.topic }}</p>
        <p class="mt-1 text-sm font-medium text-primary-600">{{ s.who }}</p>
        <div class="mt-auto space-y-1 pt-4 text-sm text-slate-500">
          <p><span class="font-semibold text-slate-700">Objek:</span> {{ s.obj }}</p>
          <p><span class="font-semibold text-slate-700">Data:</span> {{ s.data }}</p>
        </div>
      </div>
      <div class="rv-right relative flex flex-col justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800 p-6 text-white shadow-xl shadow-primary-700/25" style="--d: 6">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary-200">Celah & posisi penelitian</p>
        <p class="mt-3 text-xl font-bold leading-snug">Monte Carlo untuk pendapatan penjualan <span class="text-amber-300">B2B</span> berbasis data historis & <span class="text-amber-300">sales opportunity</span></p>
        <ul class="mt-4 space-y-1.5 text-[0.95rem] text-primary-100">
          <li>• Status & tahapan opportunity</li>
          <li>• Probabilitas keberhasilan</li>
          <li>• Skenario worst / most likely / best</li>
          <li>• Evaluasi terhadap realisasi (MAPE)</li>
        </ul>
      </div>
    </div>
  </SlideFrame>
</template>
