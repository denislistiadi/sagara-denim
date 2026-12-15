<script setup lang="ts">
import { mdiTrendingDown, mdiTrendingUp } from "@mdi/js";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import type { KpiCardItem } from "@/components/dashboard/types";
import { cn } from "@/lib/cn";

const props = defineProps<{ item: KpiCardItem }>();

const trendIcon = computed(() =>
  props.item.trendDirection === "down" ? mdiTrendingDown : mdiTrendingUp,
);
</script>

<template>
  <article class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-label">{{ item.label }}</span>
      <span :class="cn('kpi-icon-box', `kpi-icon-${item.tone}`)">
        <Icon :path="item.icon" :size="18" />
      </span>
    </div>

    <div class="kpi-value">
      {{ item.value }}
      <span
        v-if="item.unit"
        :class="cn('kpi-unit', item.unit === '%' && 'kpi-unit-tight')"
      >
        {{ item.unit }}
      </span>
    </div>

    <div class="kpi-footer">
      <span class="kpi-subtext">{{ item.subtext }}</span>
      <span v-if="item.trend" class="kpi-trend">
        <Icon :path="trendIcon" :size="14" />
        {{ item.trend }}
      </span>
    </div>
  </article>
</template>
