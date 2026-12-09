<script setup lang="ts">
import { cn } from "@/lib/cn";
</script>

<template>
  <div :class="cn('ds-dialog-header')">
    <slot />
  </div>
</template>
