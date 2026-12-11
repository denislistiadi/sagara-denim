<script setup lang="ts">
import { mdiAlertOutline, mdiArrowRight } from "@mdi/js";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";

defineProps<{ count: number }>();

const emit = defineEmits<{ show: [] }>();
</script>

<template>
  <section v-if="count > 0" class="low-stock-banner" role="status">
    <span class="low-stock-banner-icon" aria-hidden="true">
      <Icon :path="mdiAlertOutline" :size="22" />
    </span>
    <div class="low-stock-banner-copy">
      <strong>{{ count }} bahan perlu restock</strong>
      <p>
        Ada bahan habis atau saldonya sudah menyentuh batas minimum. Periksa
        daftar restock agar produksi tidak terhenti.
      </p>
    </div>
    <Button
      type="button"
      variant="secondary"
      size="sm"
      class="low-stock-banner-action"
      @click="emit('show')"
    >
      Tampilkan yang perlu restock
      <Icon :path="mdiArrowRight" :size="16" />
    </Button>
  </section>
</template>
