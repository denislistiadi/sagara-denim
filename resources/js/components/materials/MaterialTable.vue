<script setup lang="ts">
import {
  mdiDotsHorizontal,
  mdiEyeOutline,
  mdiPencilOutline,
  mdiPlusCircleOutline,
  mdiPowerPlugOffOutline,
  mdiPowerPlugOutline,
} from "@mdi/js";
import { Link, router } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import Badge from "@/components/ui/Badge.vue";
import DropdownMenu from "@/components/ui/DropdownMenu.vue";
import DropdownMenuContent from "@/components/ui/DropdownMenuContent.vue";
import DropdownMenuItem from "@/components/ui/DropdownMenuItem.vue";
import DropdownMenuSeparator from "@/components/ui/DropdownMenuSeparator.vue";
import DropdownMenuTrigger from "@/components/ui/DropdownMenuTrigger.vue";
import { formatDateTime, formatQuantity } from "@/lib/format";
import { STOCK_STATUS_LABELS } from "@/lib/labels";
import {
  canManageMaterials,
  canRecordStock,
  stockStatusTone,
} from "@/lib/materials";
import type { MaterialSummary, UserRole } from "@/types";

type MaterialTableRow = MaterialSummary & { movement_count?: number };

const props = defineProps<{
  materials: MaterialTableRow[];
  role?: UserRole;
}>();

const emit = defineEmits<{
  edit: [material: MaterialTableRow];
  toggleActive: [material: MaterialTableRow];
}>();

const manage = canManageMaterials(props.role);
const record = canRecordStock(props.role);

function openDetail(id: string) {
  router.visit(`/bahan/${id}`);
}
</script>

<template>
  <div class="table-scroll">
    <table class="ds-table material-table">
      <thead>
        <tr>
          <th>SKU</th>
          <th>Nama &amp; Kategori</th>
          <th>Stok</th>
          <th>Minimum</th>
          <th>Status</th>
          <th>Diperbarui</th>
          <th scope="col" aria-label="Aksi" />
        </tr>
      </thead>
      <tbody>
        <tr v-for="material in materials" :key="material.id">
          <td>
            <span class="code-badge">{{ material.sku }}</span>
          </td>
          <td>
            <Link
              :href="`/bahan/${material.id}`"
              class="table-primary table-primary-link"
            >
              {{ material.name }}
            </Link>
            <div class="table-secondary">{{ material.category }}</div>
          </td>
          <td>
            <span class="table-number material-stock-value">
              {{ formatQuantity(material.stock_qty) }}
            </span>
            <span class="table-unit">{{ material.unit }}</span>
          </td>
          <td>
            <span class="table-number">
              {{ formatQuantity(material.minimum_stock) }}
            </span>
            <span class="table-unit">{{ material.unit }}</span>
          </td>
          <td>
            <div class="material-status-stack">
              <Badge :tone="stockStatusTone(material.status)" dot>
                {{ STOCK_STATUS_LABELS[material.status] }}
              </Badge>
              <Badge v-if="!material.is_active" tone="neutral">Nonaktif</Badge>
            </div>
          </td>
          <td>
            <span class="table-date">
              {{ formatDateTime(material.updated_at) }}
            </span>
          </td>
          <td>
            <Link
              v-if="role === 'qc'"
              :href="`/bahan/${material.id}`"
              class="table-detail-link"
            >
              Lihat detail
            </Link>
            <DropdownMenu v-else>
              <DropdownMenuTrigger as-child>
                <button
                  type="button"
                  class="table-action-btn"
                  :aria-label="`Aksi untuk ${material.sku}`"
                >
                  <Icon :path="mdiDotsHorizontal" :size="19" />
                </button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem @select="openDetail(material.id)">
                  <Icon :path="mdiEyeOutline" :size="17" />
                  Lihat detail
                </DropdownMenuItem>

                <DropdownMenuItem
                  v-if="manage"
                  @select="emit('edit', material)"
                >
                  <Icon :path="mdiPencilOutline" :size="17" />
                  Ubah bahan
                </DropdownMenuItem>

                <DropdownMenuItem
                  v-if="record && material.is_active"
                  @select="openDetail(material.id)"
                >
                  <Icon :path="mdiPlusCircleOutline" :size="17" />
                  Catat stok
                </DropdownMenuItem>

                <template v-if="manage">
                  <DropdownMenuSeparator />
                  <DropdownMenuItem
                    :danger="material.is_active"
                    @select="emit('toggleActive', material)"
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
                  </DropdownMenuItem>
                </template>
              </DropdownMenuContent>
            </DropdownMenu>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
