<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { cn } from "@/lib/cn";

interface DocsLink {
  href: string;
  label: string;
  exact?: boolean;
}

const DOCS_LINKS: readonly DocsLink[] = [
  { href: "/design-system", label: "Ringkasan", exact: true },
  { href: "/design-system/fondasi", label: "Fondasi" },
  { href: "/design-system/komponen", label: "Komponen" },
  { href: "/design-system/pola", label: "Pola" },
] as const;

const page = usePage();
const pathname = computed(() => page.url.split("?")[0] ?? page.url);

function isActive(item: DocsLink): boolean {
  return item.exact
    ? pathname.value === item.href
    : pathname.value === item.href ||
        pathname.value.startsWith(`${item.href}/`);
}
</script>

<template>
  <nav class="docs-nav" aria-label="Navigasi design system">
    <Link
      v-for="item in DOCS_LINKS"
      :key="item.href"
      :href="item.href"
      :class="cn('docs-nav-link', isActive(item) && 'docs-nav-link-active')"
      :aria-current="isActive(item) ? 'page' : undefined"
    >
      {{ item.label }}
    </Link>
  </nav>
</template>
