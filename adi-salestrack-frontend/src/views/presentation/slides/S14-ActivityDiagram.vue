<script lang="ts">
export const title = 'Activity Diagram'
export const notes = `
Activity diagram memakai swimlane untuk memisahkan aksi aktor dan reaksi sistem. Notasinya: initial node (lingkaran hitam), action (persegi sudut membulat), decision/merge (belah ketupat) dengan guard dalam kurung siku, fork/join (batang hitam), dan activity final.

(Tab Login) Pengguna mengisi email dan password. Sistem memvalidasi kredensial dan status akun. Jika valid, sistem membuat token Sanctum dan membuka dashboard sesuai role.
(Tab Opportunity) Pengguna memilih tambah/ubah atau hapus. Data divalidasi, nilai dihitung dari item produk dan probabilitas stage, lalu disimpan bersama log dan riwayat stage.
(Tab Transaksi) Sistem membuat nomor transaksi, menghitung total, dan menyimpan. Jika status PAID dan terhubung ke opportunity, status opportunity menjadi WON.
(Tab Forecast) Tiga swimlane: Sales Manager, API, dan Queue Worker. Forecast run disimpan PENDING lalu job dikirim ke antrean. Fork membagi alur: API langsung membalas sehingga pengguna bisa memantau status, sementara worker menjalankan simulasi, menghitung statistik, menyimpan hasil, MAPE, status COMPLETED, dan rekomendasi. Jika gagal, status FAILED.
(Tab Skenario) Pengguna membuat skenario dengan penyesuaian win rate, revenue, dan jumlah opportunity, lalu sistem membandingkannya dengan baseline.
(Tab Master Data) Admin memilih jenis master data, lalu tambah/ubah (divalidasi) atau hapus (dengan konfirmasi).
(Tab Rekomendasi) Sistem menampilkan rekomendasi berdasarkan prioritas; pengguna dapat memfilter dan melihat detail serta saran tindakan.

Diagram tinggi bisa digeser dengan scroll atau drag, dan diperbesar dengan tombol + / −.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import DiagramView from '../components/DiagramView.vue'
import actLogin from '../diagrams/actLogin'
import actOpportunity from '../diagrams/actOpportunity'
import actTransaksi from '../diagrams/actTransaksi'
import actForecast from '../diagrams/actForecast'
import actSkenario from '../diagrams/actSkenario'
import actMasterData from '../diagrams/actMasterData'
import actRekomendasi from '../diagrams/actRekomendasi'

const items = [
  { key: 'login', label: 'Login', d: actLogin },
  { key: 'opportunity', label: 'Opportunity', d: actOpportunity },
  { key: 'transaksi', label: 'Transaksi', d: actTransaksi },
  { key: 'forecast', label: 'Forecast Monte Carlo', d: actForecast },
  { key: 'skenario', label: 'Skenario', d: actSkenario },
  { key: 'master', label: 'Master Data', d: actMasterData },
  { key: 'rekomendasi', label: 'Rekomendasi', d: actRekomendasi },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Activity Diagram">
    <SlideTabs :tabs="items.map((i) => ({ key: i.key, label: i.label }))" class="h-full">
      <template v-for="it in items" :key="it.key" #[it.key]>
        <div class="h-full">
          <DiagramView :diagram="it.d" fit="width" :max-scale="1.05" />
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
