<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiClipboardTextOutline,
  mdiDeleteOutline,
  mdiTshirtCrewOutline,
} from "@mdi/js";
import { computed } from "vue";
import KpiCard from "@/components/dashboard/KpiCard.vue";
import type { KpiCardItem } from "@/components/dashboard/types";
import Skeleton from "@/components/ui/Skeleton.vue";
import { formatNumber, formatPercent } from "@/lib/format";
import type { ProductionReportSummary } from "@/types";

const props = withDefaults(
  defineProps<{
    summary?: ProductionReportSummary;
    loading?: boolean;
  }>(),
  { loading: false },
);

const cards = computed<KpiCardItem[]>(() => {
  const summary = props.summary;

  return [
    {
      label: "Output",
      value: formatNumber(summary?.total_output ?? 0),
      unit: "pcs",
      icon: mdiTshirtCrewOutline,
      tone: "green",
      subtext: `${formatNumber(summary?.logs_count ?? 0)} log · ${formatNumber(summary?.orders_logged ?? 0)} order`,
    },
    {
      label: "Reject",
      value: formatNumber(summary?.total_reject ?? 0),
      unit: "pcs",
      icon: mdiAlertCircleOutline,
      tone: "red",
      subtext: `${formatPercent(summary?.reject_ratio ?? 0)} dari output + reject + scrap`,
    },
    {
      label: "Scrap",
      value: formatNumber(summary?.total_scrap ?? 0),
      unit: "pcs",
      icon: mdiDeleteOutline,
      tone: "orange",
      subtext: `${formatPercent(summary?.scrap_ratio ?? 0)} dari output + reject + scrap`,
    },
    {
      label: "Hari Tercatat",
      value: formatNumber(summary?.days_count ?? 0),
      unit: "hari",
      icon: mdiClipboardTextOutline,
      tone: "purple",
      subtext: "Tanggal unik dengan log produksi",
    },
  ];
});
</script>

<template>
  <section
    v-if="loading && !summary"
    class="report-summary-grid"
    aria-label="Ringkasan laporan"
    aria-busy="true"
  >
    <article v-for="index in 4" :key="index" class="kpi-card">
      <div class="kpi-top">
        <Skeleton class="h-4 w-24" />
        <Skeleton class="h-9 w-9 rounded-lg" />
      </div>
      <Skeleton class="h-8 w-28" />
      <div class="kpi-footer">
        <Skeleton class="h-3 w-32" />
      </div>
    </article>
  </section>

  <section v-else class="report-summary-grid" aria-label="Ringkasan laporan">
    <KpiCard v-for="item in cards" :key="item.label" :item="item" />
  </section>
</template>
