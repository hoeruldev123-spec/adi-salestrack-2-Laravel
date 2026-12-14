<script setup lang="ts">
/** Kerangka slide isi: label bagian + judul + area konten. */
withDefaults(
  defineProps<{
    kicker?: string
    title: string
    subtitle?: string
    draft?: boolean
  }>(),
  { draft: false },
)
</script>

<template>
  <div class="mx-auto flex h-full w-full max-w-[78rem] flex-col px-6 pb-14 pt-8 md:px-12 md:pt-10">
    <header class="mb-6 shrink-0">
      <div class="rv flex items-center gap-3" style="--d: 0">
        <span v-if="kicker" class="text-xs font-semibold uppercase tracking-[0.2em] text-primary-600">{{ kicker }}</span>
        <span
          v-if="draft"
          class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[0.7rem] font-bold uppercase tracking-wider text-amber-700 ring-1 ring-amber-200"
        >
          Draft
        </span>
      </div>
      <h2 class="rv mt-1.5 text-[2.1rem] font-bold leading-tight tracking-tight text-slate-900" style="--d: 1">
        {{ title }}
      </h2>
      <p v-if="subtitle" class="rv mt-1.5 max-w-4xl text-[1.05rem] text-slate-500" style="--d: 2">{{ subtitle }}</p>
      <div class="rv-line mt-4 h-1 w-16 rounded-full bg-gradient-to-r from-primary-600 to-primary-300"></div>
    </header>
    <div class="min-h-0 flex-1">
      <slot />
    </div>
  </div>
</template>
