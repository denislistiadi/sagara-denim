<script setup lang="ts">
import { DialogDescription } from "reka-ui";
import { cn } from "@/lib/cn";
</script>

<template>
  <DialogDescription :class="cn('ds-dialog-description')">
    <slot />
  </DialogDescription>
</template>
