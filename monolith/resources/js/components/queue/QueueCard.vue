<script setup lang="ts">
import {
  mdiAccountOutline,
  mdiAlertCircleOutline,
  mdiCalendarOutline,
} from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import PriorityBadge from "@/components/ui/PriorityBadge.vue";
import Progress from "@/components/ui/Progress.vue";
import { todayISO } from "@/lib/date";
import { formatDate, formatNumber } from "@/lib/format";
import { progressTone } from "@/lib/orders";
import type { ProductionOrderListItem } from "@/types";

defineProps<{ order: ProductionOrderListItem }>();
</script>

<template>
  <Link
    :href="`/perintah-produksi/${order.id}`"
    class="queue-card"
    :aria-label="`Buka ${order.code}, ${order.model_summary}`"
  >
    <div class="queue-card-head">
      <span class="code-badge">{{ order.code }}</span>
      <PriorityBadge :priority="order.priority" />
    </div>

    <div class="queue-card-model">{{ order.model_summary }}</div>
    <div class="queue-card-customer">
      {{ order.customer?.name ?? "Stok internal" }}
    </div>

    <div class="queue-card-metrics">
      <span>
        <strong>{{ formatNumber(order.total_quantity) }}</strong> pcs
      </span>
      <span>{{ order.item_count }} model</span>
    </div>

    <div class="queue-card-progress">
      <div class="queue-card-progress-label">
        <span>Progress tahap</span>
        <strong>{{ order.progress }}%</strong>
      </div>
      <Progress
        :value="order.progress"
        :tone="progressTone(order.progress)"
        :label="`Progress tahap ${order.code}`"
      />
    </div>

    <div class="queue-card-footer">
      <span
        :class="
          order.deadline && order.deadline < todayISO()
            ? 'queue-card-meta queue-card-overdue'
            : 'queue-card-meta'
        "
      >
        <Icon
          :path="
            order.deadline && order.deadline < todayISO()
              ? mdiAlertCircleOutline
              : mdiCalendarOutline
          "
          :size="15"
        />
        {{
          order.deadline
            ? `${order.deadline < todayISO() ? "Terlambat · " : ""}${formatDate(
                order.deadline,
                true,
              )}`
            : "Tanpa deadline"
        }}
      </span>

      <span v-if="order.pic" class="queue-card-meta">
        <Icon :path="mdiAccountOutline" :size="15" />
        {{ order.pic.name }}
      </span>
    </div>
  </Link>
</template>
