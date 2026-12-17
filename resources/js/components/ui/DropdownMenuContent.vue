<script setup lang="ts">
import { useAttrs } from "vue";
import { DropdownMenuContent, DropdownMenuPortal } from "reka-ui";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

withDefaults(
  defineProps<{
    sideOffset?: number;
    align?: "start" | "center" | "end";
  }>(),
  { sideOffset: 6, align: "center" },
);

const attrs = useAttrs();
</script>

<template>
  <DropdownMenuPortal>
    <DropdownMenuContent
      :class="cn('ds-dropdown-content', attrs.class as string | undefined)"
      :side-offset="sideOffset"
      :align="align"
    >
      <slot />
    </DropdownMenuContent>
  </DropdownMenuPortal>
</template>
