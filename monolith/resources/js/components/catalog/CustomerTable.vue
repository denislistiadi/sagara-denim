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
import type { CustomerRecord } from "@/types";

defineProps<{
  customers: CustomerRecord[];
  canManage: boolean;
}>();

const emit = defineEmits<{
  edit: [customer: CustomerRecord];
  toggleActive: [customer: CustomerRecord];
}>();
</script>

<template>
  <div class="table-scroll">
    <table class="ds-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama &amp; Kontak</th>
          <th>Email</th>
          <th>Alamat</th>
          <th>Status</th>
          <th>Diperbarui</th>
          <th v-if="canManage" scope="col" aria-label="Aksi" />
        </tr>
      </thead>
      <tbody>
        <tr v-for="customer in customers" :key="customer.id">
          <td>
            <span class="code-badge">{{ customer.code }}</span>
          </td>
          <td>
            <span class="table-primary">{{ customer.name }}</span>
            <div class="table-secondary">
              {{ customer.phone || "Telepon belum diisi" }}
            </div>
          </td>
          <td>
            <span class="table-secondary">{{ customer.email || "—" }}</span>
          </td>
          <td>
            <span class="table-secondary" :title="customer.address ?? ''">
              {{ customer.address || "—" }}
            </span>
          </td>
          <td>
            <Badge :tone="customer.is_active ? 'green' : 'neutral'" dot>
              {{ customer.is_active ? "Aktif" : "Nonaktif" }}
            </Badge>
          </td>
          <td>
            <span class="table-date">
              {{ formatDateTime(customer.updated_at) }}
            </span>
          </td>
          <td v-if="canManage">
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <button
                  type="button"
                  class="table-action-btn"
                  :aria-label="`Aksi untuk ${customer.code}`"
                >
                  <Icon :path="mdiDotsHorizontal" :size="19" />
                </button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem @select="emit('edit', customer)">
                  <Icon :path="mdiPencilOutline" :size="17" />
                  Ubah pelanggan
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                  :danger="customer.is_active"
                  @select="emit('toggleActive', customer)"
                >
                  <Icon
                    :path="
                      customer.is_active
                        ? mdiPowerPlugOffOutline
                        : mdiPowerPlugOutline
                    "
                    :size="17"
                  />
                  {{ customer.is_active ? "Nonaktifkan" : "Aktifkan" }}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
