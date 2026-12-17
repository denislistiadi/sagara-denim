<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppShell from "@/components/layout/AppShell.vue";
import ProductionQueueBoard from "@/components/queue/ProductionQueueBoard.vue";
import type {
  ProductionQueueFilters,
  ProductionQueueResponse,
} from "@/types";

defineProps<{
  queue: ProductionQueueResponse;
  filters: ProductionQueueFilters;
}>();
</script>

<template>
  <Head title="Antrean Produksi" />

  <AppShell>
    <ProductionQueueBoard :queue="queue" :filters="filters" />
  </AppShell>
</template>
