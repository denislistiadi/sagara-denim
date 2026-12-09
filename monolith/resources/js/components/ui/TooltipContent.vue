<script setup lang="ts">
import { useAttrs } from "vue";
import { TooltipContent, TooltipPortal } from "reka-ui";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();

withDefaults(
  defineProps<{
    side?: "top" | "right" | "bottom" | "left";
    sideOffset?: number;
  }>(),
  { sideOffset: 6 },
);
</script>

<template>
  <TooltipPortal>
    <TooltipContent
      :class="cn('ds-tooltip-content', attrs.class as string | undefined)"
      :side="side"
      :side-offset="sideOffset"
    >
      <slot />
    </TooltipContent>
  </TooltipPortal>
</template>
