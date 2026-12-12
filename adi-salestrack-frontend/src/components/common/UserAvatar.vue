<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { avatarUrl, initialsOf, type AvatarSubject } from '@/utils/avatar'

const props = withDefaults(
  defineProps<{
    user?: AvatarSubject | null
    /** Paksa foto tertentu (mis. pratinjau di Edit Profil). */
    src?: string | null
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl'
    ring?: boolean
  }>(),
  { user: null, src: undefined, size: 'md', ring: false },
)

const sizeClass = {
  xs: 'h-7 w-7 text-[11px]',
  sm: 'h-8 w-8 text-xs',
  md: 'h-9 w-9 text-sm',
  lg: 'h-14 w-14 text-lg',
  xl: 'h-24 w-24 text-3xl',
}

const failed = ref(false)
const url = computed(() => (props.src !== undefined ? props.src : avatarUrl(props.user)))
watch(url, () => (failed.value = false))
</script>

<template>
  <span
    class="relative inline-flex shrink-0 select-none items-center justify-center overflow-hidden rounded-full bg-primary-600 font-semibold text-white"
    :class="[sizeClass[size], ring ? 'ring-2 ring-white shadow-sm' : '']"
    :title="user?.name"
  >
    <img
      v-if="url && !failed"
      :src="url"
      :alt="user?.name ? `Foto profil ${user.name}` : 'Foto profil'"
      class="h-full w-full object-cover"
      loading="lazy"
      draggable="false"
      @error="failed = true"
    />
    <span v-else>{{ initialsOf(user?.name) }}</span>
  </span>
</template>
