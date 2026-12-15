<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppShell from "@/components/layout/AppShell.vue";
import DashboardWorkspace from "@/components/dashboard/DashboardWorkspace.vue";
import type { DashboardSummary } from "@/types";

defineProps<{ dashboard: DashboardSummary }>();
</script>

<template>
  <Head title="Dashboard" />

  <AppShell>
    <DashboardWorkspace :summary="dashboard" />
  </AppShell>
</template>
