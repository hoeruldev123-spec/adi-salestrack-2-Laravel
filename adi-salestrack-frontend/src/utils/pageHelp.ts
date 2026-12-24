/**
 * Panduan singkat per halaman, tampil dari tombol "Bantuan" (ikon ?) di
 * kanan atas. Kunci = nama route.
 */
export interface PageHelp {
  summary: string
  tips: string[]
}

export const PAGE_HELP: Record<string, PageHelp> = {
  dashboard: {
    summary: 'Ringkasan kinerja penjualan: revenue, pipeline, win rate, target, prediksi, dan Top Sales.',
    tips: ['Ganti tahun di filter untuk melihat periode lain.', 'Arahkan kursor ke angka ringkas untuk melihat nilai lengkap.'],
  },
  profile: {
    summary: 'Lihat dan ubah informasi pribadi, foto profil, serta password akun Anda.',
    tips: [
      'Unggah foto dari perangkat atau pilih foto bawaan sesuai role.',
      'Role dan status akun hanya dapat diubah oleh Admin.',
      'Mengganti password akan mengeluarkan sesi di perangkat lain.',
    ],
  },
  users: {
    summary: 'Kelola akun pengguna: tambah, ubah data, dan aktif/nonaktifkan akun.',
    tips: ['Isi jenis kelamin sales agar foto profil pria/wanita tampil.', 'Pengguna yang sudah memiliki transaksi atau opportunity tidak dapat dihapus, cukup dinonaktifkan.'],
  },
  roles: { summary: 'Daftar role dan deskripsi hak aksesnya.', tips: [] },
  companies: {
    summary: 'Data perusahaan pelanggan yang dikelola Admin.',
    tips: ['Pelanggan yang sudah dipakai di opportunity atau transaksi tidak dapat dihapus.'],
  },
  principals: { summary: 'Data principal (vendor/brand) produk yang dijual.', tips: [] },
  products: { summary: 'Master produk beserta tipe, principal, dan kategorinya.', tips: [] },
  'product-categories': { summary: 'Kategori untuk mengelompokkan produk.', tips: [] },
  'product-specifications': { summary: 'Spesifikasi teknis tiap produk.', tips: [] },
  'price-lists': { summary: 'Daftar harga produk per periode berlaku.', tips: ['Tanggal mulai dan akhir saling membatasi agar periode valid.'] },
  catalog: { summary: 'Katalog produk lengkap dengan spesifikasi dan harga yang berlaku.', tips: [] },
  opportunities: {
    summary: 'Daftar peluang penjualan beserta stage, nilai, dan perkiraan closing.',
    tips: ['Gunakan filter stage/status untuk mempersempit daftar.', 'Klik ikon mata untuk melihat detail dan riwayat activity.'],
  },
  'opportunity-new': {
    summary: 'Buat opportunity baru dan tambahkan item produk.',
    tips: ['Company belum ada? Minta Admin menambahkannya di Master Data.', 'Nilai opportunity dihitung dari item produk.'],
  },
  'opportunity-detail': { summary: 'Detail opportunity, riwayat stage, dan activity sales.', tips: ['Catat setiap follow up sebagai activity.'] },
  'opportunity-edit': { summary: 'Ubah data, stage, dan item opportunity.', tips: [] },
  activities: { summary: 'Timeline seluruh activity sales (call, meeting, email, follow up).', tips: [] },
  transactions: {
    summary: 'Transaksi penjualan, status pembayaran, dan status validasinya.',
    tips: [
      'Hanya transaksi PAID yang sudah tervalidasi yang dihitung sebagai revenue.',
      'Transaksi yang ditolak dapat diperbaiki Sales lalu diperiksa ulang oleh Manager Sales.',
    ],
  },
  'transaction-new': { summary: 'Catat transaksi penjualan baru.', tips: ['Memilih opportunity akan mengisi company dan itemnya.'] },
  'transaction-edit': { summary: 'Perbaiki transaksi yang belum divalidasi.', tips: ['Setelah disimpan, transaksi kembali menunggu validasi.'] },
  'transaction-validation': {
    summary: 'Periksa transaksi yang dicatat Sales, lalu setujui atau tolak.',
    tips: ['Centang beberapa transaksi untuk memvalidasi sekaligus.', 'Penolakan wajib disertai alasan agar Sales dapat memperbaikinya.'],
  },
  'sales-targets': { summary: 'Tetapkan target tahunan tiap Sales dan pantau pencapaiannya.', tips: ['Pencapaian = realisasi dibagi target.'] },
  'sales-imports': {
    summary: 'Masukkan data penjualan historis dari file CSV.',
    tips: ['Unduh template agar nama kolom sesuai.', 'Periksa hasil pemeriksaan sebelum menekan Impor.'],
  },
  reports: { summary: 'Tampilkan dan cetak laporan.', tips: ['Pilih "Save as PDF" pada dialog cetak untuk menyimpan sebagai PDF.'] },
  'activity-logs': { summary: 'Riwayat aktivitas seluruh pengguna yang tercatat otomatis.', tips: [] },
  settings: { summary: 'Identitas perusahaan pada laporan, lama sesi login, dan batas impor.', tips: [] },
  'published-forecasts': { summary: 'Hasil prediksi pendapatan yang disetujui Manager Sales.', tips: ['P50 adalah nilai yang paling mungkin terjadi.'] },
  analytics: { summary: 'Analisis revenue per periode, principal, produk, dan sales.', tips: [] },
  forecasts: { summary: 'Daftar forecast revenue (historis, opportunity, kombinasi, skenario).', tips: [] },
  'forecast-new': {
    summary: 'Jalankan forecast baru dengan simulasi Monte Carlo.',
    tips: ['Proses berjalan di latar belakang; Anda akan diarahkan ke hasil setelah selesai.'],
  },
  'forecast-detail': { summary: 'Detail hasil forecast dan distribusi simulasi.', tips: ['Tekan Setujui & Publikasikan agar hasilnya dapat dilihat Sales.'] },
  'scenario-new': { summary: 'Buat skenario what-if dari forecast yang ada.', tips: [] },
  'forecast-evaluation': { summary: 'Evaluasi akurasi forecast dibanding data aktual (backtest).', tips: [] },
  'simulation-results': { summary: 'Hasil simulasi Monte Carlo: peluang mencapai target dan rentang revenue.', tips: [] },
  recommendations: { summary: 'Rekomendasi opportunity yang perlu diprioritaskan berdasarkan hasil forecast.', tips: [] },
}

export const SHORTCUTS: { keys: string; label: string }[] = [{ keys: 'Ctrl / ⌘ + B', label: 'Ciutkan / lebarkan sidebar' }]
