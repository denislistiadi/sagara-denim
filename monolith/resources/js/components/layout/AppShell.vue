<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import Header from "@/components/layout/Header.vue";
import Sidebar from "@/components/layout/Sidebar.vue";
import ToastViewport from "@/components/ui/ToastViewport.vue";
import TooltipProvider from "@/components/ui/TooltipProvider.vue";
import { cn } from "@/lib/cn";
import { useMediaQuery } from "@/lib/composables/useMediaQuery";

const expanded = ref(true);
const mobileOpen = ref(false);
const isMobile = useMediaQuery("(max-width: 959px)");

let previousOverflow = "";

watch(mobileOpen, (open) => {
  if (typeof document === "undefined") {
    return;
  }

  if (open) {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return;
  }

  document.body.style.overflow = previousOverflow;
});

onBeforeUnmount(() => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = previousOverflow;
  }
});

function handleToggleSidebar() {
  if (isMobile.value) {
    mobileOpen.value = !mobileOpen.value;
    return;
  }

  expanded.value = !expanded.value;
}
</script>

<template>
  <TooltipProvider>
    <div class="app-root">
      <a href="#main-content" class="skip-link">Lewati ke konten</a>

      <Sidebar
        :expanded="expanded"
        :mobile-open="mobileOpen"
        @close="mobileOpen = false"
      />

      <button
        type="button"
        class="app-overlay"
        :data-visible="mobileOpen ? 'true' : 'false'"
        aria-label="Tutup menu navigasi"
        :tabindex="mobileOpen ? 0 : -1"
        @click="mobileOpen = false"
      />

      <div :class="cn('app-main', !expanded && 'app-main-rail')">
        <Header
          :expanded="expanded"
          :mobile-open="mobileOpen"
          @toggle-sidebar="handleToggleSidebar"
        />
        <main id="main-content" class="app-content">
          <slot />
        </main>
      </div>

      <ToastViewport />
    </div>
  </TooltipProvider>
</template>
