<script setup lang="ts">
import { useSlots, type VNode } from "vue";
import { cn } from "@/lib/cn";

withDefaults(
  defineProps<{
    prefix?: VNode | string;
    suffix?: VNode | string;
    prefixClassName?: string;
    suffixClassName?: string;
    invalid?: boolean;
    disabled?: boolean;
    readOnly?: boolean;
    showSuffix?: boolean;
  }>(),
  {
    invalid: false,
    disabled: false,
    readOnly: false,
    showSuffix: true,
  },
);

const slots = useSlots();
</script>

<template>
  <div
    :class="cn('ds-control')"
    :data-invalid="invalid || undefined"
    :data-disabled="disabled || undefined"
    :data-readonly="readOnly || undefined"
  >
    <span
      v-if="prefix || slots.prefix"
      :class="cn('ds-control-prefix', prefixClassName)"
    >
      <slot name="prefix">{{ prefix }}</slot>
    </span>
    <slot />
    <span
      v-if="(suffix || slots.suffix) && showSuffix"
      :class="cn('ds-control-suffix', suffixClassName)"
    >
      <slot name="suffix">{{ suffix }}</slot>
    </span>
  </div>
</template>
