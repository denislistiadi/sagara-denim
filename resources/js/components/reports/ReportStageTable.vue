<script setup lang="ts">
import { mdiChartTimelineVariant } from "@mdi/js";
import Badge from "@/components/ui/Badge.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import { formatNumber, formatPercent } from "@/lib/format";
import {
  PRODUCTION_STAGE_LABELS,
  PRODUCTION_STAGE_TONE,
} from "@/lib/labels";
import type { ProductionReportStage } from "@/types";

withDefaults(
  defineProps<{
    rows: readonly ProductionReportStage[];
    loading?: boolean;
  }>(),
  { loading: false },
);
</script>

<template>
  <section class="table-card report-panel" aria-label="Rekap tahap">
    <div class="table-toolbar report-panel-head">
      <div>
        <h2 class="report-panel-title">Rekap Tahap</h2>
        <p class="report-panel-subtitle">
          Empat tahap produksi mengikuti urutan tetap.
        </p>
      </div>
      <Badge tone="neutral">4 tahap</Badge>
    </div>

    <TableSkeleton v-if="loading && rows.length === 0" :rows="4" />
    <div v-else-if="rows.length === 0" class="report-empty">
      <EmptyState
        :icon="mdiChartTimelineVariant"
        title="Belum ada rekap tahap"
        description="Tidak ada log produksi pada periode yang dipilih."
      />
    </div>
    <div v-else class="report-table-wrap" :aria-busy="loading || undefined">
      <table class="ds-table report-table report-stage-table">
        <caption class="sr-only">
          Rekap output, reject, dan scrap produksi per tahap
        </caption>
        <thead>
          <tr>
            <th scope="col">Tahap</th>
            <th scope="col" class="report-number">Output</th>
            <th scope="col" class="report-number">Reject</th>
            <th scope="col" class="report-number">Scrap</th>
            <th scope="col" class="report-number">Rasio Reject</th>
            <th scope="col" class="report-number">Rasio Scrap</th>
            <th scope="col" class="report-number">Log</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.stage">
            <td>
              <Badge :tone="PRODUCTION_STAGE_TONE[row.stage]">
                {{ PRODUCTION_STAGE_LABELS[row.stage] }}
              </Badge>
            </td>
            <td class="report-number">{{ formatNumber(row.output_qty) }}</td>
            <td class="report-number">{{ formatNumber(row.reject_qty) }}</td>
            <td class="report-number">{{ formatNumber(row.scrap_qty) }}</td>
            <td class="report-number">{{ formatPercent(row.reject_ratio) }}</td>
            <td class="report-number">{{ formatPercent(row.scrap_ratio) }}</td>
            <td class="report-number">{{ formatNumber(row.logs_count) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
