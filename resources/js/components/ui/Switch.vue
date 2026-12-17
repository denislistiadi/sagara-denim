<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from "reka-ui";
import { cn } from "@/lib/cn";

const model = defineModel<boolean>();

const props = withDefaults(
  defineProps<{ disabled?: boolean; id?: string; name?: string }>(),
  { disabled: false },
);
</script>

<template>
  <SwitchRoot
    v-model="model"
    :class="cn('ds-switch')"
    :disabled="props.disabled"
    :id="props.id"
    :name="props.name"
  >
    <SwitchThumb class="ds-switch-thumb" />
  </SwitchRoot>
</template>
