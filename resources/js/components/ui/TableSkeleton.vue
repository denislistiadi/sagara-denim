<script setup lang="ts">
import Skeleton from "@/components/ui/Skeleton.vue";

withDefaults(defineProps<{ rows?: number }>(), { rows: 5 });
</script>

<template>
  <div class="ds-table-skeleton" aria-label="Memuat data" role="status">
    <div
      v-for="index in rows"
      :key="index"
      class="ds-table-skeleton-row"
    >
      <Skeleton class="h-4 w-24" />
      <Skeleton class="h-4 w-40" />
      <Skeleton class="h-4 w-28" />
      <Skeleton class="h-4 w-16" />
      <Skeleton class="h-4 w-20" />
    </div>
  </div>
</template>
