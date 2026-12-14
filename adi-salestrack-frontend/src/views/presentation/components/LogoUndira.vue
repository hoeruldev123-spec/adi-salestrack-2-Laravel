<script setup lang="ts">
import { ref } from 'vue'
import { logoUndira } from '../data'

/** Coba file lokal dulu (bisa dipakai offline), lalu URL kampus, lalu teks cadangan. */
const sources = [logoUndira.local, logoUndira.remote]
const idx = ref(0)
</script>

<template>
  <!-- Tinggi diatur pemanggil; lebar mengikuti rasio asli logo. -->
  <img
    v-if="idx < sources.length"
    :src="sources[idx]"
    alt="Logo Universitas Dian Nusantara"
    class="block w-auto max-w-none object-contain"
    @error="idx++"
  />
  <div v-else class="flex items-center px-2 text-left font-black leading-tight tracking-tight text-primary-700">
    UNIVERSITAS<br />DIAN NUSANTARA
  </div>
</template>
