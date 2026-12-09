<script setup lang="ts">
import { SelectRoot } from "reka-ui";

const model = defineModel<string>();

withDefaults(
  defineProps<{
    defaultValue?: string;
    disabled?: boolean;
    name?: string;
    required?: boolean;
  }>(),
  { disabled: false, required: false },
);
</script>

<template>
  <SelectRoot
    v-model="model"
    :default-value="defaultValue"
    :disabled="disabled"
    :name="name"
    :required="required"
  >
    <slot />
  </SelectRoot>
</template>
