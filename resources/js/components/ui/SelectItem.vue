<script setup lang="ts">
import { mdiCheck } from "@mdi/js";
import {
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
} from "reka-ui";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";

withDefaults(
  defineProps<{ value: string; disabled?: boolean }>(),
  { disabled: false },
);
</script>

<template>
  <SelectItem
    :class="cn('ds-select-item')"
    :value="value"
    :disabled="disabled"
  >
    <SelectItemText>
      <slot />
    </SelectItemText>
    <SelectItemIndicator class="ds-select-indicator">
      <Icon :path="mdiCheck" :size="16" />
    </SelectItemIndicator>
  </SelectItem>
</template>
