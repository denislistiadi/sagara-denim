<script setup lang="ts">
import { computed } from "vue";
import { DropdownMenuItem } from "reka-ui";
import { cn } from "@/lib/cn";

const props = withDefaults(
  defineProps<{ danger?: boolean; disabled?: boolean }>(),
  { danger: false, disabled: false },
);

const classes = computed(() =>
  cn("ds-dropdown-item", props.danger && "ds-dropdown-item-danger"),
);
</script>

<template>
  <DropdownMenuItem :class="classes" :disabled="disabled">
    <slot />
  </DropdownMenuItem>
</template>
