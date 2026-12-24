<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { AlertTriangle, Download, FileUp, Upload, X } from 'lucide-vue-next'
import { salesImportsApi, type ImportPreview, type SalesImport } from '@/api/salesImports'
import { saveBlob } from '@/api/reports'
import { useFormat } from '@/composables/useFormat'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage } from '@/utils/form'
import BaseBadge from '@/components/common/BaseBadge.vue'

const TEMPLATE = [
  'nomor_referensi,tanggal,pelanggan,email_sales,sku_produk,jumlah,harga_satuan,status',
  'REF-001,2025-01-15,PT Contoh Pelanggan,sales@contoh.com,SKU-001,2,15000000,PAID',
  'REF-001,2025-01-15,PT Contoh Pelanggan,sales@contoh.com,SKU-002,1,5000000,PAID',
].join('\r\n')
const PREVIEW_LIMIT = 50

const ui = useUiStore()
const { formatRupiah, formatNumber, formatDate } = useFormat()

const input = ref<HTMLInputElement | null>(null)
const file = ref<File | null>(null)
const preview = ref<ImportPreview | null>(null)
const history = ref<SalesImport[]>([])
const error = ref('')
const checking = ref(false)
const importing = ref(false)

function downloadTemplate() {
  saveBlob(new Blob([TEMPLATE], { type: 'text/csv;charset=utf-8' }), 'template-impor-penjualan.csv')
}

async function selectFile(selected: File | null | undefined) {
  if (!selected) return
  reset()
  file.value = selected
  checking.value = true
  try {
    preview.value = await salesImportsApi.preview(selected)
  } catch (e) {
    error.value = getApiErrorMessage(e)
  } finally {
    checking.value = false
  }
}

function onInput(event: Event) {
  const target = event.target as HTMLInputElement
  selectFile(target.files?.[0])
  // Dikosongkan supaya file yang sama bisa dipilih lagi setelah diperbaiki.
  target.value = ''
}

function reset() {
  file.value = null
  preview.value = null
  error.value = ''
}

async function runImport() {
  if (!file.value || !preview.value) return
  const ok = await ui.askConfirmation({
    title: 'Impor Data Penjualan',
    message: `Impor ${preview.value.transaction_count} transaksi dari ${preview.value.valid_rows} baris valid? Data masuk dengan status Menunggu Validasi.`,
    confirmLabel: 'Impor',
    danger: false,
    variant: 'info',
  })
  if (!ok) return
  importing.value = true
  try {
    const res = await salesImportsApi.import(file.value)
    ui.celebrate('create', res.message)
    reset()
    loadHistory()
  } catch (e) {
    error.value = getApiErrorMessage(e)
  } finally {
    importing.value = false
  }
}

async function loadHistory() {
  history.value = await salesImportsApi.history().catch(() => [])
}

onMounted(loadHistory)
</script>

<template>
  <div class="space-y-4">
    <div class="card p-5">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Unggah File CSV</h2>
          <p class="mt-1 max-w-2xl text-sm text-slate-500">
            Pelanggan, email Sales, dan SKU produk harus sudah terdaftar. Baris dengan nomor referensi yang sama digabung menjadi satu transaksi.
          </p>
        </div>
        <button class="btn-secondary btn-sm" @click="downloadTemplate"><Download class="h-3.5 w-3.5" /> Unduh Template</button>
      </div>

      <button
        type="button"
        class="mt-4 flex w-full flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center transition-colors hover:border-primary-400 hover:bg-primary-50/40"
        :disabled="checking || importing"
        @click="input?.click()"
        @dragover.prevent
        @drop.prevent="selectFile($event.dataTransfer?.files[0])"
      >
        <Upload class="h-7 w-7 text-slate-400" />
        <span class="mt-2 text-sm font-medium text-slate-800">{{ checking ? 'Memeriksa file...' : (file?.name ?? 'Pilih atau tarik file CSV ke sini') }}</span>
        <span class="mt-1 text-xs text-slate-500">Maksimal 5 MB. Data belum disimpan sampai Anda menekan Impor.</span>
      </button>
      <input ref="input" type="file" accept=".csv,text/csv" class="hidden" @change="onInput" />

      <p v-if="error" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</p>
    </div>

    <div v-if="preview" class="card overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <div>
          <h3 class="text-sm font-semibold text-slate-900">Hasil Pemeriksaan {{ preview.file_name }}</h3>
          <p class="mt-1 text-sm text-slate-500">
            <span class="font-medium text-emerald-700">{{ formatNumber(preview.valid_rows) }} baris valid</span> ·
            <span :class="preview.invalid_rows ? 'font-medium text-red-600' : ''">{{ formatNumber(preview.invalid_rows) }} baris bermasalah</span> ·
            {{ formatNumber(preview.transaction_count) }} transaksi · {{ formatRupiah(preview.total_amount) }}
          </p>
        </div>
        <div class="flex gap-2">
          <button class="btn-secondary btn-sm" :disabled="importing" @click="reset"><X class="h-3.5 w-3.5" /> Batal</button>
          <button class="btn-primary btn-sm" :disabled="!preview.valid_rows || importing" @click="runImport">
            <FileUp class="h-3.5 w-3.5" /> {{ importing ? 'Mengimpor...' : 'Impor' }}
          </button>
        </div>
      </div>

      <div v-if="preview.errors.length" class="border-b border-amber-200 bg-amber-50 px-5 py-4">
        <p class="flex items-center gap-2 text-sm font-medium text-amber-800">
          <AlertTriangle class="h-4 w-4" /> Baris berikut tidak akan diimpor
        </p>
        <ul class="mt-2 max-h-48 space-y-1 overflow-y-auto text-xs text-amber-900">
          <li v-for="item in preview.errors" :key="item.line">
            <span class="font-medium">Baris {{ item.line }}<template v-if="item.nomor_referensi"> ({{ item.nomor_referensi }})</template>:</span>
            {{ item.messages.join('; ') }}
          </li>
        </ul>
      </div>

      <div v-if="preview.rows.length" class="overflow-x-auto">
        <table class="table-base">
          <thead>
            <tr>
              <th>Referensi</th>
              <th>Tanggal</th>
              <th>Pelanggan</th>
              <th>Sales</th>
              <th>Produk</th>
              <th class="text-right">Jumlah</th>
              <th class="text-right">Subtotal</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in preview.rows.slice(0, PREVIEW_LIMIT)" :key="row.line">
              <td class="font-medium">{{ row.nomor_referensi }}</td>
              <td class="whitespace-nowrap">{{ formatDate(row.tanggal) }}</td>
              <td>{{ row.pelanggan }}</td>
              <td>{{ row.sales }}</td>
              <td>{{ row.produk }}</td>
              <td class="text-right tabular-nums">{{ formatNumber(row.jumlah) }}</td>
              <td class="text-right tabular-nums">{{ formatRupiah(row.subtotal) }}</td>
              <td><BaseBadge :value="row.status" /></td>
            </tr>
          </tbody>
        </table>
        <p v-if="preview.rows.length > PREVIEW_LIMIT" class="px-5 py-3 text-xs text-slate-500">
          Menampilkan {{ PREVIEW_LIMIT }} dari {{ formatNumber(preview.rows.length) }} baris valid.
        </p>
      </div>
    </div>

    <div class="card overflow-hidden">
      <div class="card-header"><h3 class="text-sm font-semibold text-slate-800">Riwayat Impor</h3></div>
      <p v-if="!history.length" class="py-10 text-center text-sm text-slate-500">Belum ada riwayat impor</p>
      <div v-else class="overflow-x-auto">
        <table class="table-base">
          <thead>
            <tr>
              <th>File</th>
              <th>Diimpor oleh</th>
              <th>Waktu</th>
              <th class="text-right">Berhasil</th>
              <th class="text-right">Gagal</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in history" :key="item.id">
              <td class="font-medium">{{ item.file_name }}</td>
              <td>{{ item.user?.name ?? '-' }}</td>
              <td>{{ formatDate(item.created_at, true) }}</td>
              <td class="text-right tabular-nums">{{ formatNumber(item.success_rows) }}</td>
              <td class="text-right tabular-nums" :class="item.failed_rows ? 'text-red-600' : ''">{{ formatNumber(item.failed_rows) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
