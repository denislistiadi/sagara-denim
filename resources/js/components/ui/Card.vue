<script setup lang="ts">
import { cn } from "@/lib/cn";
</script>

<template>
  <div :class="cn('ds-card')">
    <slot />
  </div>
</template>
