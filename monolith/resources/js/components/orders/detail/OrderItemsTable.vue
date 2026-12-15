<script setup lang="ts">
import { formatNumber } from "@/lib/format";
import type { ProductionOrderItem } from "@/types";

defineProps<{ items: ProductionOrderItem[] }>();
</script>

<template>
  <section class="order-panel">
    <div class="order-panel-head">
      <div>
        <h2>Item Model</h2>
        <p>Rincian model dan jumlah di dalam perintah ini.</p>
      </div>
    </div>
    <div class="table-scroll">
      <table class="ds-table order-item-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Model</th>
            <th>Ukuran</th>
            <th>Warna</th>
            <th>Jumlah</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in items" :key="item.id">
            <td>
              <span class="code-badge">{{ item.product.code }}</span>
            </td>
            <td>
              <span class="table-primary">{{ item.product.name }}</span>
            </td>
            <td>{{ item.product.size ?? "—" }}</td>
            <td>{{ item.product.color ?? "—" }}</td>
            <td>
              <span class="table-number">{{ formatNumber(item.quantity) }}</span>
              <span class="table-unit">pcs</span>
            </td>
            <td>{{ item.notes ?? "—" }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
