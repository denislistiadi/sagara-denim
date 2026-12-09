<script setup lang="ts">
import { mdiCheck } from "@mdi/js";
import { CheckboxIndicator, CheckboxRoot } from "reka-ui";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";

const model = defineModel<boolean>();

const props = withDefaults(
  defineProps<{ disabled?: boolean; id?: string; name?: string }>(),
  { disabled: false },
);
</script>

<template>
  <CheckboxRoot
    v-model="model"
    :class="cn('ds-checkbox')"
    :disabled="props.disabled"
    :id="props.id"
    :name="props.name"
  >
    <CheckboxIndicator class="ds-checkbox-indicator">
      <Icon :path="mdiCheck" :size="14" />
    </CheckboxIndicator>
  </CheckboxRoot>
</template>
