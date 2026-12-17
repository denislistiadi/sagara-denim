<script setup lang="ts">
import { TabsRoot } from "reka-ui";

const model = defineModel<string>();

withDefaults(
  defineProps<{ defaultValue?: string; orientation?: "horizontal" | "vertical" }>(),
  { orientation: "horizontal" },
);
</script>

<template>
  <TabsRoot v-model="model" :default-value="defaultValue" :orientation="orientation">
    <slot />
  </TabsRoot>
</template>
