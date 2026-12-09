<script setup lang="ts">
import { mdiClose } from "@mdi/js";
import { PopoverTrigger } from "reka-ui";
import Icon from "@/components/Icon.vue";
import ControlShell from "@/components/ui/ControlShell.vue";
import { cn } from "@/lib/cn";

withDefaults(
  defineProps<{
    label: string;
    placeholder: string;
    hasValue: boolean;
    disabled: boolean;
    invalid: boolean;
    open: boolean;
    clearable: boolean;
    clearLabel: string;
    id?: string;
    ariaLabel?: string;
  }>(),
  { disabled: false, invalid: false, open: false, clearable: true },
);

const emit = defineEmits<{ clear: [event: MouseEvent] }>();
</script>

<template>
  <ControlShell
    :class="cn('ds-datepicker-control')"
    :show-suffix="clearable && hasValue"
    :invalid="invalid"
    :disabled="disabled"
    :data-state="open ? 'open' : undefined"
  >
    <template #prefix>
      <slot name="prefix" />
    </template>
    <template #suffix>
      <button
        type="button"
        class="ds-control-clear"
        :disabled="disabled"
        :aria-label="clearLabel"
        @click="emit('clear', $event)"
      >
        <Icon :path="mdiClose" :size="15" />
      </button>
    </template>

    <PopoverTrigger as-child>
      <button
        :id="id"
        type="button"
        class="ds-datepicker-trigger"
        :aria-label="ariaLabel"
        aria-haspopup="dialog"
        :aria-expanded="open"
        :disabled="disabled"
      >
        <span
          :class="cn('ds-control-value', !hasValue && 'ds-control-placeholder')"
        >
          {{ hasValue ? label : placeholder }}
        </span>
      </button>
    </PopoverTrigger>
  </ControlShell>
</template>
