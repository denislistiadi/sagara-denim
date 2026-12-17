<script setup lang="ts">
import { computed } from "vue";
import { cn } from "@/lib/cn";

type ProgressTone = "orange" | "green" | "blue" | "purple" | "amber" | "red";

const props = withDefaults(
  defineProps<{
    value: number;
    barClassName?: string;
    tone?: ProgressTone;
    label?: string;
  }>(),
  { tone: "orange" },
);

const safeValue = computed(() => Math.min(100, Math.max(0, props.value)));
</script>

<template>
  <div
    :class="cn('ds-progress')"
    role="progressbar"
    :aria-valuemin="0"
    :aria-valuemax="100"
    :aria-valuenow="safeValue"
    :aria-label="label"
  >
    <div
      :class="cn('ds-progress-bar', `ds-progress-${tone}`, barClassName)"
      :style="{ width: `${safeValue}%` }"
    />
  </div>
</template>
