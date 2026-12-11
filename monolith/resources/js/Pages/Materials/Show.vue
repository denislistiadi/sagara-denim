<script setup lang="ts">
import {
  mdiArrowLeft,
  mdiPencilOutline,
  mdiPowerPlugOffOutline,
  mdiPowerPlugOutline,
} from "@mdi/js";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Icon from "@/components/Icon.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import DeactivateMaterialDialog from "@/components/materials/DeactivateMaterialDialog.vue";
import MaterialFormDialog from "@/components/materials/MaterialFormDialog.vue";
import StockHero from "@/components/materials/StockHero.vue";
import StockMovementDialog from "@/components/materials/StockMovementDialog.vue";
import StockMovementHistory from "@/components/materials/StockMovementHistory.vue";
import Button from "@/components/ui/Button.vue";
import { sessionUser } from "@/lib/auth";
import { formatDateTime, formatQuantity } from "@/lib/format";
import { canManageMaterials } from "@/lib/materials";
import type {
  MaterialDetail,
  StockMovementListResponse,
  StockMovementType,
} from "@/types";

const props = defineProps<{
  material: MaterialDetail;
  movements: StockMovementListResponse;
  filters: {
    movement_type: StockMovementType | null;
    page: number;
    page_size: number;
  };
}>();

const page = usePage();
const role = computed(
  () => sessionUser(page.props as Record<string, unknown>)?.role,
);
const canManage = computed(() => canManageMaterials(role.value));

const formOpen = ref(false);
const statusOpen = ref(false);
const movementType = ref<StockMovementType | null>(null);

function closeStatus() {
  statusOpen.value = false;
}
</script>

<template>
  <Head title="Detail Bahan" />

  <AppShell>
    <Link href="/bahan" class="back-link">
      <Icon :path="mdiArrowLeft" :size="16" />
      Kembali ke Bahan &amp; Aksesoris
    </Link>

    <PageHeader
      :title="material.name"
      :subtitle="`${material.sku} · ${material.category}`"
    >
      <template v-if="canManage" #actions>
        <div class="material-detail-actions">
          <Button variant="secondary" @click="formOpen = true">
            <Icon :path="mdiPencilOutline" :size="17" />
            Ubah Bahan
          </Button>
          <Button
            :variant="material.is_active ? 'danger' : 'primary'"
            @click="statusOpen = true"
          >
            <Icon
              :path="
                material.is_active
                  ? mdiPowerPlugOffOutline
                  : mdiPowerPlugOutline
              "
              :size="17"
            />
            {{ material.is_active ? "Nonaktifkan" : "Aktifkan" }}
          </Button>
        </div>
      </template>
    </PageHeader>

    <section
      v-if="!material.is_active"
      class="material-inactive-banner"
      role="status"
    >
      <span class="material-inactive-icon" aria-hidden="true">
        <Icon :path="mdiPowerPlugOffOutline" :size="22" />
      </span>
      <div class="material-inactive-copy">
        <strong>Bahan ini nonaktif</strong>
        <p>
          Saldo {{ formatQuantity(material.stock_qty) }} {{ material.unit }} dan
          seluruh riwayatnya tetap tersimpan, tetapi bahan tidak dapat menerima
          mutasi stok baru.
          <template v-if="canManage">
            Aktifkan kembali untuk melanjutkan pencatatan stok.
          </template>
        </p>
      </div>
    </section>

    <StockHero
      :material="material"
      :role="role"
      @open-movement="movementType = $event"
    />

    <section class="material-info-card">
      <div class="material-panel-head">
        <div>
          <h2>Informasi Master</h2>
          <p>Data referensi bahan yang dipakai di seluruh modul produksi.</p>
        </div>
      </div>
      <dl class="material-info-grid">
        <div>
          <dt>SKU</dt>
          <dd>
            <span class="code-badge">{{ material.sku }}</span>
          </dd>
        </div>
        <div>
          <dt>Kategori</dt>
          <dd>{{ material.category }}</dd>
        </div>
        <div>
          <dt>Satuan</dt>
          <dd>{{ material.unit }}</dd>
        </div>
        <div>
          <dt>Tanggal dibuat</dt>
          <dd>{{ formatDateTime(material.created_at) }}</dd>
        </div>
      </dl>
    </section>

    <StockMovementHistory
      :material-id="material.id"
      :unit="material.unit"
      :movements="movements"
      :filters="filters"
    />

    <MaterialFormDialog
      v-if="formOpen"
      v-model="formOpen"
      :material="material"
      :categories="[material.category]"
      @saved="formOpen = false"
    />

    <DeactivateMaterialDialog
      v-if="statusOpen"
      v-model="statusOpen"
      :material="material"
      @saved="closeStatus"
    />

    <StockMovementDialog
      v-if="movementType"
      :material="material"
      :initial-type="movementType"
      :role="role"
      @saved="movementType = null"
      @close="movementType = null"
    />
  </AppShell>
</template>
