<script setup lang="ts">
import { mdiPlus } from "@mdi/js";
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import ArchiveOrderDialog from "@/components/orders/ArchiveOrderDialog.vue";
import OrderFormDialog from "@/components/orders/OrderFormDialog.vue";
import OrderListToolbar from "@/components/orders/OrderListToolbar.vue";
import OrderTable from "@/components/orders/OrderTable.vue";
import Button from "@/components/ui/Button.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import Pagination from "@/components/ui/Pagination.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import { sessionUser } from "@/lib/auth";
import { useOrderOptions } from "@/lib/composables/useOrderOptions";
import {
  ALL,
  canWriteOrders,
  fetchProductionOrderDetail,
  firstFormError,
} from "@/lib/orders";
import { pageRange } from "@/lib/pagination";
import { useToast } from "@/lib/toast";
import { useListNavigation } from "@/lib/useListNavigation";
import type {
  OrderStatus,
  Priority,
  ProductionOrderDetail,
  ProductionOrderListFilters,
  ProductionOrderListItem,
  ProductionOrderListResponse,
} from "@/types";

const PAGE_SIZE = 6;

const props = defineProps<{
  orders: ProductionOrderListResponse;
  filters: ProductionOrderListFilters;
}>();

const page = usePage();
const { toast } = useToast();
const { customers, products, users } = useOrderOptions();

const role = computed(
  () => sessionUser(page.props as Record<string, unknown>)?.role,
);
const currentUser = computed(() =>
  sessionUser(page.props as Record<string, unknown>),
);
const canWrite = computed(() => canWriteOrders(role.value));

const formOpen = ref(false);
const editingOrder = ref<ProductionOrderDetail | null>(null);
const archiveTarget = ref<ProductionOrderListItem | null>(null);
const archiveForm = useForm({ redirect_to: "" });

const {
  search,
  extra,
  loading,
  updateSearch,
  updateExtra,
  updatePage,
  updateFilters,
  resetFilters,
} = useListNavigation<
  { status: OrderStatus | typeof ALL; priority: Priority | typeof ALL }
>("/perintah-produksi", () => ({
  search: props.filters.search,
  active: "aktif",
  page: props.filters.page,
  page_size: props.filters.page_size,
}), {
  includeActive: false,
  extraFilters: () => ({
    status: props.filters.status ?? ALL,
    priority: props.filters.priority ?? ALL,
  }),
  extraDefaults: {
    status: ALL,
    priority: ALL,
  },
});

const range = computed(() =>
  pageRange(props.orders.page, props.orders.page_size, props.orders.items.length),
);
const hasFilter = computed(
  () =>
    search.value.trim().length > 0 ||
    extra.value.status !== ALL ||
    extra.value.priority !== ALL,
);

watch(formOpen, (open) => {
  if (!open) {
    editingOrder.value = null;
  }
});

function handleStatusFilter(value: string) {
  updateExtra("status", value as OrderStatus | typeof ALL);
}

function handlePriorityFilter(value: string) {
  updateExtra("priority", value as Priority | typeof ALL);
}

function openCreate() {
  editingOrder.value = null;
  formOpen.value = true;
}

async function openEdit(order: ProductionOrderListItem) {
  try {
    editingOrder.value = await fetchProductionOrderDetail(order.id);
    formOpen.value = true;
  } catch (error) {
    toast({
      title: "Gagal membuka perintah",
      description:
        error instanceof Error
          ? error.message
          : "Detail perintah produksi gagal dimuat.",
      variant: "error",
    });
  }
}

function handleSaved(mode: "create" | "edit") {
  formOpen.value = false;
  editingOrder.value = null;

  if (mode === "create") {
    updateFilters({
      search: "",
      extra: { status: ALL, priority: ALL },
    });
  }
}

function archiveRedirectTarget(): string {
  const current = new URL(page.url, window.location.origin);

  if (props.orders.items.length === 1 && props.orders.page > 1) {
    current.searchParams.set("page", String(props.orders.page - 1));
  }

  return `${current.pathname}${current.search}`;
}

function handleArchive() {
  const target = archiveTarget.value;

  if (!target) {
    return;
  }

  archiveForm.redirect_to = archiveRedirectTarget();
  archiveForm.delete(`/perintah-produksi/${target.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      archiveTarget.value = null;
    },
    onError: (errors) => {
      toast({
        title: "Gagal mengarsipkan",
        description:
          firstFormError(errors) ?? "Perintah produksi gagal diarsipkan.",
        variant: "error",
      });
    },
  });
}
</script>

<template>
  <PageHeader
    title="Perintah Produksi"
    subtitle="Kelola perintah produksi celana jeans dari cutting sampai selesai."
  >
    <template v-if="canWrite" #actions>
      <Button @click="openCreate">
        <Icon :path="mdiPlus" :size="18" />
        Buat Perintah Produksi
      </Button>
    </template>
  </PageHeader>

  <section class="table-card">
    <OrderListToolbar
      :search="search"
      :status-filter="extra.status"
      :priority-filter="extra.priority"
      @update:search="updateSearch"
      @update:status-filter="handleStatusFilter"
      @update:priority-filter="handlePriorityFilter"
    />

    <TableSkeleton v-if="loading" :rows="PAGE_SIZE" />

    <template v-else-if="props.orders.items.length > 0">
      <OrderTable
        :orders="props.orders.items"
        :role="role"
        @edit="openEdit"
        @archive="archiveTarget = $event"
      />

      <div class="table-footer">
        <span>
          Menampilkan {{ range.from }}–{{ range.to }} dari
          {{ props.orders.total }} perintah
        </span>
        <Pagination
          :page="props.orders.page"
          :total-pages="props.orders.total_pages"
          @page-change="updatePage"
        />
      </div>
    </template>

    <EmptyState
      v-else
      :title="
        hasFilter
          ? 'Perintah produksi tidak ditemukan'
          : 'Belum ada perintah produksi'
      "
      :description="
        hasFilter
          ? 'Coba ubah kata kunci pencarian atau filter yang dipakai.'
          : 'Perintah produksi yang dibuat akan tampil di sini.'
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
        <Button v-else-if="canWrite" size="sm" @click="openCreate">
          <Icon :path="mdiPlus" :size="16" />
          Buat Perintah Produksi
        </Button>
      </template>
    </EmptyState>
  </section>

  <OrderFormDialog
    v-if="formOpen"
    v-model="formOpen"
    :order="editingOrder"
    :customers="customers"
    :products="products"
    :users="users"
    :current-user="currentUser"
    @saved="handleSaved"
  />

  <ArchiveOrderDialog
    v-if="archiveTarget"
    :model-value="true"
    :order="archiveTarget"
    :archiving="archiveForm.processing"
    @update:model-value="
      (open) => {
        if (!open && !archiveForm.processing) {
          archiveTarget = null;
        }
      }
    "
    @confirm="handleArchive"
  />
</template>
