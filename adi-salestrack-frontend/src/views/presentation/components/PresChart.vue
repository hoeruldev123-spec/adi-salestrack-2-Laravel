<script setup lang="ts">
/**
 * Grafik Chart.js (library yang sama dengan aplikasi) dengan tinggi mengikuti wadah
 * dan ukuran huruf mengikuti skala slide.
 */
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Chart from 'chart.js/auto'
import type { ChartConfiguration } from 'chart.js'
import { usePresentation } from '../context'

const props = withDefaults(defineProps<{ config: ChartConfiguration; height?: string }>(), { height: '18rem' })

const ctx = usePresentation()
const canvasRef = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

function render() {
  if (!canvasRef.value) return
  chart?.destroy()
  const rem = ctx?.remPx.value ?? 16
  Chart.defaults.font.family = "system-ui, 'Segoe UI', Roboto, sans-serif"
  Chart.defaults.font.size = Math.max(11, Math.round(rem * 0.8))
  Chart.defaults.color = '#64748b'
  chart = new Chart(canvasRef.value, {
    ...props.config,
    options: { responsive: true, maintainAspectRatio: false, ...(props.config.options ?? {}) },
  } as ChartConfiguration)
}

onMounted(render)
watch(() => props.config, render, { deep: true })
if (ctx) watch(ctx.remPx, render)
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
  <div class="relative w-full min-w-0" :style="height === 'fill' ? undefined : { height }">
    <canvas ref="canvasRef"></canvas>
  </div>
</template>
