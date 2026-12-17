<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiArrowRight,
  mdiClipboardTextOutline,
  mdiClockOutline,
  mdiContentCut,
  mdiDeleteOutline,
  mdiHanger,
  mdiPaletteOutline,
  mdiScissorsCutting,
  mdiTshirtCrewOutline,
} from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import BarChart from "@/components/dashboard/BarChart.vue";
import DeadlineCard from "@/components/dashboard/DeadlineCard.vue";
import DonutChart from "@/components/dashboard/DonutChart.vue";
import KpiCard from "@/components/dashboard/KpiCard.vue";
import PipelineCard from "@/components/dashboard/PipelineCard.vue";
import StockCard from "@/components/dashboard/StockCard.vue";
import type {
  DeadlineItem,
  KpiCardItem,
  OutputPoint,
  PipelineStage,
  RejectPoint,
  StockItem,
} from "@/components/dashboard/types";
import PageHeader from "@/components/layout/PageHeader.vue";
import Badge from "@/components/ui/Badge.vue";
import SectionCard from "@/components/ui/SectionCard.vue";
import { formatLongDate, formatNumber, formatPercent, formatQuantity } from "@/lib/format";
import type {
  DashboardSummary,
  ProductionStage,
  StockStatus,
} from "@/types";

const props = defineProps<{ summary: DashboardSummary }>();

const DAY_LABELS = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"] as const;

const STAGE_META: Record<
  ProductionStage,
  { label: string; color: string }
> = {
  cutting: { label: "Cutting", color: "#3B82F6" },
  jahit: { label: "Jahit", color: "#FF5B00" },
  finishing: { label: "Finishing", color: "#8B5CF6" },
  qc: { label: "QC", color: "#10B981" },
};

const PIPELINE_META: Record<string, { icon: string; color: string }> = {
  Menunggu: { icon: mdiClockOutline, color: "#F59E0B" },
  Cutting: { icon: mdiContentCut, color: "#3B82F6" },
  Jahit: { icon: mdiScissorsCutting, color: "#FF5B00" },
  Finishing: { icon: mdiPaletteOutline, color: "#8B5CF6" },
  QC: { icon: mdiHanger, color: "#10B981" },
};

const STOCK_STATUS_LABEL: Record<StockStatus, StockItem["status"]> = {
  habis: "Habis",
  kritis: "Kritis",
  menipis: "Menipis",
  aman: "Aman",
};

function dayLabel(value: string): string {
  const date = new Date(`${value}T00:00:00`);

  return Number.isNaN(date.getTime()) ? value : DAY_LABELS[date.getDay()];
}

function decimalPercent(value: number): string {
  return new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 1,
  }).format(value);
}

const kpis = computed<KpiCardItem[]>(() => {
  const { kpis } = props.summary;
  const onTimeRatio = kpis.on_time_delivery_ratio;
  const inspectedToday =
    kpis.today_output + kpis.today_reject + kpis.today_scrap;

  return [
    {
      label: "Order Aktif",
      value: formatNumber(kpis.active_orders),
      unit: "order",
      icon: mdiClipboardTextOutline,
      tone: "orange",
      subtext: `${formatNumber(kpis.new_orders_today)} order masuk hari ini`,
    },
    {
      label: "Output Hari Ini",
      value: formatNumber(kpis.today_output),
      unit: "pcs",
      icon: mdiTshirtCrewOutline,
      tone: "green",
      subtext: `Kemarin ${formatNumber(kpis.yesterday_output)} pcs`,
    },
    {
      label: "Reject Rate",
      value: decimalPercent(kpis.today_reject_ratio),
      unit: "%",
      icon: mdiAlertCircleOutline,
      tone: "blue",
      subtext: `${formatNumber(kpis.today_reject)} pcs dari ${formatNumber(inspectedToday)} pcs diperiksa`,
    },
    {
      label: "Scrap Hari Ini",
      value: formatNumber(kpis.today_scrap),
      unit: "pcs",
      icon: mdiDeleteOutline,
      tone: "red",
      subtext: `${decimalPercent(kpis.today_scrap_ratio)}% dari ${formatNumber(inspectedToday)} pcs`,
    },
    {
      label: "On-Time Delivery",
      value: onTimeRatio === null ? "—" : decimalPercent(onTimeRatio),
      unit: onTimeRatio === null ? undefined : "%",
      icon: mdiClockOutline,
      tone: "purple",
      subtext:
        onTimeRatio === null
          ? "Belum ada order selesai dalam 30 hari terakhir"
          : `${formatNumber(kpis.on_time_orders_30d)} dari ${formatNumber(kpis.completed_orders_30d)} order tepat waktu`,
    },
  ];
});

const output = computed<OutputPoint[]>(() =>
  props.summary.daily_output.map((item) => ({
    day: dayLabel(item.date),
    value: item.output_qty,
  })),
);

const reject = computed<RejectPoint[]>(() =>
  props.summary.reject_breakdown.map((item) => ({
    label: STAGE_META[item.stage].label,
    value: item.reject_qty,
    color: STAGE_META[item.stage].color,
  })),
);

const scrap = computed<RejectPoint[]>(() =>
  props.summary.reject_breakdown.map((item) => ({
    label: STAGE_META[item.stage].label,
    value: item.scrap_qty,
    color: STAGE_META[item.stage].color,
  })),
);

const pipeline = computed<PipelineStage[]>(() => {
  const total = props.summary.pipeline.reduce(
    (sum, stage) => sum + stage.order_count,
    0,
  );

  const labels: Record<string, string> = {
    menunggu: "Menunggu",
    cutting: "Cutting",
    jahit: "Jahit",
    finishing: "Finishing",
    qc: "QC",
  };

  return props.summary.pipeline.map((stage) => {
    const label = labels[stage.status] ?? "Menunggu";

    return {
      label,
      count: stage.order_count,
      percent:
        total > 0 ? Math.round((stage.order_count / total) * 100) : 0,
      icon: PIPELINE_META[label].icon,
      color: PIPELINE_META[label].color,
    };
  });
});

const deadlines = computed<DeadlineItem[]>(() =>
  props.summary.upcoming_deadlines.map((item) => ({
    code: item.code,
    model: item.model_summary,
    customer: item.customer_name ?? "Tanpa pelanggan",
    deadline: item.deadline,
    priority: item.priority,
    isOverdue: item.is_overdue,
  })),
);

const stock = computed<StockItem[]>(() =>
  props.summary.critical_stock.map((item) => ({
    name: item.name,
    detail: item.category,
    stock: `${formatQuantity(item.stock_qty)} ${item.unit}`,
    percent: item.percent,
    status: STOCK_STATUS_LABEL[item.status],
  })),
);

const totalOutput = computed(() =>
  output.value.reduce((sum, item) => sum + item.value, 0),
);
const totalReject = computed(() =>
  reject.value.reduce((sum, item) => sum + item.value, 0),
);
const totalScrap = computed(() =>
  scrap.value.reduce((sum, item) => sum + item.value, 0),
);
const totalInspected = computed(
  () => totalOutput.value + totalReject.value + totalScrap.value,
);
const rejectRatio = computed(() =>
  totalInspected.value > 0
    ? (totalReject.value / totalInspected.value) * 100
    : 0,
);
const scrapRatio = computed(() =>
  totalInspected.value > 0
    ? (totalScrap.value / totalInspected.value) * 100
    : 0,
);
</script>

<template>
  <PageHeader
    title="Dashboard Produksi"
    :subtitle="`Ringkasan produksi per ${formatLongDate(summary.business_date)} WIB.`"
  >
    <template #actions>
      <Link href="/perintah-produksi" class="ds-btn ds-btn-secondary">
        Lihat Perintah Produksi
        <Icon :path="mdiArrowRight" :size="17" />
      </Link>
    </template>
  </PageHeader>

  <nav class="dashboard-quick-links" aria-label="Akses cepat modul">
    <span class="dashboard-quick-label">Akses cepat</span>
    <Link href="/laporan" class="ds-btn ds-btn-secondary ds-btn-sm">
      Laporan Produksi
    </Link>
    <Link href="/pelanggan" class="ds-btn ds-btn-secondary ds-btn-sm">
      Pelanggan
    </Link>
    <Link href="/produk" class="ds-btn ds-btn-secondary ds-btn-sm">
      Produk
    </Link>
  </nav>

  <section class="kpi-grid" aria-label="Indikator produksi">
    <KpiCard v-for="item in kpis" :key="item.label" :item="item" />
  </section>

  <div class="dashboard-main-grid">
    <SectionCard
      class="dashboard-panel chart-panel"
      title="Output Harian"
      subtitle="Total produksi tujuh hari terakhir."
    >
      <template #action>
        <Badge tone="orange">{{ formatNumber(totalOutput) }} pcs</Badge>
      </template>

      <BarChart :data="output" />
    </SectionCard>

    <SectionCard
      class="dashboard-panel chart-panel"
      title="Komposisi Reject"
      :subtitle="`Dari ${formatNumber(totalInspected)} pcs output, reject, dan scrap dalam tujuh hari.`"
    >
      <template #action>
        <Badge :tone="totalReject > 0 ? 'red' : 'green'">
          {{ formatPercent(rejectRatio, 1) }}
        </Badge>
      </template>

      <DonutChart :data="reject" />
      <div class="dashboard-scrap-breakdown">
        <div class="dashboard-scrap-head">
          <span>Scrap per tahap</span>
          <Badge :tone="totalScrap > 0 ? 'orange' : 'green'">
            {{ formatNumber(totalScrap) }} pcs ·
            {{ formatPercent(scrapRatio, 1) }}
          </Badge>
        </div>
        <div class="dashboard-scrap-list">
          <span
            v-for="item in scrap"
            :key="item.label"
            class="dashboard-scrap-item"
          >
            <span
              class="donut-legend-dot"
              :style="{ backgroundColor: item.color }"
              aria-hidden="true"
            />
            {{ item.label }}
            <strong>{{ formatNumber(item.value) }}</strong>
          </span>
        </div>
      </div>
    </SectionCard>
  </div>

  <div class="dashboard-secondary-grid">
    <PipelineCard :stages="pipeline" />
    <DeadlineCard :deadlines="deadlines" />
    <StockCard :items="stock" />
  </div>
</template>
