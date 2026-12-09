<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiCheckCircleOutline,
  mdiClose,
  mdiInformationOutline,
} from "@mdi/js";
import { computed, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";
import {
  toastFromFlash,
  useToast,
  type FlashData,
  type ToastVariant,
} from "@/lib/toast";

const TOAST_ICONS: Record<ToastVariant, string> = {
  success: mdiCheckCircleOutline,
  error: mdiAlertCircleOutline,
  info: mdiInformationOutline,
};

const { toasts, remove } = useToast();
const page = usePage();

const flash = computed(
  () => (page.props as Record<string, unknown>).flash as FlashData | undefined,
);

watch(flash, (value) => toastFromFlash(value), { immediate: true });
</script>

<template>
  <div
    class="ds-toast-viewport"
    role="region"
    aria-label="Notifikasi"
    aria-live="polite"
  >
    <div
      v-for="item in toasts"
      :key="item.id"
      :class="cn('ds-toast', `ds-toast-${item.variant ?? 'success'}`)"
      role="status"
    >
      <span class="ds-toast-icon">
        <Icon :path="TOAST_ICONS[item.variant ?? 'success']" :size="19" />
      </span>
      <div class="ds-toast-body">
        <div class="ds-toast-title">{{ item.title }}</div>
        <div v-if="item.description" class="ds-toast-description">
          {{ item.description }}
        </div>
      </div>
      <button
        type="button"
        class="ds-toast-close"
        aria-label="Tutup notifikasi"
        @click="remove(item.id)"
      >
        <Icon :path="mdiClose" :size="16" />
      </button>
    </div>
  </div>
</template>
