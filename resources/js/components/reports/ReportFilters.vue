<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import Button from "@/components/ui/Button.vue";
import Combobox, {
  type ComboboxOption,
} from "@/components/ui/Combobox.vue";
import DateRangePicker from "@/components/ui/DateRangePicker.vue";
import type { DateRange } from "@/components/ui/DatePicker.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import { formatDateRange } from "@/lib/date";
import { PRODUCTION_STAGE_OPTIONS } from "@/lib/labels";
import { fetchProductionOrderOptions } from "@/lib/materials";
import type { ProductionOrderOption, ProductionStage } from "@/types";

export type ReportStageFilter = ProductionStage | "all";

export interface ReportOrderFilter {
  id: string;
  code: string | null;
}

const props = defineProps<{
  range: DateRange;
  stage: ReportStageFilter;
  orderId: string | null;
  orderCode: string | null;
}>();

const emit = defineEmits<{
  "update:range": [range: DateRange];
  "update:stage": [stage: ReportStageFilter];
  "update:order": [order: ReportOrderFilter | null];
  reset: [];
}>();

const orders = ref<ProductionOrderOption[]>([]);
const ordersLoading = ref(false);
const ordersError = ref<string | null>(null);

const stageModel = computed<string>({
  get: () => props.stage,
  set: (value) => emit("update:stage", value as ReportStageFilter),
});

const orderOptions = computed<ComboboxOption[]>(() => {
  const options: ComboboxOption[] = orders.value.map((order) => ({
    value: order.id,
    label: `${order.code} · ${order.model_summary}`,
    description: order.customer?.name ?? "Stok internal",
  }));

  // Saat halaman dibuka dari detail order, pilihan bisa belum ada di daftar
  // awal (misalnya order lama). Tetap tampilkan kode agar filter terbaca.
  if (
    props.orderId &&
    !options.some((option) => option.value === props.orderId)
  ) {
    options.unshift({
      value: props.orderId,
      label: props.orderCode ?? "Perintah terpilih",
    });
  }

  return options;
});

const orderModel = computed<string>({
  get: () => props.orderId ?? "",
  set: (value) => {
    if (value === "") {
      emit("update:order", null);
      return;
    }

    const selected = orders.value.find((order) => order.id === value);

    emit("update:order", {
      id: value,
      code:
        selected?.code ??
        (value === props.orderId ? props.orderCode : null),
    });
  },
});

async function loadOrders() {
  if (ordersLoading.value) {
    return;
  }

  ordersLoading.value = true;
  ordersError.value = null;

  try {
    orders.value = await fetchProductionOrderOptions();
  } catch {
    ordersError.value = "Daftar perintah produksi gagal dimuat.";
  } finally {
    ordersLoading.value = false;
  }
}

onMounted(() => {
  void loadOrders();
});
</script>

<template>
  <section class="report-filter-card" aria-label="Filter laporan">
    <div class="report-filter-grid">
      <div class="report-filter-field">
        <span class="report-filter-label">Periode</span>
        <DateRangePicker
          :model-value="range"
          aria-label="Pilih periode laporan"
          :clearable="false"
          class="report-filter-date"
          @update:model-value="
            (next) => next && emit('update:range', next)
          "
        />
      </div>

      <div class="report-filter-field">
        <span class="report-filter-label">Tahap</span>
        <Select v-model="stageModel">
          <SelectTrigger
            class="report-filter-select"
            aria-label="Filter tahap produksi"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent align="start">
            <SelectItem value="all">Semua tahap</SelectItem>
            <SelectItem
              v-for="option in PRODUCTION_STAGE_OPTIONS"
              :key="option.value"
              :value="option.value"
            >
              {{ option.label }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <div class="report-filter-field">
        <span class="report-filter-label">Perintah</span>
        <Combobox
          v-model="orderModel"
          :options="orderOptions"
          :placeholder="
            ordersLoading ? 'Memuat perintah...' : 'Semua perintah'
          "
          search-placeholder="Cari kode atau model..."
          :empty-message="
            ordersError ?? 'Tidak ada perintah yang cocok.'
          "
          :disabled="ordersLoading"
          aria-label="Filter perintah produksi"
          class="report-filter-order"
        />
      </div>

      <div class="report-filter-actions">
        <Button type="button" variant="ghost" size="sm" @click="emit('reset')">
          Atur ulang
        </Button>
      </div>
    </div>

    <p v-if="ordersError" class="report-filter-note" role="alert">
      {{ ordersError }}
    </p>

    <p class="report-filter-period">
      Periode aktif: <strong>{{ formatDateRange(range.start, range.end) }}</strong>
    </p>
  </section>
</template>
