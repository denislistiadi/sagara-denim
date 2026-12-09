<script setup lang="ts">
import { useSlots } from "vue";
import { cn } from "@/lib/cn";

defineProps<{
  title?: string;
  subtitle?: string;
  contentClassName?: string;
}>();

const slots = useSlots();
</script>

<template>
  <section :class="cn('section-card')">
    <div v-if="title || subtitle || slots.action" class="section-card-header">
      <div>
        <h2 v-if="title" class="section-title">{{ title }}</h2>
        <p v-if="subtitle" class="section-subtitle">{{ subtitle }}</p>
      </div>
      <div v-if="slots.action" class="section-card-action">
        <slot name="action" />
      </div>
    </div>
    <div :class="contentClassName">
      <slot />
    </div>
  </section>
</template>
