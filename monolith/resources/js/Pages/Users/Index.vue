<script setup lang="ts">
import {
  mdiAccountCogOutline,
  mdiAlertCircleOutline,
  mdiPlus,
  mdiShieldAccountOutline,
} from "@mdi/js";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import CatalogDeactivateDialog from "@/components/catalog/CatalogDeactivateDialog.vue";
import ResetPasswordDialog from "@/components/users/ResetPasswordDialog.vue";
import UserFormDialog from "@/components/users/UserFormDialog.vue";
import UserTable from "@/components/users/UserTable.vue";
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
import type { UserActiveFilter, UserRecord } from "@/types";

interface PaginatedUsers {
  items: UserRecord[];
  total: number;
  page: number;
  page_size: number;
  total_pages: number;
}

const props = defineProps<{
  users: PaginatedUsers;
  filters: ListFilterState;
}>();

const page = usePage();
const authUser = computed(() => {
  const auth = (page.props as { auth?: { user?: { id: string; role: string } | null } })
    .auth;

  return auth?.user ?? null;
});
const canManage = computed(() => authUser.value?.role === "admin");
const currentUserId = computed(() => authUser.value?.id);
const pageSubtitle = computed(() =>
  canManage.value
    ? "Kelola akses, peran, dan kata sandi pengguna aplikasi."
    : "Kelola akses dan peran pengguna aplikasi.",
);

const {
  search,
  active,
  loading,
  updateSearch,
  updateActive,
  updatePage,
  resetFilters,
  ensurePage,
} = useListNavigation("/pengguna", () => props.filters);

const range = computed(() =>
  pageRange(props.users.page, props.users.page_size, props.users.items.length),
);
const hasFilter = computed(
  () => search.value.trim().length > 0 || active.value !== "aktif",
);

const formOpen = ref(false);
const editingUser = ref<UserRecord | null>(null);
const resetTarget = ref<UserRecord | null>(null);
const statusTarget = ref<UserRecord | null>(null);
const statusError = ref<string | null>(null);

const statusForm = useForm({ is_active: true });

watch(
  () => props.users.total_pages,
  (totalPages) => ensurePage(totalPages),
);

function openCreate() {
  editingUser.value = null;
  formOpen.value = true;
}

function openEdit(user: UserRecord) {
  editingUser.value = user;
  formOpen.value = true;
}

function handleSaved() {
  formOpen.value = false;
  editingUser.value = null;
}

function openStatusDialog(user: UserRecord) {
  statusError.value = null;
  statusForm.clearErrors();
  statusForm.reset();
  statusTarget.value = user;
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
        errors.is_active ?? "Status pengguna gagal diubah.";
    },
  };

  if (target.is_active) {
    statusForm.delete(`/pengguna/${target.id}`, options);
    return;
  }

  statusForm.transform(() => ({ is_active: true }));
  statusForm.patch(`/pengguna/${target.id}`, options);
}
</script>

<template>
  <Head title="Pengguna" />

  <AppShell>
    <PageHeader
      title="Pengguna"
      :subtitle="pageSubtitle"
    >
      <template v-if="canManage" #actions>
        <Button @click="openCreate">
          <Icon :path="mdiPlus" :size="18" />
          Tambah Pengguna
        </Button>
      </template>
    </PageHeader>

    <EmptyState
      v-if="!canManage"
      :icon="mdiShieldAccountOutline"
      title="Akses terbatas"
      description="Halaman pengguna hanya dapat diakses oleh admin produksi."
    />

    <template v-else>
      <section class="table-card materials-panel">
        <div class="table-toolbar">
          <SearchInput
            :model-value="search"
            placeholder="Cari nama atau email pengguna..."
            aria-label="Cari pengguna"
            wrapper-class-name="table-search"
            @update:model-value="updateSearch"
          />

          <div class="table-toolbar-actions">
            <Select
              :model-value="active"
              @update:model-value="
                (value) => updateActive(value as UserActiveFilter)
              "
            >
              <SelectTrigger
                class="table-filter"
                aria-label="Filter status pengguna"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent align="end">
                <SelectItem value="aktif">Pengguna aktif</SelectItem>
                <SelectItem value="nonaktif">Pengguna nonaktif</SelectItem>
                <SelectItem value="semua">Semua pengguna</SelectItem>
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

        <template v-else-if="users.items.length > 0">
          <UserTable
            :users="users.items"
            :current-user-id="currentUserId"
            @edit="openEdit"
            @reset-password="resetTarget = $event"
            @toggle-active="openStatusDialog"
          />

          <div class="table-footer">
            <span>
              Menampilkan {{ range.from }}–{{ range.to }} dari
              {{ users.total }} pengguna
            </span>
            <Pagination
              :page="users.page"
              :total-pages="users.total_pages"
              @page-change="updatePage"
            />
          </div>
        </template>

        <EmptyState
          v-else
          :icon="hasFilter ? mdiAlertCircleOutline : mdiAccountCogOutline"
          :title="
            hasFilter ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna lain'
          "
          :description="
            hasFilter
              ? 'Coba ubah kata kunci atau filter yang dipakai.'
              : 'Tambahkan akun operator atau QC agar pekerjaan produksi dapat dibagi.'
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
            <Button v-else size="sm" @click="openCreate">
              <Icon :path="mdiPlus" :size="16" />
              Tambah Pengguna
            </Button>
          </template>
        </EmptyState>
      </section>

      <UserFormDialog
        v-if="formOpen"
        v-model="formOpen"
        :user="editingUser"
        :current-user-id="currentUserId"
        @saved="handleSaved"
      />

      <ResetPasswordDialog
        v-if="resetTarget"
        :model-value="true"
        :user="resetTarget"
        :is-self="resetTarget.id === currentUserId"
        @update:model-value="resetTarget = null"
        @completed="resetTarget = null"
      />

      <CatalogDeactivateDialog
        v-if="statusTarget"
        :model-value="true"
        :activating="!statusTarget.is_active"
        :pending="statusForm.processing"
        :error="statusError"
        :title="
          statusTarget.is_active
            ? 'Nonaktifkan pengguna?'
            : 'Aktifkan pengguna kembali?'
        "
        :description="
          statusTarget.is_active
            ? `${statusTarget.name} tidak akan dapat masuk ke aplikasi dan seluruh sesinya dicabut. Data akun tetap tersimpan.`
            : `${statusTarget.name} akan dapat masuk kembali ke aplikasi.`
        "
        :confirm-label="statusTarget.is_active ? 'Nonaktifkan' : 'Aktifkan'"
        @update:model-value="closeStatusDialog"
        @confirm="handleToggleStatus"
      />
    </template>
  </AppShell>
</template>
