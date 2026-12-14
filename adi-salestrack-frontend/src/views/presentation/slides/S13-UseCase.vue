<script lang="ts">
export const title = 'Use Case Diagram'
export const notes = `
Use case diagram ADI SalesTrack memiliki 17 use case dan empat aktor yang saling mewarisi (generalisasi).

Pengguna adalah aktor umum: login, logout, mengelola profil, melihat dashboard, katalog produk, serta analytics dan laporan.
Sales mewarisi Pengguna, ditambah mengelola opportunity (diperluas dengan «extend» mengelola aktivitas sales) dan mencatat transaksi penjualan.
Sales Manager mewarisi Sales, ditambah menjalankan forecast Monte Carlo (yang meng-«include» membangkitkan rekomendasi), melihat hasil forecast (diperluas skenario dan evaluasi forecast), serta melihat rekomendasi.
Admin mewarisi Sales Manager, ditambah mengelola pengguna dan master data.

Diagram bisa diperbesar dengan tombol + / − di pojok kanan bawah atau tombol keyboard + dan −.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import DiagramView from '../components/DiagramView.vue'
import useCase from '../diagrams/useCase'
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Use Case Diagram" subtitle="17 use case · aktor Pengguna, Sales, Sales Manager, Admin (generalisasi)">
    <div class="rv-zoom h-full" style="--d: 2">
      <DiagramView :diagram="useCase" fit="contain" edges-below />
    </div>
  </SlideFrame>
</template>
