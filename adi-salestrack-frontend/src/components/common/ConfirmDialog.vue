<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'
import { AlertTriangle, HelpCircle } from 'lucide-vue-next'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && ui.confirm.open) ui.closeConfirm(false)
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-150"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150"
      leave-to-class="opacity-0"
    >
      <div
        v-if="ui.confirm.open"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4"
        @click.self="ui.closeConfirm(false)"
      >
        <div
          role="alertdialog"
          aria-modal="true"
          class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl"
        >
          <div class="flex items-start gap-3">
            <div
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
              :class="ui.confirm.danger ? 'bg-red-100 text-red-600' : 'bg-primary-100 text-primary-600'"
            >
              <AlertTriangle v-if="ui.confirm.danger" class="h-5 w-5" />
              <HelpCircle v-else class="h-5 w-5" />
            </div>
            <div class="min-w-0">
              <h3 class="text-base font-semibold text-slate-900">{{ ui.confirm.title }}</h3>
              <p class="mt-1 text-sm text-slate-600">{{ ui.confirm.message }}</p>
            </div>
          </div>
          <div class="mt-5 flex justify-end gap-2">
            <button class="btn-secondary" @click="ui.closeConfirm(false)">Batal</button>
            <button
              :class="ui.confirm.danger ? 'btn-danger' : 'btn-primary'"
              @click="ui.closeConfirm(true)"
            >
              {{ ui.confirm.confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
