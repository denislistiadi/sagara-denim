<script lang="ts">
export type BadgeTone =
  | "neutral"
  | "orange"
  | "green"
  | "blue"
  | "purple"
  | "amber"
  | "red";
</script>

<script setup lang="ts">
import { computed } from "vue";
import { cn } from "@/lib/cn";

const props = withDefaults(
  defineProps<{ tone?: BadgeTone; dot?: boolean }>(),
  { tone: "neutral", dot: false },
);

const classes = computed(() => cn("ds-badge", `ds-badge-${props.tone}`));
</script>

<template>
  <span :class="classes">
    <span v-if="dot" class="ds-badge-dot" aria-hidden="true" />
    <slot />
  </span>
</template>
