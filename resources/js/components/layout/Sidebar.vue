<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { mdiClose } from "@mdi/js";
import BrandMark from "@/components/BrandMark.vue";
import Icon from "@/components/Icon.vue";
import SidebarLink from "@/components/layout/SidebarLink.vue";
import { sessionUser } from "@/lib/auth";
import { DOCS_NAV, isNavActive, MAIN_NAV } from "@/lib/navigation";
import { useMediaQuery } from "@/lib/composables/useMediaQuery";

// Menu dokumentasi hanya untuk kebutuhan developer.
const SHOW_DEV_NAV = false;

const props = defineProps<{
  expanded: boolean;
  mobileOpen: boolean;
}>();

const emit = defineEmits<{ close: [] }>();

const page = usePage();
const isMobile = useMediaQuery("(max-width: 959px)");

const pathname = computed(() => page.url.split("?")[0] ?? page.url);
const user = computed(() => sessionUser(page.props as Record<string, unknown>));
const showLabels = computed(() => props.expanded || isMobile.value);
const rail = computed(() => !showLabels.value);
const hiddenOnMobile = computed(() => isMobile.value && !props.mobileOpen);
const navItems = computed(() =>
  MAIN_NAV.filter(
    (item) =>
      !item.roles ||
      (user.value !== null && item.roles.includes(user.value.role)),
  ),
);
</script>

<template>
  <aside
    class="app-sidebar"
    :data-expanded="showLabels ? 'true' : 'false'"
    :data-mobile-open="mobileOpen ? 'true' : 'false'"
    aria-label="Sidebar navigasi"
    :aria-hidden="hiddenOnMobile || undefined"
    :inert="hiddenOnMobile || undefined"
  >
    <div class="sidebar-inner">
      <div class="sidebar-brand-row">
        <Link
          href="/"
          class="sidebar-brand-link"
          aria-label="Sagara Denim, kembali ke dashboard"
          @click="emit('close')"
        >
          <BrandMark :compact="rail" />
        </Link>
        <button
          type="button"
          class="sidebar-close-btn"
          aria-label="Tutup menu"
          @click="emit('close')"
        >
          <Icon :path="mdiClose" :size="18" />
        </button>
      </div>

      <div class="sidebar-divider" />

      <nav class="sidebar-nav" aria-label="Navigasi utama">
        <SidebarLink
          v-for="item in navItems"
          :key="item.href"
          :item="item"
          :active="isNavActive(item.href, pathname)"
          :rail="rail"
          @navigate="emit('close')"
        />
      </nav>

      <div v-if="SHOW_DEV_NAV" class="sidebar-footer">
        <div class="sidebar-divider" />
        <div v-if="!rail" class="sidebar-section-label">Design System</div>
        <nav class="sidebar-nav sidebar-nav-docs" aria-label="Design system">
          <SidebarLink
            v-for="item in DOCS_NAV"
            :key="item.href"
            :item="item"
            :active="isNavActive(item.href, pathname)"
            :rail="rail"
            @navigate="emit('close')"
          />
        </nav>
        <div v-if="!rail" class="sidebar-version">
          <span class="sidebar-version-dot" />
          v1.0 · Design System
        </div>
      </div>
    </div>
  </aside>
</template>
