<script setup lang="ts">
import { mdiInboxOutline } from "@mdi/js";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";

withDefaults(
  defineProps<{ title: string; description: string; icon?: string }>(),
  { icon: mdiInboxOutline },
);
</script>

<template>
  <div :class="cn('ds-empty-state')">
    <span class="ds-empty-icon">
      <Icon :path="icon" :size="26" />
    </span>
    <h3 class="ds-empty-title">{{ title }}</h3>
    <p class="ds-empty-description">{{ description }}</p>
    <div v-if="$slots.action" class="ds-empty-action">
      <slot name="action" />
    </div>
  </div>
</template>
