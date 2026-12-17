<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppShell from "@/components/layout/AppShell.vue";
import OrderDetailScreen from "@/components/orders/OrderDetailScreen.vue";
import type { ProductionOrderDetail } from "@/types";

defineProps<{ order: ProductionOrderDetail }>();
</script>

<template>
  <Head :title="`Perintah ${order.code}`" />

  <AppShell>
    <OrderDetailScreen :order="order" />
  </AppShell>
</template>
