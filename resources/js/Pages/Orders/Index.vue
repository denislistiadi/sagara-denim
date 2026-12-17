<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppShell from "@/components/layout/AppShell.vue";
import OrderWorkspace from "@/components/orders/OrderWorkspace.vue";
import type {
  ProductionOrderListFilters,
  ProductionOrderListResponse,
} from "@/types";

defineProps<{
  orders: ProductionOrderListResponse;
  filters: ProductionOrderListFilters;
}>();
</script>

<template>
  <Head title="Perintah Produksi" />

  <AppShell>
    <OrderWorkspace :orders="orders" :filters="filters" />
  </AppShell>
</template>
