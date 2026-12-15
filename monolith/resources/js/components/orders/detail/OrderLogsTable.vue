<script setup lang="ts">
import { formatDate, formatNumber } from "@/lib/format";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import type { ProductionLogEntry } from "@/types";

defineProps<{ logs: ProductionLogEntry[] }>();
</script>

<template>
  <section class="order-panel">
    <div class="order-panel-head">
      <div>
        <h2>Log Produksi</h2>
        <p>
          Output, reject, dan scrap per tahap, langsung tampil setelah
          disimpan.
        </p>
      </div>
    </div>
    <div v-if="logs.length > 0" class="table-scroll">
      <table class="ds-table order-log-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Tahap</th>
            <th>Output</th>
            <th>Reject</th>
            <th>Scrap</th>
            <th>Oleh</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="log in logs" :key="log.id">
            <td>
              <span class="table-date">
                {{ formatDate(log.log_date, true) }}
              </span>
            </td>
            <td>{{ ORDER_STATUS_LABELS[log.stage] }}</td>
            <td>
              <span class="table-number">
                {{ formatNumber(log.output_qty) }}
              </span>
              <span class="table-unit">pcs</span>
            </td>
            <td>
              {{ formatNumber(log.reject_qty) }}
              <span class="table-unit">pcs</span>
            </td>
            <td>
              {{ formatNumber(log.scrap_qty) }}
              <span class="table-unit">pcs</span>
            </td>
            <td>{{ log.created_by?.name ?? "Sistem" }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-else class="order-empty-note">
      Belum ada log produksi untuk perintah ini.
    </p>
  </section>
</template>
