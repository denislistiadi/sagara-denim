<script setup lang="ts">
import { computed } from "vue";
import type { RejectPoint } from "@/components/dashboard/types";
import { formatNumber, formatPercent } from "@/lib/format";

const props = defineProps<{ data: readonly RejectPoint[] }>();

const total = computed(() =>
  props.data.reduce((sum, item) => sum + item.value, 0),
);

const segments = computed(() => {
  let offset = 0;

  return props.data.map((item) => {
    const percent = total.value > 0 ? (item.value / total.value) * 100 : 0;
    const segment = {
      ...item,
      percent,
      offset,
    };

    offset += percent;

    return segment;
  });
});
</script>

<template>
  <div class="donut-layout">
    <div class="donut-chart-wrapper">
      <svg
        viewBox="0 0 42 42"
        class="donut-svg"
        role="img"
        :aria-label="`Komposisi reject, total ${total} pcs`"
      >
        <circle
          cx="21"
          cy="21"
          r="15.9155"
          fill="none"
          stroke="#F3F4F6"
          stroke-width="6"
        />
        <circle
          v-for="item in segments"
          :key="item.label"
          cx="21"
          cy="21"
          r="15.9155"
          fill="none"
          :stroke="item.color"
          stroke-width="6"
          :pathLength="100"
          :stroke-dasharray="`${item.percent} ${100 - item.percent}`"
          :stroke-dashoffset="-item.offset"
          class="donut-segment"
        />
      </svg>
      <div class="donut-center">
        <span class="donut-center-value">{{ formatNumber(total) }}</span>
        <span class="donut-center-subtext">pcs reject</span>
      </div>
    </div>

    <div class="donut-legend">
      <div
        v-for="item in segments"
        :key="item.label"
        class="donut-legend-item"
      >
        <span
          class="donut-legend-dot"
          :style="{ backgroundColor: item.color }"
          aria-hidden="true"
        />
        <span class="donut-legend-name">{{ item.label }}</span>
        <span class="donut-legend-value">{{ formatNumber(item.value) }}</span>
        <span class="donut-legend-percent">
          {{ formatPercent(item.percent, 0) }}
        </span>
      </div>
    </div>
  </div>
</template>
