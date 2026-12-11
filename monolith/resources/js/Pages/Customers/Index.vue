<script setup lang="ts">
import {
  mdiAccountGroupOutline,
  mdiAlertCircleOutline,
  mdiPlus,
} from "@mdi/js";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import CatalogDeactivateDialog from "@/components/catalog/CatalogDeactivateDialog.vue";
import CustomerFormDialog from "@/components/catalog/CustomerFormDialog.vue";
import CustomerTable from "@/components/catalog/CustomerTable.vue";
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
import type { CatalogActiveFilter, CustomerRecord } from "@/types";

interface PaginatedCustomers {
  items: CustomerRecord[];
  total: number;
  page: number;
  page_size: number;
  total_pages: number;
}

const props = defineProps<{
  customers: PaginatedCustomers;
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
} = useListNavigation("/pelanggan", () => props.filters);

const range = computed(() =>
  pageRange(
    props.customers.page,
    props.customers.page_size,
    props.customers.items.length,
  ),
);
const hasFilter = computed(
  () => search.value.trim().length > 0 || active.value !== "aktif",
);

const formOpen = ref(false);
const editingCustomer = ref<CustomerRecord | null>(null);
const statusTarget = ref<CustomerRecord | null>(null);
const statusError = ref<string | null>(null);

const statusForm = useForm({ is_active: true });

watch(
  () => props.customers.total_pages,
  (totalPages) => ensurePage(totalPages),
);

function openCreate() {
  editingCustomer.value = null;
  formOpen.value = true;
}

function openEdit(customer: CustomerRecord) {
  editingCustomer.value = customer;
  formOpen.value = true;
}

function handleSaved() {
  formOpen.value = false;
  editingCustomer.value = null;
}

function openStatusDialog(customer: CustomerRecord) {
  statusError.value = null;
  statusForm.clearErrors();
  statusForm.reset();
  statusTarget.value = customer;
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
      statusError.value =
        errors.is_active ?? "Status pelanggan gagal diubah.";
    },
  };

  if (target.is_active) {
    statusForm.delete(`/pelanggan/${target.id}`, options);
    return;
  }

  statusForm.transform(() => ({ is_active: true }));
  statusForm.patch(`/pelanggan/${target.id}`, options);
}
</script>

<template>
  <Head title="Pelanggan" />

  <AppShell>
    <PageHeader
      title="Pelanggan"
      subtitle="Kelola data pelanggan yang dapat dipakai pada perintah produksi."
    >
      <template v-if="canManage" #actions>
        <Button @click="openCreate">
          <Icon :path="mdiPlus" :size="18" />
          Tambah Pelanggan
        </Button>
      </template>
    </PageHeader>

    <section class="table-card materials-panel">
      <div class="table-toolbar">
        <SearchInput
          :model-value="search"
          placeholder="Cari kode atau nama pelanggan..."
          aria-label="Cari pelanggan"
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
              aria-label="Filter status pelanggan"
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent align="end">
              <SelectItem value="aktif">Pelanggan aktif</SelectItem>
              <SelectItem value="nonaktif">Pelanggan nonaktif</SelectItem>
              <SelectItem value="semua">Semua pelanggan</SelectItem>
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

      <template v-else-if="customers.items.length > 0">
        <CustomerTable
          :customers="customers.items"
          :can-manage="canManage"
          @edit="openEdit"
          @toggle-active="openStatusDialog"
        />

        <div class="table-footer">
          <span>
            Menampilkan {{ range.from }}–{{ range.to }} dari
            {{ customers.total }} pelanggan
          </span>
          <Pagination
            :page="customers.page"
            :total-pages="customers.total_pages"
            @page-change="updatePage"
          />
        </div>
      </template>

      <EmptyState
        v-else
        :icon="hasFilter ? mdiAlertCircleOutline : mdiAccountGroupOutline"
        :title="
          hasFilter ? 'Pelanggan tidak ditemukan' : 'Belum ada pelanggan terdaftar'
        "
        :description="
          hasFilter
            ? 'Coba ubah kata kunci atau filter yang dipakai.'
            : 'Tambahkan pelanggan agar perintah produksi dapat dicatat atas namanya.'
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
            Tambah Pelanggan
          </Button>
        </template>
      </EmptyState>
    </section>

    <CustomerFormDialog
      v-if="formOpen"
      v-model="formOpen"
      :customer="editingCustomer"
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
          ? 'Nonaktifkan pelanggan?'
          : 'Aktifkan pelanggan kembali?'
      "
      :description="
        statusTarget.is_active
          ? `${statusTarget.code} tidak akan muncul di pilihan order baru. Seluruh riwayat order dan datanya tetap tersimpan.`
          : `${statusTarget.code} akan muncul kembali di pilihan order baru.`
      "
      :confirm-label="statusTarget.is_active ? 'Nonaktifkan' : 'Aktifkan'"
      @update:model-value="closeStatusDialog"
      @confirm="handleToggleStatus"
    />
  </AppShell>
</template>
