<script setup lang="ts">
import { DialogRoot } from "reka-ui";

const open = defineModel<boolean>();

withDefaults(defineProps<{ defaultOpen?: boolean }>(), {
  defaultOpen: false,
});
</script>

<template>
  <DialogRoot v-model:open="open" :default-open="defaultOpen">
    <slot />
  </DialogRoot>
</template>
