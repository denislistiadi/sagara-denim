<script setup lang="ts">
import { DialogTitle } from "reka-ui";
import { cn } from "@/lib/cn";
</script>

<template>
  <DialogTitle :class="cn('ds-dialog-title')">
    <slot />
  </DialogTitle>
</template>
