<script setup lang="ts">
import { computed } from "vue";
import { TabsTrigger } from "reka-ui";
import { cn } from "@/lib/cn";

const props = defineProps<{ value: string; disabled?: boolean }>();
const classes = computed(() => cn("ds-tabs-trigger"));
</script>

<template>
  <TabsTrigger :class="classes" :value="value" :disabled="disabled">
    <slot />
  </TabsTrigger>
</template>
