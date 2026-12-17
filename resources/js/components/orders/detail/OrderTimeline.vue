<script setup lang="ts">
import { formatDateTime } from "@/lib/format";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import type { OrderStatusHistoryEntry } from "@/types";

defineProps<{ history: OrderStatusHistoryEntry[] }>();
</script>

<template>
  <section class="order-panel">
    <div class="order-panel-head">
      <div>
        <h2>Timeline Status</h2>
        <p>Riwayat perubahan status, alasan, dan waktu setiap tahap.</p>
      </div>
    </div>
    <ol class="order-timeline">
      <li
        v-for="entry in history"
        :key="entry.id"
        class="order-timeline-item"
      >
        <span class="order-timeline-dot" aria-hidden="true" />
        <div class="order-timeline-content">
          <div class="order-timeline-title">
            <template v-if="entry.from_status">
              {{ ORDER_STATUS_LABELS[entry.from_status] }}
              <span aria-hidden="true"> → </span>
            </template>
            <template v-else>Dibuat sebagai </template>
            <strong>{{ ORDER_STATUS_LABELS[entry.to_status] }}</strong>
          </div>
          <div class="order-timeline-meta">
            {{ entry.changed_by?.name ?? "Sistem" }} ·
            {{ formatDateTime(entry.created_at) }}
          </div>
          <p v-if="entry.notes" class="order-timeline-notes">
            {{ entry.notes }}
          </p>
        </div>
      </li>
    </ol>
  </section>
</template>
