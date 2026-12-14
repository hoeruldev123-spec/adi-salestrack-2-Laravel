# Presentasi Sidang — /presentasi

Halaman publik (tanpa login). Jalankan `npm run dev` lalu buka http://localhost:5173/presentasi
(`?s=5` membuka slide 5 langsung).

- Satu slide = satu file `slides/SNN-Nama.vue`. Nomor file = nomor slide yang tampil di pojok kanan bawah.
- Tiap file punya `title` dan `notes` (catatan pembicara) di blok `<script lang="ts">` paling atas.
- Angka & identitas (judul, nama, pembimbing, hasil forecast, MAPE) ada di `data.ts`.
- Tambah slide: buat file baru, mis. `S21-Lampiran.vue`. Urutan mengikuti nomor file.
- Logo kampus: taruh `public/presentasi/logo-undira.png` agar tampil offline; kalau tidak ada, dipakai URL undira.ac.id.

Kontrol: → / Spasi / PgDn maju (tab di dalam slide dilalui dulu), ← / PgUp mundur,
Shift+panah langsung pindah slide, Home/End, angka + Enter lompat, F layar penuh,
N catatan pembicara + timer (T reset), O daftar slide, ? bantuan.

Diagram UML (S13–S16) digambar ulang dari file draw.io laporan menjadi data di `diagrams/*.ts`
(dibuat dengan skrip konversi; jangan diedit manual). Tombol + / − atau Ctrl+scroll untuk zoom, drag untuk geser.
Logo teknologi di S07 ada di `brandIcons.ts` (Simple Icons, CC0).
