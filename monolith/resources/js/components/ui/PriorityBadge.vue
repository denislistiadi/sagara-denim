<script setup lang="ts">
import Badge, { type BadgeTone } from "@/components/ui/Badge.vue";
import { PRIORITY_LABELS } from "@/lib/labels";
import type { Priority } from "@/types";

const props = defineProps<{ priority: Priority }>();

const PRIORITY_TONE: Record<Priority, BadgeTone> = {
  tinggi: "red",
  normal: "blue",
  rendah: "neutral",
};

const tone = PRIORITY_TONE[props.priority];
const label = PRIORITY_LABELS[props.priority];
</script>

<template>
  <Badge :tone="tone">{{ label }}</Badge>
</template>
