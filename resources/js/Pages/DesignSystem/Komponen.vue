<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import ComponentGallery from "@/components/design-system/ComponentGallery.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import DocsNav from "@/components/ui/DocsNav.vue";
</script>

<template>
  <Head title="Komponen" />
  <AppShell>
    <PageHeader
      title="Komponen"
      subtitle="Galeri komponen dasar Sagara Denim beserta state-nya."
    />
    <DocsNav />
    <ComponentGallery />
  </AppShell>
</template>
