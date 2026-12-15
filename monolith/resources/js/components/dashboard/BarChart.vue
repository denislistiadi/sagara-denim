<script setup lang="ts">
import { computed } from "vue";
import type { OutputPoint } from "@/components/dashboard/types";
import { formatNumber } from "@/lib/format";

const props = withDefaults(
  defineProps<{
    data: readonly OutputPoint[];
    title?: string;
  }>(),
  { title: "Output produksi harian" },
);

const maxValue = computed(() => {
  const peak = Math.max(...props.data.map((item) => item.value), 1);
  return Math.ceil(peak / 60) * 60;
});

const ticks = computed(() =>
  Array.from({ length: 5 }, (_, index) =>
    Math.round((maxValue.value / 4) * (4 - index)),
  ),
);

function barHeight(value: number): string {
  return `${Math.max(4, (value / maxValue.value) * 100)}%`;
}
</script>

<template>
  <div class="bar-chart" role="img" :aria-label="title">
    <div class="bar-chart-axis" aria-hidden="true">
      <span v-for="tick in ticks" :key="tick">{{ tick }}</span>
    </div>

    <div class="bar-chart-body">
      <div class="bar-chart-plot">
        <div class="bar-chart-grid" aria-hidden="true">
          <span
            v-for="tick in ticks"
            :key="tick"
            class="bar-chart-grid-line"
          />
        </div>

        <div class="bar-chart-bars">
          <div
            v-for="item in data"
            :key="item.day"
            class="bar-chart-slot"
          >
            <div
              class="bar-chart-bar"
              :style="{ height: barHeight(item.value) }"
            >
              <span class="bar-chart-tooltip">
                {{ formatNumber(item.value) }} pcs
              </span>
            </div>
            <span class="sr-only">
              {{ item.day }}: {{ formatNumber(item.value) }} pcs
            </span>
          </div>
        </div>
      </div>

      <div class="bar-chart-xaxis" aria-hidden="true">
        <span v-for="item in data" :key="item.day">{{ item.day }}</span>
      </div>
    </div>
  </div>
</template>
