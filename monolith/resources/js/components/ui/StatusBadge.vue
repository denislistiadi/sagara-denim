<script setup lang="ts">
import Badge, { type BadgeTone } from "@/components/ui/Badge.vue";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import type { OrderStatus } from "@/types";

const props = defineProps<{ status: OrderStatus }>();

const STATUS_TONE: Record<OrderStatus, BadgeTone> = {
  menunggu: "neutral",
  cutting: "blue",
  jahit: "orange",
  finishing: "purple",
  qc: "amber",
  selesai: "green",
  dibatalkan: "red",
};

const tone = STATUS_TONE[props.status];
const label = ORDER_STATUS_LABELS[props.status];
</script>

<template>
  <Badge :tone="tone" dot>{{ label }}</Badge>
</template>
