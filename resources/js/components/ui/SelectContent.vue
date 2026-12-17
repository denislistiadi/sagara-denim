<script setup lang="ts">
import { useAttrs } from "vue";
import { SelectContent, SelectPortal, SelectViewport } from "reka-ui";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();

withDefaults(
  defineProps<{
    sideOffset?: number;
    align?: "start" | "center" | "end";
  }>(),
  { sideOffset: 6, align: "center" },
);
</script>

<template>
  <SelectPortal>
    <SelectContent
      position="popper"
      :side-offset="sideOffset"
      :align="align"
      :class="cn('ds-select-content', attrs.class as string | undefined)"
      data-ds-overlay=""
    >
      <SelectViewport class="ds-select-viewport">
        <slot />
      </SelectViewport>
    </SelectContent>
  </SelectPortal>
</template>
