<script setup lang="ts">
import { mdiArrowRight } from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import type { StockItem } from "@/components/dashboard/types";
import Badge, { type BadgeTone } from "@/components/ui/Badge.vue";
import Progress from "@/components/ui/Progress.vue";
import SectionCard from "@/components/ui/SectionCard.vue";

defineProps<{ items: readonly StockItem[] }>();

const STOCK_TONE: Record<StockItem["status"], BadgeTone> = {
  Habis: "red",
  Kritis: "red",
  Menipis: "amber",
  Aman: "green",
};

const STOCK_PROGRESS_TONE = {
  Habis: "red",
  Kritis: "red",
  Menipis: "amber",
  Aman: "green",
} as const;
</script>

<template>
  <SectionCard
    class="dashboard-panel"
    title="Stok Kritis"
    subtitle="Bahan di bawah batas aman"
  >
    <template #action>
      <Link href="/bahan" class="section-link">
        Lihat stok
        <Icon :path="mdiArrowRight" :size="15" />
      </Link>
    </template>

    <p v-if="items.length === 0" class="dashboard-panel-empty">
      Semua bahan aktif berada pada stok aman.
    </p>
    <div v-else class="stock-list">
      <div v-for="item in items" :key="item.name" class="stock-item">
        <div class="stock-head">
          <div>
            <span class="stock-name">{{ item.name }}</span>
            <span class="stock-detail">{{ item.detail }}</span>
          </div>
          <div class="stock-value">
            <strong>{{ item.stock }}</strong>
            <Badge :tone="STOCK_TONE[item.status]">{{ item.status }}</Badge>
          </div>
        </div>
        <Progress
          :value="item.percent"
          :tone="STOCK_PROGRESS_TONE[item.status]"
          :label="`${item.name}: ${item.stock}`"
          class="stock-progress"
        />
      </div>
    </div>
  </SectionCard>
</template>
