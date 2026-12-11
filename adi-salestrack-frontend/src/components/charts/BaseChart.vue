<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Chart from 'chart.js/auto'
import type { ChartConfiguration } from 'chart.js'

const props = withDefaults(
  defineProps<{
    config: ChartConfiguration
    height?: number
  }>(),
  { height: 300 },
)

const canvasRef = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

function render() {
  if (!canvasRef.value) return
  chart?.destroy()
  chart = new Chart(canvasRef.value, props.config)
}

onMounted(render)
watch(
  () => props.config,
  () => render(),
  { deep: true },
)
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
  <!-- Wrapper relative + tinggi eksplisit: pola resmi Chart.js agar canvas responsif tidak meluber -->
  <div class="relative w-full min-w-0" :style="{ height: `${height}px` }">
    <canvas ref="canvasRef"></canvas>
  </div>
</template>
