<script setup lang="ts">
import { TabsList } from "reka-ui";
import { cn } from "@/lib/cn";
</script>

<template>
  <TabsList :class="cn('ds-tabs-list')">
    <slot />
  </TabsList>
</template>
