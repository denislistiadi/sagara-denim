<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiPlus,
  mdiTshirtCrewOutline,
} from "@mdi/js";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import CatalogDeactivateDialog from "@/components/catalog/CatalogDeactivateDialog.vue";
import ProductFormDialog from "@/components/catalog/ProductFormDialog.vue";
import ProductTable from "@/components/catalog/ProductTable.vue";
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
import { pageRange } from "@/lib/pagination";
import { useListNavigation, type ListFilterState } from "@/lib/useListNavigation";
import type { CatalogActiveFilter, ProductRecord } from "@/types";

interface PaginatedProducts {
  items: ProductRecord[];
  total: number;
  page: number;
  page_size: number;
  total_pages: number;
}

const props = defineProps<{
  products: PaginatedProducts;
  filters: ListFilterState;
}>();

const page = usePage();
const canManage = computed(() => {
  const auth = (page.props as { auth?: { user?: { role: string } | null } })
    .auth;

  return auth?.user?.role === "admin";
});

const {
  search,
  active,
  loading,
  updateSearch,
  updateActive,
  updatePage,
  resetFilters,
  ensurePage,
} = useListNavigation("/produk", () => props.filters);

const range = computed(() =>
  pageRange(
    props.products.page,
    props.products.page_size,
    props.products.items.length,
  ),
);
const hasFilter = computed(
  () => search.value.trim().length > 0 || active.value !== "aktif",
);

const formOpen = ref(false);
const editingProduct = ref<ProductRecord | null>(null);
const statusTarget = ref<ProductRecord | null>(null);
const statusError = ref<string | null>(null);

const statusForm = useForm({ is_active: true });

watch(
  () => props.products.total_pages,
  (totalPages) => ensurePage(totalPages),
);

function openCreate() {
  editingProduct.value = null;
  formOpen.value = true;
}

function openEdit(product: ProductRecord) {
  editingProduct.value = product;
  formOpen.value = true;
}

function handleSaved() {
  formOpen.value = false;
  editingProduct.value = null;
}

function openStatusDialog(product: ProductRecord) {
  statusError.value = null;
  statusForm.clearErrors();
  statusForm.reset();
  statusTarget.value = product;
}

function closeStatusDialog() {
  if (statusForm.processing) {
    return;
  }

  statusTarget.value = null;
}

function handleToggleStatus() {
  const target = statusTarget.value;

  if (!target) {
    return;
  }

  statusError.value = null;

  const options = {
    preserveScroll: true,
    onSuccess: () => {
      statusTarget.value = null;
    },
    onError: (errors: Record<string, string>) => {
      statusError.value = errors.is_active ?? "Status produk gagal diubah.";
    },
  };

  if (target.is_active) {
    statusForm.delete(`/produk/${target.id}`, options);
    return;
  }

  statusForm.transform(() => ({ is_active: true }));
  statusForm.patch(`/produk/${target.id}`, options);
}
</script>

<template>
  <Head title="Produk" />

  <AppShell>
    <PageHeader
      title="Produk"
      subtitle="Kelola model produk yang dapat dipakai pada item perintah produksi."
    >
      <template v-if="canManage" #actions>
        <Button @click="openCreate">
          <Icon :path="mdiPlus" :size="18" />
          Tambah Produk
        </Button>
      </template>
    </PageHeader>

    <section class="table-card materials-panel">
      <div class="table-toolbar">
        <SearchInput
          :model-value="search"
          placeholder="Cari kode atau nama produk..."
          aria-label="Cari produk"
          wrapper-class-name="table-search"
          @update:model-value="updateSearch"
        />

        <div class="table-toolbar-actions">
          <Select
            :model-value="active"
            @update:model-value="
              (value) => updateActive(value as CatalogActiveFilter)
            "
          >
            <SelectTrigger
              class="table-filter"
              aria-label="Filter status produk"
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent align="end">
              <SelectItem value="aktif">Produk aktif</SelectItem>
              <SelectItem value="nonaktif">Produk nonaktif</SelectItem>
              <SelectItem value="semua">Semua produk</SelectItem>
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

      <TableSkeleton v-if="loading" :rows="10" />

      <template v-else-if="products.items.length > 0">
        <ProductTable
          :products="products.items"
          :can-manage="canManage"
          @edit="openEdit"
          @toggle-active="openStatusDialog"
        />

        <div class="table-footer">
          <span>
            Menampilkan {{ range.from }}–{{ range.to }} dari
            {{ products.total }} produk
          </span>
          <Pagination
            :page="products.page"
            :total-pages="products.total_pages"
            @page-change="updatePage"
          />
        </div>
      </template>

      <EmptyState
        v-else
        :icon="hasFilter ? mdiAlertCircleOutline : mdiTshirtCrewOutline"
        :title="
          hasFilter ? 'Produk tidak ditemukan' : 'Belum ada produk terdaftar'
        "
        :description="
          hasFilter
            ? 'Coba ubah kata kunci atau filter yang dipakai.'
            : 'Tambahkan model produk agar item perintah produksi dapat dicatat.'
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
            Tambah Produk
          </Button>
        </template>
      </EmptyState>
    </section>

    <ProductFormDialog
      v-if="formOpen"
      v-model="formOpen"
      :product="editingProduct"
      @saved="handleSaved"
    />

    <CatalogDeactivateDialog
      v-if="statusTarget"
      :model-value="true"
      :activating="!statusTarget.is_active"
      :pending="statusForm.processing"
      :error="statusError"
      :title="
        statusTarget.is_active
          ? 'Nonaktifkan produk?'
          : 'Aktifkan produk kembali?'
      "
      :description="
        statusTarget.is_active
          ? `${statusTarget.code} tidak akan muncul di pilihan item baru. Seluruh riwayat order dan datanya tetap tersimpan.`
          : `${statusTarget.code} akan muncul kembali di pilihan item baru.`
      "
      :confirm-label="statusTarget.is_active ? 'Nonaktifkan' : 'Aktifkan'"
      @update:model-value="closeStatusDialog"
      @confirm="handleToggleStatus"
    />
  </AppShell>
</template>
