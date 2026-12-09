<script setup lang="ts">
import { cn } from "@/lib/cn";
</script>

<template>
  <label :class="cn('ds-label')"><slot /></label>
</template>
