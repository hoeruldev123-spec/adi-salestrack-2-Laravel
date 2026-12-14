<script lang="ts">
export const title = 'Cover'
export const dark = true
export const notes = `
Assalamu'alaikum warahmatullahi wabarakatuh. Selamat pagi/siang Bapak/Ibu dewan penguji dan dosen pembimbing.

Perkenalkan, saya Hoerul Umam, NIM 411222003, peminatan Software Engineering, Program Studi Teknik Informatika.

Pada kesempatan ini saya akan mempresentasikan tugas akhir saya yang berjudul "Implementasi Algoritma Monte Carlo untuk Prediksi Pendapatan Penjualan pada Sistem Berbasis Web, studi kasus PT All Data International", dengan dosen pembimbing Ibu Bias Yulisa Geni, M.Kom.
`
</script>

<script setup lang="ts">
import { GraduationCap, UserRound } from 'lucide-vue-next'
import LogoUndira from '../components/LogoUndira.vue'
import { identity } from '../data'
</script>

<template>
  <div class="relative flex h-full items-center justify-center px-6 py-12 md:px-16">
    <!-- Kurva distribusi dekoratif -->
    <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-[42%] w-full opacity-40" viewBox="0 0 1200 300" preserveAspectRatio="none" aria-hidden="true">
      <defs>
        <linearGradient id="cv-fill" x1="0" x2="0" y1="0" y2="1">
          <stop offset="0%" stop-color="#6366f1" stop-opacity="0.55" />
          <stop offset="100%" stop-color="#6366f1" stop-opacity="0" />
        </linearGradient>
      </defs>
      <path d="M0 300 C 300 300, 420 40, 600 40 S 900 300, 1200 300 Z" fill="url(#cv-fill)" class="rv-fade" style="--d: 6" />
      <path d="M0 300 C 300 300, 420 40, 600 40 S 900 300, 1200 300" fill="none" stroke="#a5b4fc" stroke-width="2" class="draw" style="--len: 1500; --d: 3" />
      <line x1="390" x2="390" y1="300" y2="150" stroke="#f59e0b" stroke-dasharray="6 6" class="rv-fade" style="--d: 10" />
      <line x1="600" x2="600" y1="300" y2="40" stroke="#ffffff" stroke-dasharray="6 6" class="rv-fade" style="--d: 11" />
      <line x1="810" x2="810" y1="300" y2="150" stroke="#10b981" stroke-dasharray="6 6" class="rv-fade" style="--d: 12" />
    </svg>

    <div class="relative z-10 w-full max-w-[64rem] text-center">
      <div class="rv-zoom mx-auto flex items-center justify-center gap-5" style="--d: 0">
        <div class="float-slow flex items-center rounded-2xl bg-white px-5 py-3 shadow-2xl shadow-primary-900/50 ring-4 ring-white/10">
          <LogoUndira class="h-[4.25rem] text-sm" />
        </div>
        <div class="h-14 w-px bg-white/15"></div>
        <img src="/favicon.svg" alt="ADI SalesTrack" class="h-[4.5rem] w-[4.5rem] rounded-2xl shadow-2xl ring-1 ring-white/20" />
      </div>

      <p class="rv mt-8 text-xs font-semibold uppercase tracking-[0.35em] text-primary-300" style="--d: 2">Sidang Tugas Akhir · TA Mandiri</p>
      <h1 class="rv mx-auto mt-4 max-w-[58rem] text-[2.35rem] font-extrabold leading-[1.15] tracking-tight text-white" style="--d: 3">
        {{ identity.title }}
      </h1>
      <p class="rv mt-3 text-xl font-medium text-primary-200" style="--d: 4">({{ identity.caseStudy }})</p>

      <div class="rv mx-auto mt-9 grid max-w-[46rem] gap-3 sm:grid-cols-2" style="--d: 6">
        <div class="flex items-center gap-3 rounded-2xl bg-white/5 px-4 py-3 text-left ring-1 ring-white/10 backdrop-blur">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-500/20 text-primary-200"><UserRound class="h-5 w-5" /></span>
          <div>
            <p class="text-[0.7rem] uppercase tracking-wider text-slate-400">Disusun oleh</p>
            <p class="font-semibold text-white">{{ identity.student }}</p>
            <p class="text-sm text-slate-300">NIM {{ identity.nim }} · {{ identity.peminatan }}</p>
          </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl bg-white/5 px-4 py-3 text-left ring-1 ring-white/10 backdrop-blur">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-500/20 text-cyan-200"><GraduationCap class="h-5 w-5" /></span>
          <div>
            <p class="text-[0.7rem] uppercase tracking-wider text-slate-400">Dosen Pembimbing</p>
            <p class="font-semibold text-white">{{ identity.pembimbing }}</p>
          </div>
        </div>
      </div>

      <p class="rv mt-8 text-sm leading-relaxed text-slate-400" style="--d: 8">
        {{ identity.prodi }} · {{ identity.fakultas }}<br />
        <span class="font-semibold text-slate-200">{{ identity.kampus }}</span> · {{ identity.kota }}, {{ identity.periode }}
      </p>
    </div>
  </div>
</template>
