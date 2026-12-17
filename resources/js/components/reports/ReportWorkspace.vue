<script setup lang="ts">
import { mdiAlertCircleOutline, mdiChartBoxOutline } from "@mdi/js";
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import ExportReportButton from "@/components/reports/ExportReportButton.vue";
import ReportDailyTable from "@/components/reports/ReportDailyTable.vue";
import ReportFilters, {
  type ReportOrderFilter,
  type ReportStageFilter,
} from "@/components/reports/ReportFilters.vue";
import ReportLogTable from "@/components/reports/ReportLogTable.vue";
import ReportStageTable from "@/components/reports/ReportStageTable.vue";
import ReportSummary from "@/components/reports/ReportSummary.vue";
import type { DateRange } from "@/components/ui/DatePicker.vue";
import Button from "@/components/ui/Button.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import { addDays, compareISO, todayISO } from "@/lib/date";
import type {
  ProductionReportPageFilters,
  ProductionReportResponse,
} from "@/types";

const props = defineProps<{
  report: ProductionReportResponse;
  filters: ProductionReportPageFilters;
}>();

function defaultRange(): DateRange {
  const end = todayISO();

  return { start: addDays(end, -6), end };
}

const range = ref<DateRange>({
  start: props.filters.start_date,
  end: props.filters.end_date,
});
const stage = ref<ReportStageFilter>(props.filters.stage ?? "all");
const page = ref(props.filters.page);
const pageSize = ref(props.filters.page_size);
const orderId = ref<string | null>(props.filters.order_id);
const orderCode = ref<string | null>(props.filters.order_code);
const loading = ref(false);
const loadError = ref<string | null>(null);
const exporting = ref(false);
const exportError = ref<string | null>(null);

const invalidRange = computed(
  () => compareISO(range.value.start, range.value.end) > 0,
);
const displayError = computed(() =>
  invalidRange.value
    ? "Tanggal awal tidak boleh melebihi tanggal akhir."
    : loadError.value,
);

function buildParams(nextPage = page.value): Record<string, string> {
  const params: Record<string, string> = {
    start_date: range.value.start,
    end_date: range.value.end,
  };

  if (stage.value !== "all") {
    params.stage = stage.value;
  }

  if (orderId.value) {
    params.order_id = orderId.value;

    if (orderCode.value) {
      params.order_code = orderCode.value;
    }
  }

  if (nextPage > 1) {
    params.page = String(nextPage);
  }

  if (pageSize.value !== 20) {
    params.page_size = String(pageSize.value);
  }

  return params;
}

function visit(nextPage = page.value) {
  if (invalidRange.value) {
    return;
  }

  loading.value = true;
  loadError.value = null;

  router.get("/laporan", buildParams(nextPage), {
    preserveScroll: true,
    preserveState: true,
    replace: true,
    onError: (errors) => {
      loadError.value =
        Object.values(errors)[0] ?? "Laporan produksi gagal dimuat.";
    },
    onFinish: () => {
      loading.value = false;
    },
  });
}

watch(
  () => props.filters,
  (next) => {
    range.value = { start: next.start_date, end: next.end_date };
    stage.value = next.stage ?? "all";
    page.value = next.page;
    pageSize.value = next.page_size;
    orderId.value = next.order_id;
    orderCode.value = next.order_code;
  },
);

// Respons bisa mengecil setelah filter berubah; koreksi halaman agar tidak
// tertahan di halaman yang sudah tidak ada.
watch(
  () => props.report.logs.total_pages,
  (totalPages) => {
    if (totalPages > 0 && page.value > totalPages) {
      page.value = totalPages;
      visit(totalPages);
    }
  },
);

function handleRangeChange(next: DateRange | null) {
  if (!next) {
    return;
  }

  range.value = next;
  page.value = 1;
  exportError.value = null;
  visit(1);
}

function handleStageChange(next: ReportStageFilter) {
  stage.value = next;
  page.value = 1;
  exportError.value = null;
  visit(1);
}

function handleOrderChange(next: ReportOrderFilter | null) {
  orderId.value = next?.id ?? null;
  orderCode.value = next?.code ?? null;
  page.value = 1;
  exportError.value = null;
  visit(1);
}

function handleReset() {
  const next = defaultRange();

  range.value = next;
  stage.value = "all";
  page.value = 1;
  pageSize.value = 20;
  orderId.value = null;
  orderCode.value = null;
  exportError.value = null;

  router.get(
    "/laporan",
    {
      start_date: next.start,
      end_date: next.end,
    },
    {
      preserveScroll: true,
      preserveState: true,
      replace: true,
      onError: (errors) => {
        loadError.value =
          Object.values(errors)[0] ?? "Laporan produksi gagal dimuat.";
      },
      onFinish: () => {
        loading.value = false;
      },
    },
  );
}

function handleClearOrderFilter() {
  page.value = 1;
  orderId.value = null;
  orderCode.value = null;
  exportError.value = null;
  visit(1);
}

function handlePageChange(next: number) {
  page.value = next;
  visit(next);
}

function handlePageSizeChange(next: number) {
  pageSize.value = next;
  page.value = 1;
  visit(1);
}

function parseContentDisposition(value: string | null): string | null {
  if (!value) {
    return null;
  }

  const match = value.match(/filename="?([^";]+)"?/i);

  return match?.[1] ?? null;
}

function fallbackFilename(): string {
  const suffix = stage.value === "all" ? "" : `-${stage.value}`;

  return `laporan-produksi-${range.value.start}_${range.value.end}${suffix}.csv`;
}

async function handleExport() {
  if (props.report.logs.total === 0 || exporting.value) {
    return;
  }

  exporting.value = true;
  exportError.value = null;

  const query = new URLSearchParams({
    start_date: range.value.start,
    end_date: range.value.end,
  });

  if (stage.value !== "all") {
    query.set("stage", stage.value);
  }

  if (orderId.value) {
    query.set("order_id", orderId.value);
  }

  try {
    const response = await fetch(`/laporan/export?${query.toString()}`, {
      headers: { Accept: "application/json" },
      credentials: "same-origin",
    });

    if (!response.ok) {
      const payload = (await response
        .json()
        .catch(() => null)) as { detail?: string } | null;

      throw new Error(
        payload?.detail ?? "Export CSV gagal. Silakan coba lagi.",
      );
    }

    const blob = await response.blob();
    const filename =
      parseContentDisposition(response.headers.get("Content-Disposition")) ??
      fallbackFilename();

    const url = URL.createObjectURL(blob);
    const anchor = document.createElement("a");

    anchor.href = url;
    anchor.download = filename;
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    URL.revokeObjectURL(url);
  } catch (error) {
    exportError.value =
      error instanceof Error
        ? error.message
        : "Export CSV gagal. Silakan coba lagi.";
  } finally {
    exporting.value = false;
  }
}
</script>

<template>
  <PageHeader
    title="Laporan Produksi"
    subtitle="Rekap output, reject, dan kualitas produksi berdasarkan tanggal log."
  >
    <template #actions>
      <div class="report-export">
        <ExportReportButton
          :disabled="report.logs.total === 0"
          :loading="exporting"
          @export="handleExport"
        />
        <p v-if="exportError" class="report-export-error" role="alert">
          {{ exportError }}
        </p>
      </div>
    </template>
  </PageHeader>

  <ReportFilters
    :range="range"
    :stage="stage"
    :order-id="orderId"
    :order-code="orderCode"
    @update:range="handleRangeChange"
    @update:stage="handleStageChange"
    @update:order="handleOrderChange"
    @reset="handleReset"
  />

  <div v-if="orderId" class="report-order-filter" role="status">
    <div class="report-order-filter-copy">
      <strong>Filter perintah aktif</strong>
      <span>
        {{
          orderCode
            ? `${orderCode} — hanya log perintah ini yang ditampilkan.`
            : "Hanya log perintah yang dipilih yang ditampilkan."
        }}
      </span>
    </div>
    <Button
      type="button"
      variant="ghost"
      size="sm"
      @click="handleClearOrderFilter"
    >
      Tampilkan semua
    </Button>
  </div>

  <div v-if="displayError" class="report-error" role="alert">
    <Icon :path="mdiAlertCircleOutline" :size="18" />
    <span>{{ displayError }}</span>
  </div>

  <ReportSummary :summary="report.summary" :loading="loading" />

  <div
    v-if="report.logs.total === 0 && !loading"
    class="table-card report-empty-card"
  >
    <EmptyState
      :icon="mdiChartBoxOutline"
      title="Belum ada log produksi"
      :description="
        orderId
          ? `Tidak ada log untuk perintah ${
              orderCode ?? 'yang dipilih'
            } pada periode ini. Ubah periode atau tampilkan semua order.`
          : 'Tidak ada log pada periode dan tahap yang dipilih. Ubah filter atau atur ulang periode.'
      "
    />
  </div>
  <template v-else>
    <div class="report-panels">
      <ReportDailyTable :rows="report.daily" :loading="loading" />
      <ReportStageTable
        v-if="stage === 'all'"
        :rows="report.stages"
        :loading="loading"
      />
    </div>

    <ReportLogTable
      :logs="report.logs"
      :loading="loading"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    />
  </template>
</template>
