<script setup lang="ts">
import { computed } from "vue";
import { TabsContent } from "reka-ui";
import { cn } from "@/lib/cn";

const props = defineProps<{ value: string; forceMount?: boolean }>();
const classes = computed(() => cn("ds-tabs-content"));
</script>

<template>
  <TabsContent :class="classes" :value="value" :force-mount="forceMount">
    <slot />
  </TabsContent>
</template>
