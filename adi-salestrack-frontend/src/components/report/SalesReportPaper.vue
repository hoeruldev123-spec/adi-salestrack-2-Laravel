<script setup lang="ts">
import type { SalesReport } from '@/api/reports'
import { useFormat } from '@/composables/useFormat'
import ReportLetterhead from './ReportLetterhead.vue'

defineProps<{ report: SalesReport }>()
const { formatRupiah, formatNumber, formatDate } = useFormat()
</script>

<template>
  <article class="space-y-5 text-sm text-slate-800">
    <ReportLetterhead
      :company="report.company"
      title="Laporan Penjualan"
      :subtitle="`Periode ${formatDate(report.period.start_date)} s.d. ${formatDate(report.period.end_date)}`"
    />
    <dl class="grid grid-cols-3 gap-4 rounded-lg border border-slate-200 p-4">
      <div>
        <dt class="text-xs text-slate-500">Jumlah Transaksi</dt>
        <dd class="mt-0.5 font-semibold tabular-nums">{{ formatNumber(report.summary.transaction_count) }}</dd>
      </div>
      <div>
        <dt class="text-xs text-slate-500">Total Penjualan</dt>
        <dd class="mt-0.5 font-semibold tabular-nums">{{ formatRupiah(report.summary.total_revenue) }}</dd>
      </div>
      <div>
        <dt class="text-xs text-slate-500">Rata-rata per Transaksi</dt>
        <dd class="mt-0.5 font-semibold tabular-nums">{{ formatRupiah(report.summary.average) }}</dd>
      </div>
    </dl>

    <section v-if="report.by_sales.length > 1">
      <h3 class="mb-2 font-semibold">Ringkasan per Sales</h3>
      <table class="report-table">
        <thead>
          <tr>
            <th>Sales</th>
            <th class="!text-right">Transaksi</th>
            <th class="!text-right">Total</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, i) in report.by_sales" :key="i">
            <td>{{ row.name ?? '-' }}</td>
            <td class="text-right tabular-nums">{{ formatNumber(row.transaction_count) }}</td>
            <td class="text-right tabular-nums">{{ formatRupiah(row.total_revenue) }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <section>
      <h3 class="mb-2 font-semibold">Rincian Transaksi</h3>
      <table class="report-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nomor</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>Sales</th>
            <th>Produk</th>
            <th class="!text-right">Total</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, i) in report.rows" :key="row.transaction_number">
            <td>{{ i + 1 }}</td>
            <td>{{ row.transaction_number }}</td>
            <td class="whitespace-nowrap">{{ formatDate(row.transaction_date) }}</td>
            <td>{{ row.company ?? '-' }}</td>
            <td>{{ row.sales ?? '-' }}</td>
            <td>{{ row.products || '-' }}</td>
            <td class="whitespace-nowrap text-right tabular-nums">{{ formatRupiah(row.total_amount) }}</td>
          </tr>
          <tr class="font-semibold">
            <td colspan="6">Total</td>
            <td class="whitespace-nowrap text-right tabular-nums">{{ formatRupiah(report.summary.total_revenue) }}</td>
          </tr>
        </tbody>
      </table>
    </section>
    <p class="text-xs text-slate-500">Laporan memuat transaksi yang sudah dibayar dan tervalidasi.</p>
  </article>
</template>
