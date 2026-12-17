<script setup lang="ts">
import { mdiWaves } from "@mdi/js";
import Icon from "@/components/Icon.vue";

withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });
</script>

<template>
  <span class="brand-mark">
    <span class="brand-logo-box" aria-hidden="true">
      <Icon :path="mdiWaves" :size="19" />
    </span>
    <span v-if="!compact" class="brand-text">
      <span class="brand-title">
        SAGARA <span class="brand-title-accent">DENIM</span>
      </span>
      <span class="brand-subtitle">Produksi Celana Jeans</span>
    </span>
  </span>
</template>
