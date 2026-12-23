<script lang="ts">
export const title = 'Agenda'
export const notes = `
Presentasi ini terdiri dari lima bagian.

Pertama pendahuluan: latar belakang, penelitian terdahulu, rumusan masalah, tujuan, dan batasan.
Kedua metodologi: tahapan penelitian, cara kerja algoritma Monte Carlo, dan validasi perhitungan manual terhadap aplikasi.
Ketiga perancangan sistem: data, arsitektur, use case, activity, sequence, class diagram, dan tampilan aplikasi.
Keempat hasil: proyeksi 2027, evaluasi MAPE, Black Box Testing, dan UAT.
Terakhir kesimpulan dan saran.
`
</script>

<script setup lang="ts">
import { BookOpen, FlaskConical, Layers3, LineChart, Lightbulb } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'

const sections = [
  { icon: BookOpen, title: 'Pendahuluan', items: ['Latar belakang', 'Penelitian terdahulu', 'Rumusan masalah & tujuan', 'Batasan'], slides: 'S03–S07' },
  { icon: FlaskConical, title: 'Metodologi', items: ['Tahapan penelitian', 'Monte Carlo klasik', 'Komponen tren', 'Validasi manual vs aplikasi'], slides: 'S08–S11' },
  { icon: Layers3, title: 'Perancangan Sistem', items: ['Data penelitian', 'Arsitektur', 'Use case, activity, sequence & class diagram', 'Tampilan aplikasi'], slides: 'S12–S18' },
  { icon: LineChart, title: 'Hasil & Pengujian', items: ['Proyeksi 2027', 'Evaluasi MAPE', 'Black Box & UAT'], slides: 'S19–S21' },
  { icon: Lightbulb, title: 'Penutup', items: ['Kesimpulan', 'Saran'], slides: 'S22–S23' },
]
</script>

<template>
  <SlideFrame kicker="Agenda" title="Alur Presentasi">
    <div class="relative grid h-full content-center gap-4 md:grid-cols-5">
      <div
        v-for="(s, i) in sections"
        :key="s.title"
        class="rv relative flex flex-col items-center text-center"
        :style="{ '--d': i * 1.5 + 2 }"
      >
        <div class="relative z-10 flex h-[4.5rem] w-[4.5rem] items-center justify-center rounded-2xl bg-white text-primary-600 shadow-lg shadow-primary-600/10 ring-1 ring-slate-200 transition-transform hover:-translate-y-1">
          <component :is="s.icon" class="h-8 w-8" />
          <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-primary-600 text-xs font-bold text-white shadow">{{ i + 1 }}</span>
        </div>
        <h3 class="mt-4 text-lg font-bold text-slate-900">{{ s.title }}</h3>
        <span class="mt-1 rounded-full bg-primary-50 px-2 py-0.5 font-mono text-[0.7rem] font-semibold text-primary-700">{{ s.slides }}</span>
        <ul class="mt-3 space-y-1 text-[0.95rem] text-slate-600">
          <li v-for="it in s.items" :key="it">{{ it }}</li>
        </ul>
      </div>
    </div>
  </SlideFrame>
</template>
