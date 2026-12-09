<script setup lang="ts">
import { mdiChevronLeft, mdiChevronRight } from "@mdi/js";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";

const props = defineProps<{
  page: number;
  totalPages: number;
}>();

const emit = defineEmits<{ "page-change": [page: number] }>();

const pages = computed(() =>
  Array.from({ length: props.totalPages }, (_, index) => index + 1),
);
</script>

<template>
  <nav :class="cn('ds-pagination')" aria-label="Navigasi halaman">
    <button
      type="button"
      class="ds-pagination-btn"
      :disabled="page === 1"
      aria-label="Halaman sebelumnya"
      @click="emit('page-change', Math.max(1, page - 1))"
    >
      <Icon :path="mdiChevronLeft" :size="17" />
    </button>

    <button
      v-for="item in pages"
      :key="item"
      type="button"
      :class="cn('ds-pagination-btn', item === page && 'ds-pagination-btn-active')"
      :aria-current="item === page ? 'page' : undefined"
      @click="emit('page-change', item)"
    >
      {{ item }}
    </button>

    <button
      type="button"
      class="ds-pagination-btn"
      :disabled="page === totalPages"
      aria-label="Halaman berikutnya"
      @click="emit('page-change', Math.min(totalPages, page + 1))"
    >
      <Icon :path="mdiChevronRight" :size="17" />
    </button>
  </nav>
</template>
