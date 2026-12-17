<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppShell from "@/components/layout/AppShell.vue";
import MaterialWorkspace from "@/components/materials/MaterialWorkspace.vue";
import type { MaterialListResponse } from "@/types";
import type { ListActiveFilter } from "@/lib/useListNavigation";
import type { StockStatus } from "@/types";

defineProps<{
  materials: MaterialListResponse;
  filters: {
    search: string;
    active: ListActiveFilter;
    category: string | null;
    stock_status: StockStatus | null;
    low_stock: boolean;
    page: number;
    page_size: number;
  };
}>();
</script>

<template>
  <Head title="Bahan & Aksesoris" />

  <AppShell>
    <MaterialWorkspace :materials="materials" :filters="filters" />
  </AppShell>
</template>
