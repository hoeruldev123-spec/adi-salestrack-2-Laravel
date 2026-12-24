<script setup lang="ts">
import { computed, ref, type Component } from 'vue'
import { useSlideSteps } from '../context'

export interface SlideTab {
  key: string
  label: string
  icon?: Component
}

const props = withDefaults(
  defineProps<{
    tabs: SlideTab[]
    /** vertical: daftar tab di kiri (cocok untuk tab berlabel panjang) */
    vertical?: boolean
    dark?: boolean
    /** dense: tab lebih rapat, untuk daftar panjang (mis. 10 use case) */
    dense?: boolean
  }>(),
  { vertical: false, dark: false, dense: false },
)

const index = ref(0)
const direction = ref<'fwd' | 'back'>('fwd')
/** daftar sangat panjang (18 use case): baris dipadatkan agar tetap satu kolom */
const compact = computed(() => props.dense && props.tabs.length > 12)
const current = computed(() => props.tabs[index.value])

function select(i: number) {
  if (i === index.value || i < 0 || i >= props.tabs.length) return
  direction.value = i > index.value ? 'fwd' : 'back'
  index.value = i
}

useSlideSteps({
  next: () => {
    if (index.value >= props.tabs.length - 1) return false
    select(index.value + 1)
    return true
  },
  prev: () => {
    if (index.value <= 0) return false
    select(index.value - 1)
    return true
  },
})
</script>

<template>
  <div class="pt-tabs flex min-h-0 gap-5" :class="vertical ? 'flex-col md:flex-row' : 'flex-col'">
    <div
      class="pt-list flex shrink-0 gap-1.5 rounded-2xl p-1.5"
      :class="[
        vertical ? (dense ? ['flex-row flex-wrap md:w-[15rem] md:flex-col', compact ? 'md:flex-nowrap md:justify-between md:gap-0' : 'md:gap-1'] : 'flex-row flex-wrap md:w-[17rem] md:flex-col') : 'flex-wrap self-start',
        dark ? 'bg-white/5 ring-1 ring-white/10' : 'bg-white/80 shadow-sm ring-1 ring-slate-200 backdrop-blur',
      ]"
      role="tablist"
    >
      <button
        v-for="(tab, i) in tabs"
        :key="tab.key"
        type="button"
        role="tab"
        :aria-selected="i === index"
        class="pt-tab group relative flex items-center gap-2 rounded-xl text-left font-medium transition-all duration-300"
        :class="[
          compact ? 'px-2.5 py-0.5 text-[0.8rem] leading-tight' : dense ? 'px-2.5 py-1.5 text-[0.85rem] leading-tight' : 'px-3.5 py-2 text-[0.95rem]',
          i === index
            ? 'bg-primary-600 text-white shadow-md shadow-primary-600/30'
            : dark
              ? 'text-slate-300 hover:bg-white/10 hover:text-white'
              : 'text-slate-600 hover:bg-primary-50 hover:text-primary-700',
        ]"
        @click="select(i)"
      >
        <span
          class="flex shrink-0 items-center justify-center rounded-lg text-xs font-bold transition-colors"
          :class="[compact ? 'h-5 w-5' : 'h-6 w-6', i === index ? 'bg-white/20' : dark ? 'bg-white/10' : 'bg-slate-100 text-slate-500 group-hover:bg-primary-100 group-hover:text-primary-700']"
        >
          <component :is="tab.icon" v-if="tab.icon" class="h-3.5 w-3.5" />
          <template v-else>{{ i + 1 }}</template>
        </span>
        <span>{{ tab.label }}</span>
        <span
          v-if="i === index"
          class="pt-progress absolute inset-x-3 -bottom-0.5 h-0.5 rounded-full bg-white/60"
        ></span>
      </button>
    </div>

    <div class="relative min-h-0 min-w-0 flex-1">
      <Transition :name="`pt-${direction}`" mode="out-in">
        <div :key="current?.key" class="h-full">
          <slot :name="current?.key" :index="index" />
        </div>
      </Transition>
    </div>
  </div>
</template>

<style scoped>
.pt-fwd-enter-active,
.pt-fwd-leave-active,
.pt-back-enter-active,
.pt-back-leave-active {
  transition:
    opacity 0.28s ease,
    transform 0.38s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.pt-fwd-enter-from,
.pt-back-leave-to {
  opacity: 0;
  transform: translateX(1.5rem);
}
.pt-fwd-leave-to,
.pt-back-enter-from {
  opacity: 0;
  transform: translateX(-1.5rem);
}
.pt-progress {
  animation: pt-grow 0.5s ease both;
  transform-origin: left;
}
@keyframes pt-grow {
  from {
    transform: scaleX(0);
  }
}
</style>
