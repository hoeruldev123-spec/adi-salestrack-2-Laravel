<script lang="ts">
export const title = 'Sequence Diagram'
export const notes = `
Sequence diagram juga dibuat untuk setiap use case, jadi ada 18 diagram (Gambar 4.21 sampai 4.38). Urutan pesannya mengikuti implementasi aplikasi: aktor, halaman Vue, middleware auth:sanctum, controller, service, dan database.

(UC-01 Login & Logout) Pengguna mencentang reCAPTCHA pada VerifyView, lalu VerifyView mengirim POST /auth/captcha ke AuthController yang memverifikasi token ke Google reCAPTCHA dan mengembalikan captcha_pass. Pengguna kemudian mengisi email dan password pada LoginView yang dikirim melalui POST /auth/login. AuthController memvalidasi LoginRequest dan mencari user di database. Jika kredensial salah, sistem mengembalikan status 401; jika akun nonaktif, sistem mengembalikan status 403; jika valid, sistem menyimpan token Sanctum dan LoginView menampilkan dashboard sesuai role. Saat logout, POST /auth/logout menghapus token tersebut.
(UC-02 Kelola Pengguna) UsersView mengirim POST /users atau PUT /users/{id} dengan Bearer token. Middleware auth:sanctum memvalidasi token dan role, lalu UserController memeriksa hak akses melalui UserPolicy dan memvalidasi Store/UpdateUserRequest. Data yang tidak valid dikembalikan dengan status 422. Jika valid, UserService menyimpan data ke tabel users, dan bila akun dinonaktifkan, token akses user tersebut dihapus.
(UC-03 Kelola Master Data) Halaman Master Data mengambil daftar data melalui controller dan service terkait. Pada tambah atau ubah, controller melakukan otorisasi dan validasi FormRequest, lalu service menyimpan data. Pada hapus (hanya Admin), service memeriksa apakah data masih dipakai pada opportunity, transaksi, atau produk. Jika masih dipakai, penghapusan ditolak dengan status 422 dan pesan bahwa data masih digunakan; jika tidak, data dihapus.
(UC-04 Kelola Opportunity) OpportunityFormView mengirim POST /opportunities atau PUT /opportunities/{id}. Setelah token, role, OpportunityPolicy, dan validasi request diperiksa, OpportunityService menghitung subtotal item dengan harga dari price list, menyimpan opportunity beserta item-nya, mencatat histori tahap bila tahap berubah, serta mencatat log perubahan ke opportunity_logs.
(UC-05 Catat Aktivitas) Dari OpportunityDetailView, aktivitas dikirim melalui POST /opportunities/{id}/activities. ActivityController memeriksa ActivityPolicy dan memvalidasi request, lalu ActivityService menyimpan aktivitas ke database dan hasilnya ditampilkan pada riwayat opportunity.
(UC-06 Kelola Transaksi) TransactionFormView mengirim POST /transactions atau PUT /transactions/{id}. SalesTransactionPolicy menolak dengan status 403 bila transaksi sudah divalidasi. Jika data valid, SalesTransactionService membuat nomor transaksi, menghitung total item, dan menyimpannya dengan validation_status PENDING.
(UC-07 Dashboard & Data) DashboardView memanggil /analytics/* dan TransactionListView memanggil /transactions. Service membatasi data ke milik sendiri bila role Sales, lalu mengagregasi transaksi tervalidasi dan target untuk menghitung KPI, tren, dan realisasi terhadap target.
(UC-08 Simulasi Monte Carlo) ForecastFormView mengirim POST /forecasting/run. Setelah token dan role SALES_MANAGER diperiksa, ForecastRunController memvalidasi parameter, menyimpan forecast run berstatus PENDING, lalu mengirim job RunMonteCarloSimulation ke antrean (queue). Job mengubah status menjadi PROCESSING dan memanggil service forecast sesuai tipe: tipe Historis membentuk frekuensi, probabilitas, probabilitas kumulatif, dan interval angka acak (opsional dengan tren), sedangkan tipe Opportunity menghitung win rate per tahap dan mensimulasikan menang/kalah tiap opportunity. MonteCarloService menghitung P10, P50, P90, dan rata-rata, lalu hasil disimpan dan status menjadi COMPLETED. Selama proses berjalan, ForecastFormView memeriksa status secara berkala (polling) sebelum menampilkan hasil.
(UC-09 Rekomendasi & What-If) RecommendationsView mengambil daftar rekomendasi melalui GET /recommendations. Jika belum ada, halaman menampilkan keterangan "Belum ada rekomendasi"; jika ada, rekomendasi ditampilkan dengan prioritas HIGH/MEDIUM/LOW. Untuk What-If, aktor membuat skenario dari Detail Forecast melalui POST /forecast-runs/{id}/scenarios, lalu halaman meminta hasil dan perbandingan skenario. ScenarioForecastService menjalankan simulasi dengan parameter skenario dan mengembalikan statistik skenario dibandingkan baseline.
(UC-10 Evaluasi MAPE) ForecastEvaluationView memanggil GET /forecasting/{id}/evaluation. ForecastEvaluationService mengambil prediksi dan realisasi per bulan, lalu menghitung APE dan MAPE. Halaman juga memanggil GET /forecast-runs/{id}/backtest?method=annual untuk backtest tahunan. Jika belum ada transaksi, sistem mengembalikan status 422 dengan pesan "Belum ada transaksi untuk backtest tahunan."; jika ada, sistem menampilkan MAPE, akurasi, tabel, dan grafik prediksi dibandingkan realisasi.
(UC-11 Impor Data Historis) SalesImportView mengirim file ke POST /sales-imports/preview. SalesImportService memeriksa pelanggan, produk, Sales, dan nomor referensi, lalu mengembalikan baris valid dan bermasalah. Setelah Admin menekan Impor, POST /sales-imports menyimpan sales_imports serta transaksi berstatus PENDING.
(UC-12 Validasi Transaksi) TransactionValidationView mengambil transaksi PENDING, lalu mengirim POST /transactions/validate berisi ids, keputusan, dan alasan. Setelah Policy diperiksa, SalesTransactionService memperbarui status. Transaksi PAID yang disetujui juga mengubah opportunity menjadi WON dan mencatat opportunity_logs.
(UC-13 Kelola Target) SalesTargetView memanggil GET /sales-targets?year= untuk target dan realisasi, lalu POST atau PUT untuk menyimpan. SalesTargetRequest memvalidasi data dan SalesTargetService menyimpannya ke sales_targets.
(UC-14 Publikasi Prediksi) ForecastDetailView mengirim POST /forecasting/{id}/publish. ForecastRunService menolak dengan status 422 bila simulasi belum COMPLETED. Jika sudah, published_at dan published_by diisi. Pembatalan memakai DELETE pada endpoint yang sama.
(UC-15 Cetak Laporan) ReportView memanggil GET /reports/sales atau /reports/forecast/{id}. Data Sales dibatasi ke miliknya sendiri. Tombol Cetak membuka dialog cetak browser, sedangkan Unduh memanggil endpoint export yang hanya dapat diakses Manager Sales.
(UC-16 Monitoring Aktivitas) ActivityLogView memanggil GET /activity-logs dengan filter pengguna, modul, dan tanggal. ActivityLogService membaca user_activity_logs beserta data penggunanya, dan endpoint ini hanya dapat diakses Admin.
(UC-17 Konfigurasi Sistem) SystemSettingView mengambil GET /settings, lalu mengirim PUT /settings. SystemSettingRequest memvalidasi nilai, dan SystemSettingService menyimpan ke system_settings serta mencatat user_activity_logs.
(UC-18 Hasil Prediksi) PublishedForecastView memanggil GET /published-forecasts. ForecastResultService hanya mengembalikan run yang dipublikasikan bila role Sales. Setelah satu hasil dipilih, GET /published-forecasts/{id} mengembalikan ringkasan dan distribusinya.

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
import seqUc11 from '../diagrams/seqUc11'
import seqUc12 from '../diagrams/seqUc12'
import seqUc13 from '../diagrams/seqUc13'
import seqUc14 from '../diagrams/seqUc14'
import seqUc15 from '../diagrams/seqUc15'
import seqUc16 from '../diagrams/seqUc16'
import seqUc17 from '../diagrams/seqUc17'
import seqUc18 from '../diagrams/seqUc18'

const items = [
  { key: 'uc01', label: 'Login & Logout', fig: 'Gambar 4.21', d: seqUc01 },
  { key: 'uc02', label: 'Kelola Pengguna', fig: 'Gambar 4.22', d: seqUc02 },
  { key: 'uc03', label: 'Kelola Master Data', fig: 'Gambar 4.23', d: seqUc03 },
  { key: 'uc04', label: 'Kelola Opportunity', fig: 'Gambar 4.24', d: seqUc04 },
  { key: 'uc05', label: 'Catat Aktivitas', fig: 'Gambar 4.25', d: seqUc05 },
  { key: 'uc06', label: 'Kelola Transaksi', fig: 'Gambar 4.26', d: seqUc06 },
  { key: 'uc07', label: 'Dashboard & Data', fig: 'Gambar 4.27', d: seqUc07 },
  { key: 'uc08', label: 'Simulasi Monte Carlo', fig: 'Gambar 4.28', d: seqUc08 },
  { key: 'uc09', label: 'Rekomendasi & What-If', fig: 'Gambar 4.29', d: seqUc09 },
  { key: 'uc10', label: 'Evaluasi MAPE', fig: 'Gambar 4.30', d: seqUc10 },
  { key: 'uc11', label: 'Impor Data Historis', fig: 'Gambar 4.31', d: seqUc11 },
  { key: 'uc12', label: 'Validasi Transaksi', fig: 'Gambar 4.32', d: seqUc12 },
  { key: 'uc13', label: 'Kelola Target', fig: 'Gambar 4.33', d: seqUc13 },
  { key: 'uc14', label: 'Publikasi Prediksi', fig: 'Gambar 4.34', d: seqUc14 },
  { key: 'uc15', label: 'Cetak Laporan', fig: 'Gambar 4.35', d: seqUc15 },
  { key: 'uc16', label: 'Monitoring Aktivitas', fig: 'Gambar 4.36', d: seqUc16 },
  { key: 'uc17', label: 'Konfigurasi Sistem', fig: 'Gambar 4.37', d: seqUc17 },
  { key: 'uc18', label: 'Hasil Prediksi', fig: 'Gambar 4.38', d: seqUc18 },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Sequence Diagram" subtitle="18 diagram, satu per use case (Gambar 4.21 – 4.38) · View → middleware → controller → service → database">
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
