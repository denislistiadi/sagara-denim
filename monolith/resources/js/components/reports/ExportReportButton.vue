<script setup lang="ts">
import { mdiDownload } from "@mdi/js";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";

withDefaults(
  defineProps<{
    loading?: boolean;
    disabled?: boolean;
  }>(),
  { loading: false, disabled: false },
);

const emit = defineEmits<{ export: [] }>();
</script>

<template>
  <Button
    type="button"
    variant="secondary"
    :loading="loading"
    :disabled="disabled"
    aria-label="Export laporan produksi ke CSV"
    @click="emit('export')"
  >
    <Icon v-if="!loading" :path="mdiDownload" :size="18" />
    {{ loading ? "Menyiapkan…" : "Export CSV" }}
  </Button>
</template>
