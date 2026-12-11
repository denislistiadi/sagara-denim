<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiLayersOutline,
  mdiTagMultipleOutline,
  mdiTrendingDown,
} from "@mdi/js";
import Icon from "@/components/Icon.vue";
import type { MaterialInventorySummary } from "@/types";

defineProps<{ summary: MaterialInventorySummary }>();

const cards = [
  {
    label: "Bahan Aktif",
    hint: "Terdaftar dan dapat dimutasi",
    icon: mdiLayersOutline,
    tone: "blue",
    unit: "bahan",
    key: "total_active",
  },
  {
    label: "Stok Habis",
    hint: "Saldo nol, perlu restock",
    icon: mdiAlertCircleOutline,
    tone: "red",
    unit: "bahan",
    key: "out_of_stock",
  },
  {
    label: "Di Bawah Minimum",
    hint: "Kritis atau menipis",
    icon: mdiTrendingDown,
    tone: "amber",
    unit: "bahan",
    key: "below_minimum",
  },
  {
    label: "Kategori",
    hint: "Kain, benang, aksesoris, dan lainnya",
    icon: mdiTagMultipleOutline,
    tone: "purple",
    unit: "kategori",
    key: "categories",
  },
] as const;
</script>

<template>
  <div class="materials-summary-grid">
    <article
      v-for="card in cards"
      :key="card.label"
      :class="`material-summary-card material-summary-${card.tone}`"
    >
      <span class="material-summary-icon" aria-hidden="true">
        <Icon :path="card.icon" :size="20" />
      </span>
      <div class="material-summary-copy">
        <span class="material-summary-label">{{ card.label }}</span>
        <strong class="material-summary-value">
          {{
            card.key === "categories"
              ? summary.categories.length
              : summary[card.key]
          }}
          <span class="material-summary-unit">{{ card.unit }}</span>
        </strong>
        <span class="material-summary-hint">{{ card.hint }}</span>
      </div>
    </article>
  </div>
</template>
