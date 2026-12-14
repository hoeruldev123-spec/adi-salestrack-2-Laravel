<script lang="ts">
export const title = 'Sequence Diagram'
export const notes = `
Sequence diagram menggambarkan interaksi antar objek berdasarkan urutan waktu. Objek dibagi menjadi boundary (halaman Vue), control (controller, service, dan job Laravel), dan entity (model Eloquent). Panah penuh = pesan sinkron, putus-putus = balasan, panah terbuka = asinkron. Fragmen alt, opt, dan loop untuk kondisi dan perulangan.

(Login) LoginView mengirim POST /api/v1/auth/login ke AuthController. Fragmen alt: kredensial salah/akun tidak aktif (401/403), atau valid sehingga token dibuat dengan createToken() lalu pengguna diarahkan ke dashboard.
(Opportunity) Controller melakukan otorisasi dan validasi, OpportunityService menghitung nilai dan probabilitas, membuat Opportunity, item (opt), dan OpportunityLog, lalu membalas 201.
(Transaksi) SalesTransactionService membuat nomor transaksi, menghitung total, menyimpan transaksi dan item. Opt: opportunity menjadi WON bila transaksi PAID.
(Forecast) Controller menyimpan ForecastRun PENDING, mengirim job RunMonteCarloSimulation secara asinkron, dan langsung membalas 201. Job mengubah status PROCESSING, memanggil MonteCarloService, menyimpan ForecastResult, status COMPLETED, lalu RecommendationService. Loop: frontend melakukan polling status.
(Rekomendasi) RecommendationController memeriksa role, RecommendationService mengambil rekomendasi terurut prioritas; opt untuk detail.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import DiagramView from '../components/DiagramView.vue'
import seqLogin from '../diagrams/seqLogin'
import seqOpportunity from '../diagrams/seqOpportunity'
import seqTransaksi from '../diagrams/seqTransaksi'
import seqForecast from '../diagrams/seqForecast'
import seqRekomendasi from '../diagrams/seqRekomendasi'

const items = [
  { key: 'login', label: 'Login', d: seqLogin },
  { key: 'opportunity', label: 'Membuat Opportunity', d: seqOpportunity },
  { key: 'transaksi', label: 'Transaksi Penjualan', d: seqTransaksi },
  { key: 'forecast', label: 'Forecast Monte Carlo', d: seqForecast },
  { key: 'rekomendasi', label: 'Melihat Rekomendasi', d: seqRekomendasi },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Sequence Diagram">
    <SlideTabs :tabs="items.map((i) => ({ key: i.key, label: i.label }))" class="h-full">
      <template v-for="it in items" :key="it.key" #[it.key]>
        <div class="h-full">
          <DiagramView :diagram="it.d" fit="width" :max-scale="1.15" />
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
