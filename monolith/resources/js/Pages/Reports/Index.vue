<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppShell from "@/components/layout/AppShell.vue";
import ReportWorkspace from "@/components/reports/ReportWorkspace.vue";
import type {
  ProductionReportPageFilters,
  ProductionReportResponse,
} from "@/types";

defineProps<{
  report: ProductionReportResponse;
  filters: ProductionReportPageFilters;
}>();
</script>

<template>
  <Head title="Laporan Produksi" />

  <AppShell>
    <ReportWorkspace :report="report" :filters="filters" />
  </AppShell>
</template>
