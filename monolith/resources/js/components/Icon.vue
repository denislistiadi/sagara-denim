<script setup lang="ts">
withDefaults(defineProps<{ path: string; size?: number }>(), {
  size: 20,
});
</script>

<template>
  <svg
    viewBox="0 0 24 24"
    :width="size"
    :height="size"
    aria-hidden="true"
    focusable="false"
  >
    <path :d="path" fill="currentColor" />
  </svg>
</template>
