<script lang="ts">
export const title = 'Sequence Diagram'
export const notes = `
Sequence diagram juga dibuat untuk setiap use case, jadi ada 10 diagram (Gambar 4.13 sampai 4.22). Urutan pesannya mengikuti implementasi aplikasi: aktor, halaman Vue, middleware auth:sanctum dan cek role, controller Laravel, service, dan basis data MySQL. Fragmen alt untuk percabangan, opt untuk langkah opsional, loop untuk perulangan.

(UC-01 Login) Pengguna mencentang reCAPTCHA pada VerifyView, lalu VerifyView mengirim POST /auth/captcha ke AuthController yang memverifikasi token ke Google reCAPTCHA dan mengembalikan captcha_pass. Pengguna kemudian mengisi email dan password pada LoginView yang dikirim melalui POST /auth/login. AuthController memvalidasi LoginRequest dan mencari user di database. Jika kredensial salah, sistem mengembalikan status 401; jika akun nonaktif, sistem mengembalikan status 403; jika valid, sistem menyimpan token Sanctum dan LoginView menampilkan dashboard sesuai role.
(UC-02 Kelola Pengguna) UsersView mengirim POST /users atau PUT /users/{id} dengan Bearer token. Middleware auth:sanctum memvalidasi token dan role, lalu UserController memeriksa hak akses melalui UserPolicy (Manager Sales hanya untuk akun Sales) dan memvalidasi Store/UpdateUserRequest. Data yang tidak valid dikembalikan dengan status 422. Jika valid, UserService menyimpan data ke tabel users, dan bila akun dinonaktifkan, token akses user tersebut dihapus.
(UC-03 Kelola Master Data) Halaman Master Data mengambil daftar data melalui controller dan service terkait. Pada tambah atau ubah, controller melakukan otorisasi dan validasi FormRequest, lalu service menyimpan data. Pada hapus (hanya Admin), service memeriksa apakah data masih dipakai pada opportunity, transaksi, atau produk. Jika masih dipakai, penghapusan ditolak dengan status 422 dan pesan bahwa data masih digunakan; jika tidak, data dihapus.
(UC-04 Kelola Opportunity) OpportunityFormView mengirim POST /opportunities atau PUT /opportunities/{id}. Setelah token, role, OpportunityPolicy, dan validasi request diperiksa, OpportunityService menghitung subtotal item dengan harga dari price list, menyimpan opportunity beserta item-nya, mencatat histori tahap bila tahap berubah, serta mencatat log perubahan ke opportunity_logs.
(UC-05 Catat Aktivitas) Dari OpportunityDetailView, aktivitas dikirim melalui POST /opportunities/{id}/activities. ActivityController memeriksa ActivityPolicy dan memvalidasi request, lalu ActivityService menyimpan aktivitas ke database dan hasilnya ditampilkan pada riwayat opportunity.
(UC-06 Catat Transaksi) TransactionFormView mengirim POST /transactions. SalesTransactionController memeriksa SalesTransactionPolicy dan memvalidasi request, lalu SalesTransactionService membuat nomor transaksi, menghitung total item, dan menyimpan transaksi beserta item-nya. Jika transaksi terkait opportunity dan berstatus PAID, service mengubah status opportunity menjadi WON dan mencatat log perubahannya.
(UC-07 Dashboard & Laporan) DashboardView memanggil endpoint /analytics/dashboard, /revenue, /pipeline, dan /performance dengan parameter periode. AnalyticsController meneruskan permintaan ke AnalyticsService, yang membatasi data hanya milik sendiri bila pengguna berperan Sales, lalu mengagregasi data opportunity dan transaksi untuk menghitung KPI, tren, funnel, dan ranking. Jika data kosong, DashboardView menampilkan keterangan "Belum ada data".
(UC-08 Simulasi Monte Carlo) ForecastFormView mengirim POST /forecasting/run. Setelah token dan role ADMIN/SALES_MANAGER diperiksa, ForecastRunController memvalidasi parameter, menyimpan forecast run berstatus PENDING, lalu mengirim job RunMonteCarloSimulation ke antrean (queue). Job mengubah status menjadi PROCESSING dan memanggil service forecast sesuai tipe: tipe Historis membentuk frekuensi, probabilitas, probabilitas kumulatif, dan interval angka acak (opsional dengan tren), sedangkan tipe Opportunity menghitung win rate per tahap dan mensimulasikan menang/kalah tiap opportunity. MonteCarloService menghitung P10, P50, P90, dan rata-rata, lalu hasil disimpan dan status menjadi COMPLETED. Selama proses berjalan, ForecastFormView memeriksa status secara berkala (polling) sebelum menampilkan hasil.
(UC-09 Rekomendasi & What-If) RecommendationsView mengambil daftar rekomendasi melalui GET /recommendations. Jika belum ada, halaman menampilkan keterangan "Belum ada rekomendasi"; jika ada, rekomendasi ditampilkan dengan prioritas HIGH/MEDIUM/LOW. Untuk What-If, aktor membuat skenario dari Detail Forecast melalui POST /forecast-runs/{id}/scenarios, lalu halaman meminta hasil dan perbandingan skenario. ScenarioForecastService menjalankan simulasi dengan parameter skenario dan mengembalikan statistik skenario dibandingkan baseline.
(UC-10 Evaluasi MAPE) ForecastEvaluationView memanggil GET /forecasting/{id}/evaluation. ForecastEvaluationService mengambil prediksi dan realisasi per bulan, lalu menghitung APE dan MAPE. Halaman juga memanggil GET /forecast-runs/{id}/backtest?method=annual untuk backtest tahunan. Jika belum ada transaksi, sistem mengembalikan status 422 dengan pesan "Belum ada transaksi untuk backtest tahunan."; jika ada, sistem menampilkan MAPE, akurasi, tabel, dan grafik prediksi dibandingkan realisasi.

Daftar use case di kiri bisa dipilih langsung atau dilewati dengan panah kanan/kiri. Diagram bisa di-scroll atau di-drag, dan diperbesar dengan tombol + / −.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import DiagramView from '../components/DiagramView.vue'
import seqUc01 from '../diagrams/seqUc01'
import seqUc02 from '../diagrams/seqUc02'
import seqUc03 from '../diagrams/seqUc03'
import seqUc04 from '../diagrams/seqUc04'
import seqUc05 from '../diagrams/seqUc05'
import seqUc06 from '../diagrams/seqUc06'
import seqUc07 from '../diagrams/seqUc07'
import seqUc08 from '../diagrams/seqUc08'
import seqUc09 from '../diagrams/seqUc09'
import seqUc10 from '../diagrams/seqUc10'

const items = [
  { key: 'uc01', label: 'Login', fig: 'Gambar 4.13', d: seqUc01 },
  { key: 'uc02', label: 'Kelola Pengguna', fig: 'Gambar 4.14', d: seqUc02 },
  { key: 'uc03', label: 'Kelola Master Data', fig: 'Gambar 4.15', d: seqUc03 },
  { key: 'uc04', label: 'Kelola Opportunity', fig: 'Gambar 4.16', d: seqUc04 },
  { key: 'uc05', label: 'Catat Aktivitas', fig: 'Gambar 4.17', d: seqUc05 },
  { key: 'uc06', label: 'Catat Transaksi', fig: 'Gambar 4.18', d: seqUc06 },
  { key: 'uc07', label: 'Dashboard & Laporan', fig: 'Gambar 4.19', d: seqUc07 },
  { key: 'uc08', label: 'Simulasi Monte Carlo', fig: 'Gambar 4.20', d: seqUc08 },
  { key: 'uc09', label: 'Rekomendasi & What-If', fig: 'Gambar 4.21', d: seqUc09 },
  { key: 'uc10', label: 'Evaluasi MAPE', fig: 'Gambar 4.22', d: seqUc10 },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Sequence Diagram" subtitle="10 diagram, satu per use case (Gambar 4.13 – 4.22) · View → middleware → controller → service → database">
    <SlideTabs :tabs="items.map((i) => ({ key: i.key, label: i.label }))" vertical dense class="h-full">
      <template v-for="it in items" :key="it.key" #[it.key]>
        <div class="relative h-full">
          <span class="pointer-events-none absolute bottom-3 left-3 z-10 rounded-md bg-white/90 px-2 py-0.5 text-xs font-semibold text-slate-500 ring-1 ring-slate-200">{{ it.fig }}</span>
          <DiagramView :diagram="it.d" fit="width" :max-scale="1.1" />
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
