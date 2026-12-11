<script setup lang="ts">
/** Latar foto lobi All Data International dengan overlay tipis, dipakai di landing, verifikasi, dan login. */
withDefaults(defineProps<{ sideGradient?: boolean }>(), { sideGradient: true })
</script>

<template>
  <div class="relative min-h-screen overflow-hidden bg-slate-900">
    <div
      class="absolute inset-0 bg-cover bg-[position:55%_center] lg:bg-[position:0%_center]"
      style="background-image: url('/loby-all-data-international.jpeg')"
      aria-hidden="true"
    />
    <div class="absolute inset-0 bg-slate-900/20" aria-hidden="true" />
    <div
      v-if="sideGradient"
      class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-slate-950/70 via-slate-950/25 to-transparent lg:inset-y-0 lg:left-0 lg:right-auto lg:h-auto lg:w-3/5 lg:bg-gradient-to-r lg:from-slate-950/60 lg:via-slate-950/20"
      aria-hidden="true"
    />
    <div v-else class="absolute inset-0 bg-gradient-to-t from-slate-950/50 via-transparent to-slate-950/30" aria-hidden="true" />

    <div class="relative z-10">
      <slot />
    </div>
  </div>
</template>
