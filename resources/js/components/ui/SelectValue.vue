<script setup lang="ts">
import { SelectValue } from "reka-ui";

withDefaults(defineProps<{ placeholder?: string }>(), { placeholder: "" });
</script>

<template>
  <SelectValue :placeholder="placeholder" />
</template>
