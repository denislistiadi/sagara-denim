<script setup lang="ts">
import PriorityBadge from "@/components/ui/PriorityBadge.vue";
import Progress from "@/components/ui/Progress.vue";
import StatusBadge from "@/components/ui/StatusBadge.vue";
import { formatDate, formatDateTime, formatNumber } from "@/lib/format";
import type { ProductionOrderDetail } from "@/types";

defineProps<{ order: ProductionOrderDetail }>();
</script>

<template>
  <section class="order-summary-card">
    <div class="order-summary-head">
      <div>
        <h2>{{ order.model_summary }}</h2>
        <p>{{ order.item_count }} model · {{ formatNumber(order.total_quantity) }} pcs</p>
      </div>
      <div class="order-summary-badges">
        <StatusBadge :status="order.status" />
        <PriorityBadge :priority="order.priority" />
      </div>
    </div>

    <dl class="order-summary-grid">
      <div>
        <dt>Pelanggan</dt>
        <dd>{{ order.customer?.name ?? "Stok internal" }}</dd>
      </div>
      <div>
        <dt>PIC Produksi</dt>
        <dd>{{ order.pic?.name ?? "Belum ditentukan" }}</dd>
      </div>
      <div>
        <dt>Deadline</dt>
        <dd>
          {{ order.deadline ? formatDate(order.deadline, true) : "Tanpa deadline" }}
        </dd>
      </div>
      <div>
        <dt>Total Quantity</dt>
        <dd>{{ formatNumber(order.total_quantity) }} pcs</dd>
      </div>
      <div class="order-summary-progress">
        <dt>Progress Tahap</dt>
        <dd>
          <Progress
            :value="order.progress"
            :tone="order.progress >= 100 ? 'green' : 'orange'"
            :label="`Progress ${order.code}`"
          />
          <span>{{ order.progress }}%</span>
        </dd>
      </div>
      <div>
        <dt>Terakhir diperbarui</dt>
        <dd>{{ formatDateTime(order.updated_at) }}</dd>
      </div>
    </dl>

    <div v-if="order.notes" class="order-summary-notes">
      <h3>Catatan</h3>
      <p>{{ order.notes }}</p>
    </div>
  </section>
</template>
