<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiLayersOutline,
  mdiPlus,
} from "@mdi/js";
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import DeactivateMaterialDialog from "@/components/materials/DeactivateMaterialDialog.vue";
import LowStockBanner from "@/components/materials/LowStockBanner.vue";
import MaterialFormDialog from "@/components/materials/MaterialFormDialog.vue";
import MaterialSummaryCards from "@/components/materials/MaterialSummaryCards.vue";
import MaterialTable from "@/components/materials/MaterialTable.vue";
import Button from "@/components/ui/Button.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import Pagination from "@/components/ui/Pagination.vue";
import SearchInput from "@/components/ui/SearchInput.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import { sessionUser } from "@/lib/auth";
import { STOCK_STATUS_OPTIONS } from "@/lib/labels";
import { canManageMaterials } from "@/lib/materials";
import { pageRange } from "@/lib/pagination";
import {
  useListNavigation,
  type ListActiveFilter,
} from "@/lib/useListNavigation";
import type {
  MaterialListResponse,
  MaterialSummary,
  StockStatus,
} from "@/types";

type MaterialTableRow = MaterialSummary & { movement_count?: number };

const ALL = "semua";

const props = defineProps<{
  materials: MaterialListResponse;
  filters: {
    search: string;
    active: ListActiveFilter;
    category: string | null;
    stock_status: StockStatus | null;
    low_stock: boolean;
    page: number;
    page_size: number;
  };
}>();

const page = usePage();
const role = computed(
  () => sessionUser(page.props as Record<string, unknown>)?.role,
);
const canManage = computed(() => canManageMaterials(role.value));

const editingMaterial = ref<MaterialTableRow | null>(null);
const formOpen = ref(false);
const statusTarget = ref<MaterialTableRow | null>(null);

const {
  search,
  active,
  extra,
  loading,
  updateSearch,
  updateActive,
  updateExtra,
  updatePage,
  updateFilters,
  resetFilters,
  ensurePage,
} = useListNavigation("/bahan", () => ({
  search: props.filters.search,
  active: props.filters.active,
  page: props.filters.page,
  page_size: props.filters.page_size,
}), {
  extraFilters: () => ({
    category: props.filters.category ?? ALL,
    stock_status: props.filters.stock_status ?? ALL,
    low_stock: props.filters.low_stock ? 1 : 0,
  }),
  extraDefaults: {
    category: ALL,
    stock_status: ALL,
    low_stock: 0,
  },
});

const summary = computed(() => props.materials.summary);
const items = computed(() => props.materials.items as MaterialTableRow[]);
const restockCount = computed(
  () => summary.value.out_of_stock + summary.value.below_minimum,
);
const range = computed(() =>
  pageRange(
    props.materials.page,
    props.materials.page_size,
    props.materials.items.length,
  ),
);
const lowStockActive = computed(() => extra.value.low_stock === 1);
const hasFilter = computed(
  () =>
    search.value.trim().length > 0 ||
    extra.value.category !== ALL ||
    extra.value.stock_status !== ALL ||
    lowStockActive.value ||
    active.value !== "aktif",
);

function openCreate() {
  editingMaterial.value = null;
  formOpen.value = true;
}

function openEdit(material: MaterialTableRow) {
  editingMaterial.value = material;
  formOpen.value = true;
}

function closeForm() {
  formOpen.value = false;
  editingMaterial.value = null;
}

function openStatus(material: MaterialTableRow) {
  statusTarget.value = material;
}

function closeStatus() {
  statusTarget.value = null;
}

watch(
  () => props.materials.total_pages,
  (totalPages) => ensurePage(totalPages),
);

function handleCategory(value: string | undefined) {
  updateExtra("category", value ?? ALL);
}

function handleStockStatus(value: string | undefined) {
  updateExtra(
    "stock_status",
    (value ?? ALL) as StockStatus | typeof ALL,
  );
}

function handleLowStock(value: string | undefined) {
  updateExtra("low_stock", value === "restock" ? 1 : 0);
}

function handleActive(value: string | undefined) {
  updateActive((value ?? "aktif") as ListActiveFilter);
}

function showLowStock() {
  updateFilters({
    search: "",
    active: "aktif",
    extra: {
      category: ALL,
      stock_status: ALL,
      low_stock: 1,
    },
  });
}
</script>

<template>
  <PageHeader
    title="Bahan & Aksesoris"
    subtitle="Kelola stok kain, benang, kancing, dan aksesoris produksi."
  >
    <template v-if="canManage" #actions>
      <Button @click="openCreate">
        <Icon :path="mdiPlus" :size="18" />
        Tambah Bahan
      </Button>
    </template>
  </PageHeader>

  <MaterialSummaryCards :summary="summary" />

  <LowStockBanner :count="restockCount" @show="showLowStock" />

  <section class="table-card materials-panel">
    <div class="table-toolbar">
      <SearchInput
        :model-value="search"
        placeholder="Cari SKU, nama, atau kategori..."
        aria-label="Cari bahan"
        wrapper-class-name="table-search"
        @update:model-value="updateSearch"
      />

      <div class="table-toolbar-actions">
        <Select
          :model-value="extra.category as string"
          @update:model-value="handleCategory"
        >
          <SelectTrigger
            class="table-filter"
            aria-label="Filter kategori"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent align="end">
            <SelectItem :value="ALL">Semua kategori</SelectItem>
            <SelectItem
              v-for="category in summary.categories"
              :key="category"
              :value="category"
            >
              {{ category }}
            </SelectItem>
          </SelectContent>
        </Select>

        <Select
          :model-value="extra.stock_status as string"
          @update:model-value="handleStockStatus"
        >
          <SelectTrigger
            class="table-filter"
            aria-label="Filter status stok"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent align="end">
            <SelectItem :value="ALL">Semua status stok</SelectItem>
            <SelectItem
              v-for="option in STOCK_STATUS_OPTIONS"
              :key="option.value"
              :value="option.value"
            >
              {{ option.label }}
            </SelectItem>
          </SelectContent>
        </Select>

        <Select
          :model-value="lowStockActive ? 'restock' : ALL"
          @update:model-value="handleLowStock"
        >
          <SelectTrigger
            class="table-filter"
            aria-label="Filter kebutuhan restock"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent align="end">
            <SelectItem :value="ALL">Semua kondisi</SelectItem>
            <SelectItem value="restock">Perlu restock</SelectItem>
          </SelectContent>
        </Select>

        <Select
          :model-value="active"
          @update:model-value="handleActive"
        >
          <SelectTrigger
            class="table-filter"
            aria-label="Filter status bahan"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent align="end">
            <SelectItem value="aktif">Bahan aktif</SelectItem>
            <SelectItem value="nonaktif">Bahan nonaktif</SelectItem>
            <SelectItem value="semua">Semua bahan</SelectItem>
          </SelectContent>
        </Select>

        <Button
          v-if="hasFilter"
          type="button"
          variant="ghost"
          size="sm"
          @click="resetFilters"
        >
          Reset filter
        </Button>
      </div>
    </div>

    <TableSkeleton v-if="loading" :rows="props.materials.page_size" />

    <template v-else-if="items.length > 0">
      <MaterialTable
        :materials="items"
        :role="role"
        @edit="openEdit"
        @toggle-active="openStatus"
      />

      <div class="table-footer">
        <span>
          Menampilkan {{ range.from }}–{{ range.to }} dari
          {{ props.materials.total }} bahan
        </span>
        <Pagination
          :page="props.materials.page"
          :total-pages="props.materials.total_pages"
          @page-change="updatePage"
        />
      </div>
    </template>

    <EmptyState
      v-else
      :icon="hasFilter ? mdiAlertCircleOutline : mdiLayersOutline"
      :title="
        hasFilter ? 'Bahan tidak ditemukan' : 'Belum ada bahan terdaftar'
      "
      :description="
        hasFilter
          ? 'Coba ubah kata kunci atau filter yang dipakai.'
          : 'Tambahkan bahan dan aksesoris agar stok produksi dapat dipantau.'
      "
    >
      <template #action>
        <Button
          v-if="hasFilter"
          variant="secondary"
          size="sm"
          @click="resetFilters"
        >
          Reset filter
        </Button>
        <Button v-else-if="canManage" size="sm" @click="openCreate">
          <Icon :path="mdiPlus" :size="16" />
          Tambah Bahan
        </Button>
      </template>
    </EmptyState>
  </section>

  <MaterialFormDialog
    v-if="formOpen"
    v-model="formOpen"
    :material="editingMaterial"
    :categories="summary.categories"
    @saved="closeForm"
  />

  <DeactivateMaterialDialog
    v-if="statusTarget"
    :model-value="true"
    :material="statusTarget"
    @update:model-value="(open) => !open && closeStatus()"
    @saved="closeStatus"
  />
</template>
