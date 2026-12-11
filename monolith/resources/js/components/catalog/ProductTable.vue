<script setup lang="ts">
import {
  mdiDotsHorizontal,
  mdiPencilOutline,
  mdiPowerPlugOffOutline,
  mdiPowerPlugOutline,
} from "@mdi/js";
import Icon from "@/components/Icon.vue";
import Badge from "@/components/ui/Badge.vue";
import DropdownMenu from "@/components/ui/DropdownMenu.vue";
import DropdownMenuContent from "@/components/ui/DropdownMenuContent.vue";
import DropdownMenuItem from "@/components/ui/DropdownMenuItem.vue";
import DropdownMenuSeparator from "@/components/ui/DropdownMenuSeparator.vue";
import DropdownMenuTrigger from "@/components/ui/DropdownMenuTrigger.vue";
import { formatDateTime } from "@/lib/format";
import type { ProductRecord } from "@/types";

defineProps<{
  products: ProductRecord[];
  canManage: boolean;
}>();

const emit = defineEmits<{
  edit: [product: ProductRecord];
  toggleActive: [product: ProductRecord];
}>();

function variantLabel(product: ProductRecord): string {
  const parts = [
    product.size ? `Ukuran ${product.size}` : null,
    product.color,
  ].filter((part): part is string => Boolean(part));

  return parts.length > 0 ? parts.join(" · ") : "Tanpa varian";
}
</script>

<template>
  <div class="table-scroll">
    <table class="ds-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama &amp; Varian</th>
          <th>Deskripsi</th>
          <th>Status</th>
          <th>Diperbarui</th>
          <th v-if="canManage" scope="col" aria-label="Aksi" />
        </tr>
      </thead>
      <tbody>
        <tr v-for="product in products" :key="product.id">
          <td>
            <span class="code-badge">{{ product.code }}</span>
          </td>
          <td>
            <span class="table-primary">{{ product.name }}</span>
            <div class="table-secondary">{{ variantLabel(product) }}</div>
          </td>
          <td>
            <span class="table-secondary" :title="product.description ?? ''">
              {{ product.description || "—" }}
            </span>
          </td>
          <td>
            <Badge :tone="product.is_active ? 'green' : 'neutral'" dot>
              {{ product.is_active ? "Aktif" : "Nonaktif" }}
            </Badge>
          </td>
          <td>
            <span class="table-date">
              {{ formatDateTime(product.updated_at) }}
            </span>
          </td>
          <td v-if="canManage">
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <button
                  type="button"
                  class="table-action-btn"
                  :aria-label="`Aksi untuk ${product.code}`"
                >
                  <Icon :path="mdiDotsHorizontal" :size="19" />
                </button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem @select="emit('edit', product)">
                  <Icon :path="mdiPencilOutline" :size="17" />
                  Ubah produk
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                  :danger="product.is_active"
                  @select="emit('toggleActive', product)"
                >
                  <Icon
                    :path="
                      product.is_active
                        ? mdiPowerPlugOffOutline
                        : mdiPowerPlugOutline
                    "
                    :size="17"
                  />
                  {{ product.is_active ? "Nonaktifkan" : "Aktifkan" }}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
