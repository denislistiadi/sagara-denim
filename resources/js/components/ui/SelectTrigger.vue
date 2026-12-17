<script setup lang="ts">
import { mdiChevronDown } from "@mdi/js";
import { SelectIcon, SelectTrigger } from "reka-ui";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";

withDefaults(
  defineProps<{
    invalid?: boolean;
    prefix?: string;
    suffix?: string;
    disabled?: boolean;
    id?: string;
  }>(),
  { invalid: false, disabled: false },
);
</script>

<template>
  <SelectTrigger
    :class="cn('ds-control ds-select-trigger')"
    :aria-invalid="invalid || undefined"
    :data-invalid="invalid || undefined"
    :disabled="disabled"
    :id="id"
  >
    <span v-if="prefix" class="ds-control-prefix">{{ prefix }}</span>
    <span class="ds-control-value ds-select-value">
      <slot />
    </span>
    <span v-if="suffix" class="ds-control-suffix">{{ suffix }}</span>
    <SelectIcon as-child>
      <Icon :path="mdiChevronDown" :size="18" class="ds-select-chevron" />
    </SelectIcon>
  </SelectTrigger>
</template>
