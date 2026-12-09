<script setup lang="ts">
import { SelectLabel } from "reka-ui";
import { cn } from "@/lib/cn";
</script>

<template>
  <SelectLabel :class="cn('ds-select-label')">
    <slot />
  </SelectLabel>
</template>
