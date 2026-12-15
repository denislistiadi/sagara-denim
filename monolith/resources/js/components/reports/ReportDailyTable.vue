<script setup lang="ts">
import { mdiCalendarBlankOutline } from "@mdi/js";
import { computed } from "vue";
import Badge from "@/components/ui/Badge.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import { formatDate, formatNumber, formatPercent } from "@/lib/format";
import type { ProductionReportDaily } from "@/types";

const props = withDefaults(
  defineProps<{
    rows: readonly ProductionReportDaily[];
    loading?: boolean;
  }>(),
  { loading: false },
);

function totalRatio(part: number, total: number): number {
  return total === 0 ? 0 : Math.round((part * 10000) / total) / 100;
}

const totals = computed(() => {
  const output = props.rows.reduce((sum, row) => sum + row.output_qty, 0);
  const reject = props.rows.reduce((sum, row) => sum + row.reject_qty, 0);
  const scrap = props.rows.reduce((sum, row) => sum + row.scrap_qty, 0);
  const accounted = output + reject + scrap;
  const logs = props.rows.reduce((sum, row) => sum + row.logs_count, 0);

  return { output, reject, scrap, accounted, logs };
});
</script>

<template>
  <section class="table-card report-panel" aria-label="Rekap harian">
    <div class="table-toolbar report-panel-head">
      <div>
        <h2 class="report-panel-title">Rekap Harian</h2>
        <p class="report-panel-subtitle">
          Hanya tanggal yang memiliki log produksi.
        </p>
      </div>
      <Badge tone="neutral">{{ formatNumber(rows.length) }} hari</Badge>
    </div>

    <TableSkeleton v-if="loading && rows.length === 0" :rows="4" />
    <div v-else-if="rows.length === 0" class="report-empty">
      <EmptyState
        :icon="mdiCalendarBlankOutline"
        title="Belum ada rekap harian"
        description="Tidak ada log produksi pada periode dan tahap yang dipilih."
      />
    </div>
    <div v-else class="report-table-wrap" :aria-busy="loading || undefined">
      <table class="ds-table report-table report-daily-table">
        <caption class="sr-only">
          Rekap output, reject, dan scrap produksi per tanggal log
        </caption>
        <thead>
          <tr>
            <th scope="col">Tanggal</th>
            <th scope="col" class="report-number">Output</th>
            <th scope="col" class="report-number">Reject</th>
            <th scope="col" class="report-number">Scrap</th>
            <th scope="col" class="report-number">Rasio Reject</th>
            <th scope="col" class="report-number">Rasio Scrap</th>
            <th scope="col" class="report-number">Log</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.date">
            <td>
              <span class="table-date">{{ formatDate(row.date, true) }}</span>
            </td>
            <td class="report-number">{{ formatNumber(row.output_qty) }}</td>
            <td class="report-number">{{ formatNumber(row.reject_qty) }}</td>
            <td class="report-number">{{ formatNumber(row.scrap_qty) }}</td>
            <td class="report-number">{{ formatPercent(row.reject_ratio) }}</td>
            <td class="report-number">{{ formatPercent(row.scrap_ratio) }}</td>
            <td class="report-number">{{ formatNumber(row.logs_count) }}</td>
          </tr>
        </tbody>
        <tfoot>
          <tr class="report-table-total">
            <td>Total</td>
            <td class="report-number">{{ formatNumber(totals.output) }}</td>
            <td class="report-number">{{ formatNumber(totals.reject) }}</td>
            <td class="report-number">{{ formatNumber(totals.scrap) }}</td>
            <td class="report-number">
              {{ formatPercent(totalRatio(totals.reject, totals.accounted)) }}
            </td>
            <td class="report-number">
              {{ formatPercent(totalRatio(totals.scrap, totals.accounted)) }}
            </td>
            <td class="report-number">{{ formatNumber(totals.logs) }}</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </section>
</template>
