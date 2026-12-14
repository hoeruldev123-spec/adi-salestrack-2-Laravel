<script lang="ts">
export const title = 'Latar Belakang'
export const notes = `
(Tab 1 – Kondisi saat ini) Di PT All Data International proses penjualan B2B melalui beberapa tahap: identifikasi peluang, pendekatan klien, proposal, negosiasi, sampai closing. Pencatatan dan pengelolaan datanya masih manual memakai Microsoft Excel. Sales mengelola opportunity, manager sales memantau dan mengevaluasi potensi pendapatan.

(Tab 2 – Masalah) Dari pengamatan tahun 2025 ditemukan dua masalah: data penjualan dan opportunity belum dimanfaatkan sebagai dasar prediksi, dan estimasi pendapatan masih subjektif karena bergantung pada pengalaman masing-masing sales.

(Tab 3 – Dampak) Akibatnya hasil estimasi tidak konsisten dan belum bisa dijadikan acuan berbasis data untuk perencanaan target dan strategi penjualan.

(Tab 4 – Solusi) Karena itu saya mengusulkan ADI SalesTrack: sistem manajemen penjualan berbasis web yang terpusat, dilengkapi prediksi pendapatan dengan algoritma Monte Carlo.
`
</script>

<script setup lang="ts">
import { AlertTriangle, FileSpreadsheet, Lightbulb, Target, TrendingDown, UserRound, Users } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'

const tabs = [
  { key: 'kondisi', label: 'Kondisi Saat Ini' },
  { key: 'masalah', label: 'Masalah' },
  { key: 'dampak', label: 'Dampak' },
  { key: 'solusi', label: 'Solusi' },
]

const stages = ['Identifikasi peluang', 'Pendekatan klien', 'Proposal', 'Negosiasi', 'Closing']
</script>

<template>
  <SlideFrame kicker="Pendahuluan · 1.1" title="Latar Belakang">
    <SlideTabs :tabs="tabs" class="h-full">
      <template #kondisi>
        <div class="grid h-full gap-6 md:grid-cols-[1.25fr_1fr]">
          <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm font-semibold uppercase tracking-wider text-slate-400">Alur penjualan B2B</p>
            <div class="mt-5 space-y-2.5">
              <div
                v-for="(s, i) in stages"
                :key="s"
                class="rv-left flex items-center gap-3"
                :style="{ '--d': i + 1 }"
              >
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-bold text-white">{{ i + 1 }}</span>
                <div
                  class="flex-1 rounded-xl bg-gradient-to-r from-primary-50 to-white px-4 py-2 font-medium text-slate-700 ring-1 ring-primary-100"
                  :style="{ marginRight: `${i * 1.6}rem` }"
                >
                  {{ s }}
                </div>
              </div>
            </div>
            <p class="rv mt-5 text-[0.95rem] text-slate-500" style="--d: 7">
              Setiap opportunity punya klien, principal, nilai estimasi, status, dan progres yang berbeda.
            </p>
          </div>
          <div class="flex flex-col gap-4">
            <div class="rv-right flex-1 rounded-2xl bg-emerald-50 p-5 ring-1 ring-emerald-200" style="--d: 3">
              <FileSpreadsheet class="h-8 w-8 text-emerald-600" />
              <p class="mt-3 text-lg font-bold text-slate-900">Masih manual di MS Excel</p>
              <p class="mt-1 text-[0.95rem] text-slate-600">Input, pembaruan, dan rekap data penjualan belum terpusat.</p>
            </div>
            <div class="rv-right grid grid-cols-2 gap-4" style="--d: 5">
              <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <UserRound class="h-6 w-6 text-primary-600" />
                <p class="mt-2 font-semibold text-slate-900">Sales</p>
                <p class="text-sm text-slate-500">Mengelola & memperbarui opportunity</p>
              </div>
              <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <Users class="h-6 w-6 text-primary-600" />
                <p class="mt-2 font-semibold text-slate-900">Manager Sales</p>
                <p class="text-sm text-slate-500">Memantau & mengevaluasi potensi pendapatan</p>
              </div>
            </div>
          </div>
        </div>
      </template>

      <template #masalah>
        <div class="grid h-full gap-5 md:grid-cols-2">
          <div class="rv rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" style="--d: 0">
            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-600 ring-1 ring-red-100">MASALAH 1</span>
            <p class="mt-4 text-xl font-bold leading-snug text-slate-900">Data sales opportunity belum dimanfaatkan sebagai dasar prediksi pendapatan</p>
            <p class="mt-3 text-[0.95rem] text-slate-600">Data lebih banyak dipakai untuk pencatatan dan pemantauan, belum untuk analisis prediktif dan perencanaan pendapatan.</p>
          </div>
          <div class="rv rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" style="--d: 2">
            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-600 ring-1 ring-red-100">MASALAH 2</span>
            <p class="mt-4 text-xl font-bold leading-snug text-slate-900">Estimasi pendapatan masih subjektif</p>
            <p class="mt-3 text-[0.95rem] text-slate-600">Bergantung pada pengalaman dan penilaian masing-masing sales; probabilitas keberhasilan tiap tahap belum dipakai secara sistematis.</p>
          </div>
          <div class="rv md:col-span-2 flex items-center gap-3 rounded-2xl bg-primary-600 px-6 py-4 text-white shadow-lg shadow-primary-600/20" style="--d: 4">
            <Target class="h-7 w-7 shrink-0" />
            <p class="text-[1.05rem]"><b>Fokus TA:</b> belum tersedia sistem penjualan berbasis web yang terintegrasi dengan prediksi pendapatan menggunakan algoritma Monte Carlo.</p>
          </div>
        </div>
      </template>

      <template #dampak>
        <div class="grid h-full content-center gap-5 md:grid-cols-3">
          <div
            v-for="(d, i) in [
              { icon: TrendingDown, t: 'Estimasi tidak konsisten', s: 'Hasil perkiraan berbeda antar sales.' },
              { icon: AlertTriangle, t: 'Belum jadi acuan berbasis data', s: 'Keputusan manajemen masih mengandalkan intuisi.' },
              { icon: Target, t: 'Perencanaan target sulit', s: 'Target & strategi penjualan periode berikutnya kurang terukur.' },
            ]"
            :key="d.t"
            class="rv-zoom rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200"
            :style="{ '--d': i * 2 }"
          >
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-600"><component :is="d.icon" class="h-7 w-7" /></span>
            <p class="mt-4 text-lg font-bold text-slate-900">{{ d.t }}</p>
            <p class="mt-2 text-[0.95rem] text-slate-500">{{ d.s }}</p>
          </div>
        </div>
      </template>

      <template #solusi>
        <div class="flex h-full flex-col items-center justify-center gap-6 md:flex-row">
          <div class="rv-left rounded-2xl bg-white p-5 text-center ring-1 ring-slate-200" style="--d: 0">
            <FileSpreadsheet class="mx-auto h-10 w-10 text-emerald-600" />
            <p class="mt-2 font-semibold">Excel manual</p>
            <p class="text-sm text-slate-500">Estimasi subjektif</p>
          </div>
          <svg class="h-10 w-24 shrink-0 rotate-90 md:rotate-0" viewBox="0 0 100 40" aria-hidden="true">
            <path d="M0 20 H90" stroke="#6366f1" stroke-width="3" fill="none" class="draw" style="--len: 100; --d: 2" />
            <path d="M80 10 L95 20 L80 30" stroke="#6366f1" stroke-width="3" fill="none" class="rv-fade" style="--d: 5" />
          </svg>
          <div class="rv-zoom max-w-[34rem] rounded-3xl bg-gradient-to-br from-primary-600 to-primary-800 p-7 text-white shadow-2xl shadow-primary-700/30" style="--d: 4">
            <div class="flex items-center gap-3">
              <img src="/favicon.svg" alt="" class="h-11 w-11 rounded-xl ring-2 ring-white/30" />
              <p class="text-2xl font-bold">ADI SalesTrack</p>
            </div>
            <ul class="mt-4 space-y-2 text-[1.02rem] text-primary-50">
              <li class="flex gap-2"><Lightbulb class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />Data penjualan & opportunity terpusat berbasis web</li>
              <li class="flex gap-2"><Lightbulb class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />Prediksi pendapatan dengan algoritma Monte Carlo</li>
              <li class="flex gap-2"><Lightbulb class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />Skenario worst case, most likely, best case</li>
              <li class="flex gap-2"><Lightbulb class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />Akurasi diukur dengan MAPE</li>
            </ul>
          </div>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
