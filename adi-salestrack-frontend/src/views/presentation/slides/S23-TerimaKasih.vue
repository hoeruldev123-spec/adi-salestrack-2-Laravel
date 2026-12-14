<script lang="ts">
export const title = 'Terima Kasih'
export const dark = true
export const notes = `
Demikian presentasi dari saya. Terima kasih atas perhatian Bapak/Ibu dewan penguji dan dosen pembimbing.

Saya persilakan apabila ada pertanyaan, kritik, maupun saran.

Wassalamu'alaikum warahmatullahi wabarakatuh.

(Tips: tekan O untuk membuka daftar slide, atau ketik nomor slide lalu Enter untuk menjawab pertanyaan dengan cepat.)
`
</script>

<script setup lang="ts">
import { Globe, MessageCircleQuestion } from 'lucide-vue-next'
import LogoUndira from '../components/LogoUndira.vue'
import { identity } from '../data'
</script>

<template>
  <div class="relative flex h-full flex-col items-center justify-center px-6 py-12 text-center">
    <div class="rv-zoom flex items-center gap-4" style="--d: 0">
      <div class="flex items-center rounded-xl bg-white px-4 py-2.5 shadow-xl">
        <LogoUndira class="h-[3.25rem] text-xs" />
      </div>
      <img src="/favicon.svg" alt="ADI SalesTrack" class="h-14 w-14 rounded-2xl ring-1 ring-white/20" />
    </div>
    <h2 class="rv mt-8 bg-gradient-to-r from-white via-primary-200 to-cyan-200 bg-clip-text text-[4.5rem] font-extrabold leading-none tracking-tight text-transparent" style="--d: 2">
      Terima Kasih
    </h2>
    <p class="rv mt-5 flex items-center gap-2 text-xl text-slate-300" style="--d: 4">
      <MessageCircleQuestion class="h-6 w-6 text-primary-300" /> Sesi tanya jawab
    </p>
    <div class="rv mt-10 text-sm text-slate-400" style="--d: 6">
      <p class="text-base font-semibold text-white">{{ identity.student }} · {{ identity.nim }}</p>
      <p class="mt-1">{{ identity.prodi }} · {{ identity.kampus }}</p>
      <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white/5 px-3 py-1 ring-1 ring-white/10"><Globe class="h-3.5 w-3.5" /> {{ identity.appUrl }}</p>
    </div>
  </div>
</template>
