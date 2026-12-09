<script setup lang="ts">
import { TooltipRoot } from "reka-ui";

withDefaults(defineProps<{ delayDuration?: number }>(), {
  delayDuration: 180,
});
</script>

<template>
  <TooltipRoot :delay-duration="delayDuration">
    <slot />
  </TooltipRoot>
</template>
