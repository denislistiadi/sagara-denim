<script setup lang="ts">
import {
  mdiArchiveOutline,
  mdiDotsHorizontal,
  mdiEyeOutline,
  mdiPencilOutline,
} from "@mdi/js";
import { Link, router } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import Avatar from "@/components/ui/Avatar.vue";
import DropdownMenu from "@/components/ui/DropdownMenu.vue";
import DropdownMenuContent from "@/components/ui/DropdownMenuContent.vue";
import DropdownMenuItem from "@/components/ui/DropdownMenuItem.vue";
import DropdownMenuSeparator from "@/components/ui/DropdownMenuSeparator.vue";
import DropdownMenuTrigger from "@/components/ui/DropdownMenuTrigger.vue";
import PriorityBadge from "@/components/ui/PriorityBadge.vue";
import Progress from "@/components/ui/Progress.vue";
import StatusBadge from "@/components/ui/StatusBadge.vue";
import { formatDate, formatNumber } from "@/lib/format";
import { progressTone } from "@/lib/orders";
import { canArchiveOrder, canEditOrder } from "@/lib/workflow";
import type { ProductionOrderListItem, UserRole } from "@/types";

defineProps<{
  orders: ProductionOrderListItem[];
  role?: UserRole;
}>();

const emit = defineEmits<{
  edit: [order: ProductionOrderListItem];
  archive: [order: ProductionOrderListItem];
}>();

function openDetail(id: string) {
  router.visit(`/perintah-produksi/${id}`);
}
</script>

<template>
  <div class="table-scroll">
    <table class="ds-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Model</th>
          <th>Pelanggan</th>
          <th>Jumlah</th>
          <th>Status</th>
          <th>Progress</th>
          <th>Deadline</th>
          <th>PIC</th>
          <th scope="col" aria-label="Aksi" />
        </tr>
      </thead>
      <tbody>
        <tr v-for="order in orders" :key="order.id">
          <td>
            <span class="code-badge">{{ order.code }}</span>
          </td>
          <td>
            <Link
              :href="`/perintah-produksi/${order.id}`"
              class="table-primary table-primary-link"
            >
              {{ order.model_summary }}
            </Link>
            <div class="table-secondary table-secondary-inline">
              <span>{{ order.item_count }} model</span>
              <PriorityBadge :priority="order.priority" />
            </div>
          </td>
          <td>
            <div class="table-primary table-primary-muted">
              {{ order.customer?.name ?? "Stok internal" }}
            </div>
            <div v-if="order.customer" class="table-secondary">
              {{ order.customer.code }}
            </div>
          </td>
          <td>
            <span class="table-number">
              {{ formatNumber(order.total_quantity) }}
            </span>
            <span class="table-unit">pcs</span>
          </td>
          <td>
            <StatusBadge :status="order.status" />
          </td>
          <td>
            <div class="table-progress">
              <Progress
                :value="order.progress"
                :tone="progressTone(order.progress)"
                :label="`Progress ${order.code}`"
              />
              <span>{{ order.progress }}%</span>
            </div>
          </td>
          <td>
            <span class="table-date">
              {{ order.deadline ? formatDate(order.deadline, true) : "—" }}
            </span>
          </td>
          <td>
            <span v-if="order.pic" class="table-pic">
              <Avatar :name="order.pic.name" size="sm" tone="light" />
              {{ order.pic.name }}
            </span>
            <span v-else class="table-muted">Belum ditentukan</span>
          </td>
          <td>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <button
                  type="button"
                  class="table-action-btn"
                  :aria-label="`Aksi untuk ${order.code}`"
                >
                  <Icon :path="mdiDotsHorizontal" :size="19" />
                </button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem @select="openDetail(order.id)">
                  <Icon :path="mdiEyeOutline" :size="17" />
                  Lihat detail
                </DropdownMenuItem>

                <DropdownMenuItem
                  v-if="canEditOrder(order, role)"
                  @select="emit('edit', order)"
                >
                  <Icon :path="mdiPencilOutline" :size="17" />
                  Ubah perintah
                </DropdownMenuItem>

                <template v-if="canArchiveOrder(order, role)">
                  <DropdownMenuSeparator />
                  <DropdownMenuItem danger @select="emit('archive', order)">
                    <Icon :path="mdiArchiveOutline" :size="17" />
                    Arsipkan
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
