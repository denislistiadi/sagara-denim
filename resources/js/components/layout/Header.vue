<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { mdiClose, mdiMenu, mdiMenuOpen } from "@mdi/js";
import Icon from "@/components/Icon.vue";
import UserMenu from "@/components/layout/UserMenu.vue";
import { getPageMeta } from "@/lib/navigation";
import { useMediaQuery } from "@/lib/composables/useMediaQuery";

const props = defineProps<{
  expanded: boolean;
  mobileOpen: boolean;
}>();

const emit = defineEmits<{ toggleSidebar: [] }>();

const page = usePage();
const isMobile = useMediaQuery("(max-width: 959px)");

const pathname = computed(() => page.url.split("?")[0] ?? page.url);
const meta = computed(() => getPageMeta(pathname.value));

const toggleIcon = computed(() => {
  if (isMobile.value) {
    return props.mobileOpen ? mdiClose : mdiMenu;
  }

  return props.expanded ? mdiMenuOpen : mdiMenu;
});

const toggleLabel = computed(() => {
  if (isMobile.value) {
    return props.mobileOpen ? "Tutup menu" : "Buka menu";
  }

  return props.expanded ? "Kecilkan sidebar" : "Perluas sidebar";
});
</script>

<template>
  <header class="app-header">
    <div class="header-left">
      <button
        type="button"
        class="header-toggle-btn"
        :aria-label="toggleLabel"
        :title="toggleLabel"
        @click="emit('toggleSidebar')"
      >
        <Icon :path="toggleIcon" :size="19" />
      </button>

      <div class="header-breadcrumb">
        <span class="header-page-title">{{ meta.title }}</span>
        <span class="header-slash" aria-hidden="true">/</span>
        <span class="header-subtitle">{{ meta.subtitle }}</span>
      </div>
    </div>

    <div class="header-right">
      <UserMenu />
    </div>
  </header>
</template>
