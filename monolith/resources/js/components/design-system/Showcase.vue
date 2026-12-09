<script setup lang="ts">
defineProps<{ title: string; description: string }>();
</script>

<template>
  <section class="docs-section component-showcase">
    <div class="docs-section-head">
      <h2>{{ title }}</h2>
      <p>{{ description }}</p>
    </div>
    <div class="component-stage">
      <slot />
    </div>
  </section>
</template>
