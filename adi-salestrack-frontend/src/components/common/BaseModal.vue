<script setup lang="ts">
import { X } from 'lucide-vue-next'

withDefaults(
  defineProps<{
    open: boolean
    title?: string
    width?: string
  }>(),
  { title: '', width: 'max-w-lg' },
)

const emit = defineEmits<{ close: [] }>()
</script>

<template>
  <Teleport to="body">
    <Transition name="bm" :duration="{ enter: 420, leave: 200 }">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/45 p-4 pt-16 backdrop-blur-[3px]"
        @click.self="emit('close')"
      >
        <div class="bm-panel w-full rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/5" :class="width">
          <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
            <button
              class="rounded-lg p-1 text-slate-400 transition-all hover:rotate-90 hover:bg-slate-100 hover:text-slate-600"
              aria-label="Tutup"
              @click="emit('close')"
            >
              <X class="h-5 w-5" />
            </button>
          </div>
          <div class="px-5 py-4">
            <slot />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.bm-enter-active,
.bm-leave-active {
  transition: opacity 0.2s ease;
}
.bm-enter-from,
.bm-leave-to {
  opacity: 0;
}
.bm-enter-active .bm-panel {
  transition: transform 0.42s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.bm-leave-active .bm-panel {
  transition: transform 0.2s ease-in;
}
.bm-enter-from .bm-panel {
  transform: translateY(18px) scale(0.94);
}
.bm-leave-to .bm-panel {
  transform: translateY(8px) scale(0.97);
}
@media (prefers-reduced-motion: reduce) {
  .bm-enter-from .bm-panel,
  .bm-leave-to .bm-panel {
    transform: none;
  }
}
</style>
