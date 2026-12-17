<script setup lang="ts">
import { computed } from "vue";
import { initials } from "@/lib/format";

const props = withDefaults(
  defineProps<{
    name: string;
    size?: "sm" | "md" | "lg";
    tone?: "dark" | "orange" | "light";
  }>(),
  { size: "md", tone: "dark" },
);

const classes = computed(() => [
  "ds-avatar",
  `ds-avatar-${props.size}`,
  `ds-avatar-${props.tone}`,
]);

const label = computed(() => initials(props.name));
</script>

<template>
  <span :class="classes" :aria-label="name" :title="name">{{ label }}</span>
</template>
