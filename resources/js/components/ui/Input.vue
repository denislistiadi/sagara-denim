<script setup lang="ts">
import { computed, ref, watch } from "vue";
import ControlShell from "@/components/ui/ControlShell.vue";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    modelValue?: string | number;
    defaultValue?: string | number;
    prefix?: string;
    suffix?: string;
    wrapperClassName?: string;
    invalid?: boolean;
    disabled?: boolean;
  }>(),
  {
    invalid: false,
    disabled: false,
  },
);

const emit = defineEmits<{
  "update:modelValue": [value: string];
}>();

const internalValue = ref<string | number | undefined>(props.defaultValue);

watch(
  () => props.defaultValue,
  (value) => {
    if (props.modelValue === undefined) {
      internalValue.value = value;
    }
  },
);

const currentValue = computed(() =>
  props.modelValue !== undefined ? props.modelValue : internalValue.value,
);

const shellClass = computed(() => cn("ds-input-shell", props.wrapperClassName));

function handleInput(event: Event) {
  const value = (event.target as HTMLInputElement).value;

  if (props.modelValue === undefined) {
    internalValue.value = value;
  }

  emit("update:modelValue", value);
}
</script>

<template>
  <ControlShell
    :class="shellClass"
    :prefix="prefix"
    :suffix="suffix"
    :invalid="invalid"
    :disabled="disabled"
  >
    <template v-if="$slots.prefix" #prefix>
      <slot name="prefix" />
    </template>
    <template v-if="$slots.suffix" #suffix>
      <slot name="suffix" />
    </template>
    <input
      v-bind="$attrs"
      :class="cn('ds-input ds-control-input')"
      :value="currentValue"
      :aria-invalid="invalid || undefined"
      :disabled="disabled"
      @input="handleInput"
    />
  </ControlShell>
</template>
