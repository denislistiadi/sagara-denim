<script setup lang="ts">
import { DropdownMenuLabel } from "reka-ui";
import { cn } from "@/lib/cn";
</script>

<template>
  <DropdownMenuLabel :class="cn('ds-dropdown-label')">
    <slot />
  </DropdownMenuLabel>
</template>
