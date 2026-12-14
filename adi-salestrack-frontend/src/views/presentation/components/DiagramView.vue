<script setup lang="ts">
/**
 * Menggambar ulang diagram UML draw.io (laporan) sebagai SVG.
 * Bisa di-zoom (tombol / Ctrl+scroll / tombol + dan -) dan digeser (scroll / drag).
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Maximize2, Minus, Plus } from 'lucide-vue-next'
import type { Diagram, DiagramEdge, DiagramNode } from '../diagrams/types'

const props = withDefaults(
  defineProps<{
    diagram: Diagram
    /** contain = seluruh diagram terlihat; width = selebar wadah (scroll vertikal) */
    fit?: 'contain' | 'width'
    /** batas skala awal agar diagram kecil tidak terlalu besar */
    maxScale?: number
    /** gambar garis di bawah bentuk (use case: garis tidak menimpa elips) */
    edgesBelow?: boolean
  }>(),
  { fit: 'contain', maxScale: 1.6, edgesBelow: false },
)

const C = {
  stroke: '#334155',
  text: '#0f172a',
  accent: '#4f46e5',
  soft: '#eef2ff',
  fill: '#ffffff',
}

const wrap = ref<HTMLDivElement | null>(null)
const baseScale = ref(1)
const zoom = ref(1)
const scale = computed(() => baseScale.value * zoom.value)
const vb = computed(() => props.diagram.vb as [number, number, number, number])
const width = computed(() => vb.value[2] * scale.value)
const height = computed(() => vb.value[3] * scale.value)

function computeFit() {
  const el = wrap.value
  if (!el) return
  const cw = el.clientWidth - 8
  const ch = el.clientHeight - 8
  const sx = cw / vb.value[2]
  const sy = ch / vb.value[3]
  baseScale.value = Math.min(props.maxScale, props.fit === 'width' ? sx : Math.min(sx, sy))
}

function setZoom(z: number, anchor?: { x: number; y: number }) {
  const el = wrap.value
  const old = zoom.value
  const next = Math.max(0.5, Math.min(4, z))
  if (!el || next === old) return
  const ax = anchor?.x ?? el.clientWidth / 2
  const ay = anchor?.y ?? el.clientHeight / 2
  const cx = (el.scrollLeft + ax) / old
  const cy = (el.scrollTop + ay) / old
  zoom.value = next
  nextTick(() => {
    el.scrollLeft = cx * next - ax
    el.scrollTop = cy * next - ay
  })
}

function resetZoom() {
  zoom.value = 1
  nextTick(() => wrap.value?.scrollTo({ left: 0, top: 0 }))
}

function onWheel(e: WheelEvent) {
  if (!(e.ctrlKey || e.metaKey)) return
  e.preventDefault()
  const rect = wrap.value!.getBoundingClientRect()
  setZoom(zoom.value * (e.deltaY < 0 ? 1.15 : 1 / 1.15), { x: e.clientX - rect.left, y: e.clientY - rect.top })
}

// Geser dengan drag
let drag: { x: number; y: number; sl: number; st: number } | null = null
function onDown(e: PointerEvent) {
  if (e.button !== 0 || !wrap.value) return
  drag = { x: e.clientX, y: e.clientY, sl: wrap.value.scrollLeft, st: wrap.value.scrollTop }
  wrap.value.setPointerCapture(e.pointerId)
}
function onMove(e: PointerEvent) {
  if (!drag || !wrap.value) return
  wrap.value.scrollLeft = drag.sl - (e.clientX - drag.x)
  wrap.value.scrollTop = drag.st - (e.clientY - drag.y)
}
function onUp() {
  drag = null
}

function onKey(e: KeyboardEvent) {
  if (e.metaKey || e.ctrlKey || e.altKey) return
  if (e.key === '+' || e.key === '=') setZoom(zoom.value * 1.25)
  else if (e.key === '-' || e.key === '_') setZoom(zoom.value / 1.25)
}

let ro: ResizeObserver | null = null
onMounted(() => {
  computeFit()
  ro = new ResizeObserver(computeFit)
  if (wrap.value) ro.observe(wrap.value)
  window.addEventListener('keydown', onKey)
})
onBeforeUnmount(() => {
  ro?.disconnect()
  window.removeEventListener('keydown', onKey)
})
watch(
  () => props.diagram,
  () => {
    zoom.value = 1
    nextTick(computeFit)
  },
)

// ---------- Geometri ----------
const order = computed(() => {
  const sorted = [...props.diagram.nodes].sort((a, b) => a.y - b.y || a.x - b.x)
  const map = new Map<string, number>()
  sorted.forEach((n, i) => map.set(n.id, i))
  return map
})
const delay = (n: DiagramNode) => `${Math.min(1.2, (order.value.get(n.id) ?? 0) * 0.025)}s`

function path(e: DiagramEdge) {
  return e.pts.map((p, i) => `${i ? 'L' : 'M'}${p[0]},${p[1]}`).join(' ')
}

function arrowHead(tip: number[], from: number[], kind: string, filled: boolean) {
  const dx = tip[0]! - from[0]!
  const dy = tip[1]! - from[1]!
  const len = Math.hypot(dx, dy) || 1
  const ux = dx / len
  const uy = dy / len
  const px = -uy
  const py = ux
  const [tx, ty] = tip as [number, number]
  if (kind === 'open') {
    const l = 11
    const w = 5.5
    return { d: `M${tx - ux * l + px * w},${ty - uy * l + py * w} L${tx},${ty} L${tx - ux * l - px * w},${ty - uy * l - py * w}`, fill: 'none' }
  }
  if (kind.startsWith('diamond')) {
    const l = 18
    const w = kind === 'diamondThin' ? 5 : 8
    const mx = tx - ux * (l / 2)
    const my = ty - uy * (l / 2)
    return {
      d: `M${tx},${ty} L${mx + px * w},${my + py * w} L${tx - ux * l},${ty - uy * l} L${mx - px * w},${my - py * w} Z`,
      fill: filled ? C.stroke : C.fill,
    }
  }
  const l = kind === 'block' && !filled ? 16 : 10
  const w = kind === 'block' && !filled ? 8 : 5
  return {
    d: `M${tx},${ty} L${tx - ux * l + px * w},${ty - uy * l + py * w} L${tx - ux * l - px * w},${ty - uy * l - py * w} Z`,
    fill: filled ? C.stroke : C.fill,
  }
}

function heads(e: DiagramEdge) {
  const out: { d: string; fill: string }[] = []
  const n = e.pts.length
  if (e.ea) out.push(arrowHead(e.pts[n - 1]!, e.pts[n - 2]!, e.ea, e.ef !== 0))
  if (e.sa) out.push(arrowHead(e.pts[0]!, e.pts[1]!, e.sa, e.sf !== 0))
  return out
}

function labelAnchor(a?: string) {
  return a === 'left' ? 'start' : a === 'right' ? 'end' : 'middle'
}
function labelDy(va?: string) {
  return va === 'bottom' ? -4 : va === 'top' ? 4 : 0
}
function labelBaseline(va?: string) {
  return va === 'bottom' ? 'auto' : va === 'top' ? 'hanging' : 'central'
}

function boxStyle(n: DiagramNode, padTop = 0) {
  return {
    width: '100%',
    height: '100%',
    display: 'flex',
    flexDirection: 'column' as const,
    justifyContent: n.va === 'top' ? 'flex-start' : n.va === 'bottom' ? 'flex-end' : 'center',
    alignItems: n.al === 'left' ? 'flex-start' : n.al === 'right' ? 'flex-end' : 'center',
    textAlign: (n.al ?? 'center') as 'left' | 'right' | 'center',
    fontSize: `${n.fs ?? 12}px`,
    fontWeight: n.b ? 700 : 400,
    lineHeight: 1.25,
    whiteSpace: 'pre-wrap' as const,
    padding: `${2 + padTop}px ${4 + (n.sl ?? 0)}px 2px`,
    color: C.text,
    boxSizing: 'border-box' as const,
    overflow: 'hidden',
    fontFamily: "system-ui, 'Segoe UI', Roboto, Helvetica, sans-serif",
  }
}

function actorPath(x: number, y: number, w: number, h: number) {
  const cx = x + w / 2
  const r = Math.min(w, h) / 4
  const neck = y + r * 2
  const hip = y + h * 0.62
  return {
    head: { cx, cy: y + r, r },
    d: `M${cx},${neck} L${cx},${hip} M${x},${y + h * 0.36} L${x + w},${y + h * 0.36} M${cx},${hip} L${x},${y + h} M${cx},${hip} L${x + w},${y + h}`,
  }
}
</script>

<template>
  <div class="relative h-full w-full overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
    <div
      ref="wrap"
      class="dg-wrap h-full w-full cursor-grab overflow-auto active:cursor-grabbing"
      @wheel="onWheel"
      @pointerdown="onDown"
      @pointermove="onMove"
      @pointerup="onUp"
      @pointercancel="onUp"
    >
      <svg
        :key="diagram.title"
        :width="width"
        :height="height"
        :viewBox="vb.join(' ')"
        class="mx-auto block select-none"
        :style="{ minWidth: `${width}px` }"
        role="img"
        :aria-label="diagram.title"
      >
        <!-- Garis -->
        <g v-for="(e, i) in edgesBelow ? diagram.edges : []" :key="e.id" class="dg-edge" :style="{ animationDelay: `${0.3 + Math.min(1.4, i * 0.04)}s` }">
          <path :d="path(e)" fill="none" :stroke="C.stroke" stroke-width="1.3" :stroke-dasharray="e.d ? '7 5' : undefined" stroke-linejoin="round" />
          <path v-for="(h, hi) in heads(e)" :key="hi" :d="h.d" :fill="h.fill" :stroke="C.stroke" stroke-width="1.3" stroke-linejoin="round" />
          <text
            v-for="(l, li) in e.l ?? []"
            :key="`l${li}`"
            :x="l.x + (l.align === 'left' ? 3 : l.align === 'right' ? -3 : 0)"
            :y="l.y + labelDy(l.va)"
            :text-anchor="labelAnchor(l.align)"
            :dominant-baseline="labelBaseline(l.va)"
            :font-size="l.fs ?? 11"
            :fill="C.text"
            class="dg-halo"
          >
            {{ l.t }}
          </text>
        </g>
        <!-- Bentuk -->
        <g v-for="n in diagram.nodes" :key="n.id" class="dg-node" :style="{ animationDelay: delay(n) }">
          <template v-if="n.k === 'lane'">
            <rect :x="n.x" :y="n.y" :width="n.w" :height="n.h" :fill="C.fill" :stroke="C.stroke" stroke-width="1.2" />
            <rect :x="n.x" :y="n.y" :width="n.w" :height="n.hs" :fill="C.soft" :stroke="C.stroke" stroke-width="1.2" />
            <foreignObject :x="n.x" :y="n.y" :width="n.w" :height="n.hs">
              <div :style="{ ...boxStyle({ ...n, va: undefined, al: undefined }), fontWeight: 700 }">{{ n.t }}</div>
            </foreignObject>
          </template>
          <template v-else-if="n.k === 'rect'">
            <rect
              :x="n.x"
              :y="n.y"
              :width="n.w"
              :height="n.h"
              :rx="n.r ? Math.min(n.w, n.h) * 0.3 : 0"
              :fill="n.nf ? 'none' : C.fill"
              :stroke="n.r ? C.accent : C.stroke"
              :stroke-width="n.r ? 1.5 : 1.2"
              :stroke-dasharray="n.d ? '6 4' : undefined"
            />
            <foreignObject v-if="n.t" :x="n.x" :y="n.y" :width="n.w" :height="n.h">
              <div :style="boxStyle(n, n.va === 'top' ? 4 : 0)">{{ n.t }}</div>
            </foreignObject>
          </template>
          <template v-else-if="n.k === 'ellipse'">
            <ellipse :cx="n.x + n.w / 2" :cy="n.y + n.h / 2" :rx="n.w / 2" :ry="n.h / 2" :fill="C.soft" :stroke="C.accent" stroke-width="1.5" />
            <foreignObject :x="n.x + 10" :y="n.y" :width="n.w - 20" :height="n.h">
              <div :style="boxStyle(n)">{{ n.t }}</div>
            </foreignObject>
          </template>
          <template v-else-if="n.k === 'rhombus'">
            <polygon
              :points="`${n.x + n.w / 2},${n.y} ${n.x + n.w},${n.y + n.h / 2} ${n.x + n.w / 2},${n.y + n.h} ${n.x},${n.y + n.h / 2}`"
              :fill="C.fill"
              :stroke="C.stroke"
              stroke-width="1.3"
            />
            <text
              v-if="n.t && n.lp === 'left'"
              :x="n.x - 5"
              :y="n.y + n.h / 2"
              text-anchor="end"
              dominant-baseline="central"
              :font-size="n.fs ?? 12"
              :fill="C.text"
            >
              {{ n.t }}
            </text>
          </template>
          <template v-else-if="n.k === 'actor'">
            <circle v-bind="actorPath(n.x, n.y, n.w, n.h).head" :fill="C.fill" :stroke="C.stroke" stroke-width="1.6" />
            <path :d="actorPath(n.x, n.y, n.w, n.h).d" fill="none" :stroke="C.stroke" stroke-width="1.6" stroke-linecap="round" />
            <text
              :x="n.x + n.w / 2"
              :y="n.y + n.h + 6"
              text-anchor="middle"
              dominant-baseline="hanging"
              :font-size="n.fs ?? 12"
              :font-weight="n.b ? 700 : 400"
              :fill="C.text"
            >
              {{ n.t }}
            </text>
          </template>
          <template v-else-if="n.k === 'lifeline'">
            <line
              :x1="n.x + n.w / 2"
              :x2="n.x + n.w / 2"
              :y1="n.y + (n.hs ?? 40) + (n.p === 'box' ? 0 : 20)"
              :y2="n.y + n.h"
              :stroke="C.stroke"
              stroke-dasharray="6 5"
            />
            <template v-if="n.p === 'box'">
              <rect :x="n.x" :y="n.y" :width="n.w" :height="n.hs" :fill="C.soft" :stroke="C.stroke" />
              <foreignObject :x="n.x" :y="n.y" :width="n.w" :height="n.hs">
                <div :style="boxStyle({ ...n, va: undefined })">{{ n.t }}</div>
              </foreignObject>
            </template>
            <template v-else>
              <g :transform="`translate(${n.x + n.w / 2 - 20},${n.y})`">
                <template v-if="n.p === 'actor'">
                  <circle v-bind="actorPath(10, 0, 20, 40).head" :fill="C.fill" :stroke="C.stroke" stroke-width="1.5" />
                  <path :d="actorPath(10, 0, 20, 40).d" fill="none" :stroke="C.stroke" stroke-width="1.5" />
                </template>
                <template v-else-if="n.p === 'boundary'">
                  <line x1="4" y1="6" x2="4" y2="34" :stroke="C.stroke" stroke-width="1.5" />
                  <line x1="4" y1="20" x2="12" y2="20" :stroke="C.stroke" stroke-width="1.5" />
                  <circle cx="25" cy="20" r="13" :fill="C.soft" :stroke="C.stroke" stroke-width="1.5" />
                </template>
                <template v-else-if="n.p === 'control'">
                  <circle cx="20" cy="22" r="15" :fill="C.soft" :stroke="C.stroke" stroke-width="1.5" />
                  <path d="M24,2 L17,7 L24,12" fill="none" :stroke="C.stroke" stroke-width="1.5" />
                </template>
                <template v-else>
                  <circle cx="20" cy="18" r="15" :fill="C.soft" :stroke="C.stroke" stroke-width="1.5" />
                  <line x1="5" y1="37" x2="35" y2="37" :stroke="C.stroke" stroke-width="1.5" />
                </template>
              </g>
              <text
                :x="n.x + n.w / 2"
                :y="n.y + (n.hs ?? 40) + 4"
                text-anchor="middle"
                dominant-baseline="hanging"
                :font-size="n.fs ?? 12"
                font-weight="600"
                :fill="C.text"
                class="dg-halo"
              >
                {{ n.t }}
              </text>
            </template>
          </template>
          <template v-else-if="n.k === 'frame'">
            <rect :x="n.x" :y="n.y" :width="n.w" :height="n.h" fill="none" :stroke="C.stroke" stroke-width="1.2" />
            <path
              :d="`M${n.x},${n.y} H${n.x + (n.fw ?? 50)} V${n.y + (n.fh ?? 20) * 0.6} L${n.x + (n.fw ?? 50) - 8},${n.y + (n.fh ?? 20)} H${n.x} Z`"
              :fill="C.soft"
              :stroke="C.stroke"
              stroke-width="1.2"
            />
            <text :x="n.x + 6" :y="n.y + (n.fh ?? 20) / 2" dominant-baseline="central" :font-size="n.fs ?? 11" font-weight="700" :fill="C.text">{{ n.t }}</text>
          </template>
          <circle v-else-if="n.k === 'start'" :cx="n.x + n.w / 2" :cy="n.y + n.h / 2" :r="n.w / 2" fill="#0f172a" />
          <template v-else-if="n.k === 'end'">
            <circle :cx="n.x + n.w / 2" :cy="n.y + n.h / 2" :r="n.w / 2" fill="white" stroke="#0f172a" stroke-width="2" />
            <circle :cx="n.x + n.w / 2" :cy="n.y + n.h / 2" :r="n.w / 2 - 5" fill="#0f172a" />
          </template>
          <rect v-else-if="n.k === 'bar'" :x="n.x" :y="n.y + n.h / 2 - 3" :width="n.w" height="6" rx="2" fill="#0f172a" />
          <line
            v-else-if="n.k === 'sep'"
            :x1="n.h > n.w ? n.x + n.w / 2 : n.x"
            :x2="n.h > n.w ? n.x + n.w / 2 : n.x + n.w"
            :y1="n.h > n.w ? n.y : n.y + n.h / 2"
            :y2="n.h > n.w ? n.y + n.h : n.y + n.h / 2"
            :stroke="C.stroke"
            :stroke-dasharray="n.d ? '6 4' : undefined"
          />
          <foreignObject v-else-if="n.k === 'text' && n.t" :x="n.x" :y="n.y" :width="n.w" :height="n.h">
            <div :style="boxStyle(n)">{{ n.t }}</div>
          </foreignObject>
        </g>

        <!-- Garis -->
        <g v-for="(e, i) in edgesBelow ? [] : diagram.edges" :key="e.id" class="dg-edge" :style="{ animationDelay: `${0.3 + Math.min(1.4, i * 0.04)}s` }">
          <path :d="path(e)" fill="none" :stroke="C.stroke" stroke-width="1.3" :stroke-dasharray="e.d ? '7 5' : undefined" stroke-linejoin="round" />
          <path v-for="(h, hi) in heads(e)" :key="hi" :d="h.d" :fill="h.fill" :stroke="C.stroke" stroke-width="1.3" stroke-linejoin="round" />
          <text
            v-for="(l, li) in e.l ?? []"
            :key="`l${li}`"
            :x="l.x + (l.align === 'left' ? 3 : l.align === 'right' ? -3 : 0)"
            :y="l.y + labelDy(l.va)"
            :text-anchor="labelAnchor(l.align)"
            :dominant-baseline="labelBaseline(l.va)"
            :font-size="l.fs ?? 11"
            :fill="C.text"
            class="dg-halo"
          >
            {{ l.t }}
          </text>
        </g>
      </svg>
    </div>

    <!-- Kontrol zoom -->
    <div class="absolute bottom-2.5 right-2.5 flex items-center gap-1 rounded-xl bg-white/95 p-1 text-slate-600 shadow-md ring-1 ring-slate-200">
      <button class="dg-btn" title="Perkecil (-)" @click="setZoom(zoom / 1.25)"><Minus class="h-3.5 w-3.5" /></button>
      <span class="w-11 text-center text-[0.7rem] font-semibold tabular-nums">{{ Math.round(zoom * 100) }}%</span>
      <button class="dg-btn" title="Perbesar (+)" @click="setZoom(zoom * 1.25)"><Plus class="h-3.5 w-3.5" /></button>
      <button class="dg-btn" title="Pas layar" @click="resetZoom"><Maximize2 class="h-3.5 w-3.5" /></button>
    </div>
  </div>
</template>

<style scoped>
.dg-node {
  animation: dg-in 0.5s ease both;
}
.dg-edge {
  animation: dg-in 0.6s ease both;
}
@keyframes dg-in {
  from {
    opacity: 0;
  }
}
.dg-halo {
  paint-order: stroke;
  stroke: white;
  stroke-width: 4px;
  stroke-linejoin: round;
  font-family: system-ui, 'Segoe UI', Roboto, Helvetica, sans-serif;
}
text {
  font-family: system-ui, 'Segoe UI', Roboto, Helvetica, sans-serif;
}
.dg-btn {
  display: flex;
  height: 1.75rem;
  width: 1.75rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
}
.dg-btn:hover {
  background: #eef2ff;
  color: #4f46e5;
}
.dg-wrap {
  touch-action: pan-x pan-y;
}
</style>
