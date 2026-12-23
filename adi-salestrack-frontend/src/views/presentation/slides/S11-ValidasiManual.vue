<script lang="ts">
export const title = 'Validasi Perhitungan Manual'
export const notes = `
Sebelum dipakai, hasil aplikasi dibandingkan dengan perhitungan manual sebagai acuan (subbab 4.3.1, Tabel 4.18). Kasusnya prediksi 2024 dari data 2020–2023.

Dengan data, jumlah kelas, dan bilangan acak yang sama, lebar kelas, total iterasi ke-1 sampai ke-3 (tanpa tren dan dengan tren), serta parameter garis tren a dan b sama persis dengan keluaran aplikasi.

10.000 iterasi tidak praktis dihitung manual, jadi pembandingnya nilai harapan: 8.330 juta secara manual dan rata-rata 10.000 iterasi aplikasi 8.346,12 juta, selisih 0,19%. MAPE tanpa tren 21,00% dan dengan tren 18,72% juga sama.

Kesimpulannya, implementasi algoritma di aplikasi sesuai rancangan BAB III.
`
</script>

<script setup lang="ts">
import { BadgeCheck, Calculator, Monitor } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import { manualValidation } from '../data'

const same = manualValidation.filter((r) => r.note === 'Sama').length
</script>

<template>
  <SlideFrame kicker="Implementasi · Verifikasi Algoritma" title="Perhitungan Manual vs Aplikasi" subtitle="Kasus prediksi 2024 dari data dummy 2020–2023 · data, kelas, dan bilangan acak yang sama (Tabel 4.18)">
    <div class="grid h-full gap-5 md:grid-cols-[2.3fr_1fr]">
      <div class="rv min-h-0 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200" style="--d: 2">
        <table class="w-full text-[0.82rem] tabular-nums">
          <thead class="bg-slate-50 text-left text-[0.68rem] font-semibold uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-4 py-2">Komponen</th>
              <th class="px-3 py-2 text-right"><span class="inline-flex items-center gap-1"><Calculator class="h-3.5 w-3.5" /> Manual</span></th>
              <th class="px-3 py-2 text-right"><span class="inline-flex items-center gap-1"><Monitor class="h-3.5 w-3.5" /> Aplikasi</span></th>
              <th class="px-4 py-2 text-right">Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(r, i) in manualValidation" :key="r.k" class="rv border-t border-slate-100" :style="{ '--d': i * 0.35 + 3 }">
              <td class="px-4 py-[0.32rem] text-slate-700">{{ r.k }}</td>
              <td class="px-3 py-[0.32rem] text-right font-medium text-slate-900">{{ r.manual }}</td>
              <td class="px-3 py-[0.32rem] text-right font-medium text-primary-700">{{ r.app }}</td>
              <td class="px-4 py-[0.32rem] text-right">
                <span class="rounded-full px-2 py-0.5 text-[0.7rem] font-semibold" :class="r.note === 'Sama' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ r.note }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="flex flex-col gap-4">
        <div class="rv-zoom flex flex-col items-center rounded-3xl bg-gradient-to-br from-emerald-500 to-emerald-700 p-6 text-center text-white shadow-xl shadow-emerald-700/25" style="--d: 4">
          <BadgeCheck class="h-12 w-12" />
          <p class="mt-2 text-[2.4rem] font-extrabold leading-none tabular-nums">{{ same }}/{{ manualValidation.length }}</p>
          <p class="mt-1 text-sm text-emerald-50">komponen identik</p>
        </div>
        <div class="rv-right rounded-2xl bg-white p-4 ring-1 ring-slate-200" style="--d: 6">
          <p class="text-sm font-semibold text-slate-900">Nilai harapan vs 10.000 iterasi</p>
          <p class="mt-1 text-[0.9rem] text-slate-600">E = Σ p × nilai tengah × 12 = <b>8.330,00</b> juta; rata-rata aplikasi <b>8.346,12</b> juta.</p>
          <p class="mt-1 text-sm font-semibold text-amber-700">Selisih 0,19%</p>
        </div>
        <p class="rv mt-auto text-sm leading-relaxed text-slate-500" style="--d: 8">Implementasi algoritma Monte Carlo pada ADI SalesTrack sesuai dengan rancangan BAB III.</p>
      </div>
    </div>
  </SlideFrame>
</template>
