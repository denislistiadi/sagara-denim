<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiHistory,
  mdiOpenInNew,
} from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import Icon from "@/components/Icon.vue";
import Badge, { type BadgeTone } from "@/components/ui/Badge.vue";
import Button from "@/components/ui/Button.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import Pagination from "@/components/ui/Pagination.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import { formatDateTime, formatQuantity } from "@/lib/format";
import {
  STOCK_MOVEMENT_LABELS,
  STOCK_MOVEMENT_OPTIONS,
} from "@/lib/labels";
import { useListNavigation } from "@/lib/useListNavigation";
import type {
  StockMovement,
  StockMovementListResponse,
  StockMovementType,
} from "@/types";

const ALL = "semua";

const MOVEMENT_TONE: Record<StockMovementType, BadgeTone> = {
  masuk: "green",
  keluar: "orange",
  penyesuaian: "blue",
};

const MOVEMENT_SIGN: Record<StockMovementType, string> = {
  masuk: "+",
  keluar: "−",
  penyesuaian: "",
};

const props = defineProps<{
  materialId: string;
  unit: string;
  movements: StockMovementListResponse;
  filters: {
    movement_type: StockMovementType | null;
    page: number;
    page_size: number;
  };
}>();

const {
  extra,
  loading,
  updatePage,
  updateExtra,
  ensurePage,
} = useListNavigation(`/bahan/${props.materialId}`, () => ({
  search: "",
  active: "aktif" as const,
  page: props.filters.page,
  page_size: props.filters.page_size,
}), {
  includeActive: false,
  includeSearch: false,
  extraFilters: () => ({
    movement_type: props.filters.movement_type ?? ALL,
  }),
  extraDefaults: { movement_type: ALL },
});

const movementType = computed(
  () => extra.value.movement_type as StockMovementType | typeof ALL,
);
const hasFilter = computed(() => movementType.value !== ALL);

watch(
  () => props.movements.total_pages,
  (totalPages) => ensurePage(totalPages),
);

function quantityLabel(movement: StockMovement): string {
  const sign = MOVEMENT_SIGN[movement.movement_type];
  const amount = formatQuantity(movement.quantity);

  return `${sign}${amount} ${props.unit}`.trim();
}

function balanceLabel(movement: StockMovement): string {
  if (movement.stock_before === null || movement.stock_after === null) {
    return "—";
  }

  return `${formatQuantity(movement.stock_before)} → ${formatQuantity(
    movement.stock_after,
  )} ${props.unit}`;
}

function changeFilter(value: string | undefined) {
  updateExtra(
    "movement_type",
    (value ?? ALL) as StockMovementType | typeof ALL,
  );
}

function showAll() {
  updateExtra("movement_type", ALL);
}
</script>

<template>
  <section class="material-detail-panel">
    <div class="material-panel-head">
      <div>
        <h2>Riwayat Mutasi Stok</h2>
        <p>
          Catatan permanen setiap perubahan saldo. Riwayat tidak dapat diubah
          atau dihapus.
        </p>
      </div>

      <Select :model-value="movementType" @update:model-value="changeFilter">
        <SelectTrigger
          class="material-history-filter"
          aria-label="Filter tipe mutasi"
        >
          <SelectValue />
        </SelectTrigger>
        <SelectContent align="end">
          <SelectItem :value="ALL">Semua tipe</SelectItem>
          <SelectItem
            v-for="option in STOCK_MOVEMENT_OPTIONS"
            :key="option.value"
            :value="option.value"
          >
            {{ option.label }}
          </SelectItem>
        </SelectContent>
      </Select>
    </div>

    <TableSkeleton v-if="loading" :rows="8" />

    <EmptyState
      v-else-if="movements.items.length === 0"
      :icon="hasFilter ? mdiAlertCircleOutline : mdiHistory"
      :title="
        hasFilter ? 'Tidak ada mutasi dengan tipe ini' : 'Belum ada mutasi stok'
      "
      :description="
        hasFilter
          ? 'Coba pilih tipe mutasi lain atau tampilkan semua riwayat.'
          : 'Setiap stok masuk, stok keluar, dan penyesuaian akan muncul di sini.'
      "
    >
      <template v-if="hasFilter" #action>
        <Button variant="secondary" size="sm" @click="showAll">
          Tampilkan semua
        </Button>
      </template>
    </EmptyState>

    <template v-else>
      <div class="table-scroll">
        <table class="ds-table material-history-table">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Tipe</th>
              <th>Jumlah</th>
              <th>Saldo</th>
              <th>Perintah Produksi</th>
              <th>Catatan</th>
              <th>Dicatat Oleh</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="movement in movements.items" :key="movement.id">
              <td>
                <span class="table-date">
                  {{ formatDateTime(movement.created_at) }}
                </span>
              </td>
              <td>
                <Badge :tone="MOVEMENT_TONE[movement.movement_type]">
                  {{ STOCK_MOVEMENT_LABELS[movement.movement_type] }}
                </Badge>
              </td>
              <td>
                <span
                  :class="`table-number material-movement-qty material-movement-${movement.movement_type}`"
                >
                  {{ quantityLabel(movement) }}
                </span>
              </td>
              <td>
                <span class="material-movement-balance">
                  {{ balanceLabel(movement) }}
                </span>
              </td>
              <td>
                <Link
                  v-if="movement.production_order"
                  :href="`/perintah-produksi/${movement.production_order.id}`"
                  class="material-order-link"
                >
                  {{ movement.production_order.code }}
                  <Icon :path="mdiOpenInNew" :size="13" />
                </Link>
                <span v-else class="table-muted">—</span>
              </td>
              <td>
                <span class="material-movement-note">
                  {{ movement.note ?? "—" }}
                </span>
              </td>
              <td>
                <span class="table-secondary">
                  {{ movement.created_by?.name ?? "Sistem" }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="table-footer">
        <span>
          Menampilkan
          {{ (movements.page - 1) * movements.page_size + 1 }}–{{
            (movements.page - 1) * movements.page_size +
            movements.items.length
          }}
          dari {{ movements.total }} mutasi
        </span>
        <Pagination
          :page="movements.page"
          :total-pages="movements.total_pages"
          @page-change="updatePage"
        />
      </div>
    </template>
  </section>
</template>
