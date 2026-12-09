<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    modelValue?: string;
    defaultValue?: string;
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

const internalValue = ref<string | undefined>(props.defaultValue);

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

function handleInput(event: Event) {
  const value = (event.target as HTMLTextAreaElement).value;

  if (props.modelValue === undefined) {
    internalValue.value = value;
  }

  emit("update:modelValue", value);
}
</script>

<template>
  <textarea
    v-bind="$attrs"
    :class="cn('ds-textarea')"
    :value="currentValue"
    :aria-invalid="invalid || undefined"
    :disabled="disabled"
    @input="handleInput"
  />
</template>
