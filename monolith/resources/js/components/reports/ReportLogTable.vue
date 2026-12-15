<script setup lang="ts">
import { mdiClipboardTextOutline } from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Badge from "@/components/ui/Badge.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import Pagination from "@/components/ui/Pagination.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import StatusBadge from "@/components/ui/StatusBadge.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import { formatDate, formatNumber, formatPercent } from "@/lib/format";
import {
  PRODUCTION_STAGE_LABELS,
  PRODUCTION_STAGE_TONE,
} from "@/lib/labels";
import type { ProductionReportLogList } from "@/types";

const PAGE_SIZE_OPTIONS = [20, 50, 100] as const;

const props = withDefaults(
  defineProps<{
    logs?: ProductionReportLogList;
    loading?: boolean;
    pageSize: number;
  }>(),
  { loading: false },
);

const emit = defineEmits<{
  "page-change": [page: number];
  "page-size-change": [pageSize: number];
}>();

const items = computed(() => props.logs?.items ?? []);
const total = computed(() => props.logs?.total ?? 0);
const currentPage = computed(() => props.logs?.page ?? 1);
const totalPages = computed(() => props.logs?.total_pages ?? 0);
const pageStart = computed(() =>
  total.value === 0 ? 0 : (currentPage.value - 1) * props.pageSize + 1,
);
const pageEnd = computed(() =>
  Math.min(currentPage.value * props.pageSize, total.value),
);

const pageSizeModel = computed<string>({
  get: () => String(props.pageSize),
  set: (value) => emit("page-size-change", Number(value)),
});
</script>

<template>
  <section class="table-card report-log-card" aria-label="Log produksi">
    <div class="table-toolbar report-panel-head">
      <div>
        <h2 class="report-panel-title">Log Produksi</h2>
        <p class="report-panel-subtitle">
          Rincian log pada periode dan tahap yang dipilih.
        </p>
      </div>
      <Badge tone="orange">{{ formatNumber(total) }} log</Badge>
    </div>

    <TableSkeleton v-if="loading && !logs" :rows="6" />
    <div v-else-if="items.length === 0" class="report-empty">
      <EmptyState
        :icon="mdiClipboardTextOutline"
        title="Log produksi tidak ditemukan"
        description="Tidak ada log yang cocok dengan filter laporan saat ini."
      />
    </div>
    <template v-else>
      <div class="report-table-wrap" :aria-busy="loading || undefined">
        <table class="ds-table report-table report-log-table">
          <caption class="sr-only">
            Daftar log produksi sesuai periode dan tahap
          </caption>
          <thead>
            <tr>
              <th scope="col">Tanggal</th>
              <th scope="col">Order</th>
              <th scope="col">Pelanggan</th>
              <th scope="col">Tahap</th>
              <th scope="col" class="report-number">Output</th>
              <th scope="col" class="report-number">Reject</th>
              <th scope="col" class="report-number">Scrap</th>
              <th scope="col" class="report-number">Rasio Reject</th>
              <th scope="col" class="report-number">Rasio Scrap</th>
              <th scope="col">Dicatat Oleh</th>
              <th scope="col">Catatan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in items" :key="item.id">
              <td>
                <span class="table-date">
                  {{ formatDate(item.log_date, true) }}
                </span>
              </td>
              <td>
                <div class="report-log-order">
                  <div class="report-log-order-line">
                    <span v-if="item.order_archived" class="table-primary">
                      {{ item.order_code }}
                    </span>
                    <Link
                      v-else
                      :href="`/perintah-produksi/${item.order_id}`"
                      class="table-primary table-primary-link"
                    >
                      {{ item.order_code }}
                    </Link>
                    <Badge v-if="item.order_archived" tone="neutral">
                      Diarsipkan
                    </Badge>
                  </div>
                  <StatusBadge :status="item.order_status" />
                </div>
              </td>
              <td>
                <template v-if="item.customer">
                  <span class="report-log-customer">
                    {{ item.customer.name }}
                  </span>
                  <div class="table-secondary">{{ item.customer.code }}</div>
                </template>
                <span v-else class="table-secondary">Tanpa pelanggan</span>
              </td>
              <td>
                <Badge :tone="PRODUCTION_STAGE_TONE[item.stage]">
                  {{ PRODUCTION_STAGE_LABELS[item.stage] }}
                </Badge>
              </td>
              <td class="report-number">{{ formatNumber(item.output_qty) }}</td>
              <td class="report-number">{{ formatNumber(item.reject_qty) }}</td>
              <td class="report-number">{{ formatNumber(item.scrap_qty) }}</td>
              <td class="report-number">
                {{ formatPercent(item.reject_ratio) }}
              </td>
              <td class="report-number">
                {{ formatPercent(item.scrap_ratio) }}
              </td>
              <td>
                <span class="report-log-person">
                  {{ item.created_by?.name ?? "—" }}
                </span>
              </td>
              <td>
                <span
                  class="report-log-notes"
                  :title="item.notes ?? undefined"
                >
                  {{ item.notes || "—" }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="table-footer report-log-footer">
        <span>
          Menampilkan {{ formatNumber(pageStart) }}–{{ formatNumber(pageEnd) }}
          dari {{ formatNumber(total) }} log
        </span>

        <div class="report-log-footer-actions">
          <Select v-model="pageSizeModel">
            <SelectTrigger
              class="report-page-size"
              aria-label="Jumlah log per halaman"
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent align="end">
              <SelectItem
                v-for="option in PAGE_SIZE_OPTIONS"
                :key="option"
                :value="String(option)"
              >
                {{ option }} per halaman
              </SelectItem>
            </SelectContent>
          </Select>

          <Pagination
            v-if="totalPages > 1"
            :page="currentPage"
            :total-pages="totalPages"
            @page-change="emit('page-change', $event)"
          />
        </div>
      </div>
    </template>
  </section>
</template>
