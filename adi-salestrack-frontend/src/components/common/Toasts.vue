<script setup lang="ts">
import { useUiStore } from '@/stores/ui'
import ToastItem from './ToastItem.vue'

const ui = useUiStore()
</script>

<template>
  <Teleport to="body">
    <div
      class="pointer-events-none fixed inset-x-4 top-4 z-[70] flex flex-col items-end gap-2.5 sm:left-auto sm:w-96"
      aria-live="polite"
    >
      <TransitionGroup name="toast">
        <ToastItem v-for="toast in ui.toasts" :key="toast.id" :toast="toast" @dismiss="ui.dismiss(toast.id)" />
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
.toast-enter-active {
  transition:
    transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1),
    opacity 0.25s ease;
}
.toast-leave-active {
  position: absolute;
  right: 0;
  width: 100%;
  transition:
    transform 0.25s ease-in,
    opacity 0.25s ease-in;
}
.toast-move {
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.toast-enter-from {
  opacity: 0;
  transform: translateX(110%) scale(0.9);
}
.toast-leave-to {
  opacity: 0;
  transform: translateX(40%) scale(0.92);
}
@media (prefers-reduced-motion: reduce) {
  .toast-enter-active,
  .toast-leave-active,
  .toast-move {
    transition: opacity 0.15s ease;
  }
  .toast-enter-from,
  .toast-leave-to {
    transform: none;
  }
}
</style>
