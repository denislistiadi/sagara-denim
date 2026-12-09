<script setup lang="ts">
import {
  mdiArrowRight,
  mdiCheckCircleOutline,
  mdiPaletteOutline,
  mdiVectorSquare,
  mdiViewDashboardOutline,
  mdiViewGridOutline,
} from "@mdi/js";
import { Head, Link } from "@inertiajs/vue3";
import BrandMark from "@/components/BrandMark.vue";
import Icon from "@/components/Icon.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import DocsNav from "@/components/ui/DocsNav.vue";
import { COLOR_TOKENS } from "@/lib/design-tokens";

const PRINCIPLES = [
  {
    title: "Konsisten",
    description:
      "Warna, radius, dan jarak diambil dari token yang sama. Tidak ada hex baru hanya karena satu halaman terlihat berbeda.",
    icon: mdiCheckCircleOutline,
  },
  {
    title: "Terbaca",
    description:
      "Hierarki dibuat jelas: judul gelap, metadata abu-abu, aksi oranye. Warna status tidak pernah menjadi satu-satunya pembeda.",
    icon: mdiPaletteOutline,
  },
  {
    title: "Terasa Sagara",
    description:
      "Karakter visualnya hangat dan lokal: kanvas terang, sidebar charcoal, dan aksen oranye yang tegas namun tidak berlebihan.",
    icon: mdiVectorSquare,
  },
] as const;

const EXPLORE_CARDS = [
  {
    href: "/design-system/fondasi",
    title: "Fondasi",
    description: "Warna, tipografi, spacing, radius, shadow, dan ikon.",
    icon: mdiPaletteOutline,
  },
  {
    href: "/design-system/komponen",
    title: "Komponen",
    description: "Tombol, input, badge, tabel, dialog, toast, dan state.",
    icon: mdiViewGridOutline,
  },
  {
    href: "/design-system/pola",
    title: "Pola",
    description: "Shell, page header, toolbar tabel, form dialog, dan empty state.",
    icon: mdiVectorSquare,
  },
  {
    href: "/",
    title: "Preview Dashboard",
    description: "Lihat design system bekerja pada dashboard produksi.",
    icon: mdiViewDashboardOutline,
  },
] as const;
</script>

<template>
  <Head title="Design System" />
  <AppShell>
    <PageHeader
      title="Design System"
      subtitle="Fondasi visual Sagara Denim untuk aplikasi produksi celana jeans."
    />
    <DocsNav />

    <section class="docs-hero">
      <div class="docs-hero-copy">
        <span class="docs-eyebrow">
          <span class="docs-eyebrow-dot" />
          Sagara Denim · v1.0
        </span>
        <h2 class="docs-hero-title">
          Bahasa visual untuk produksi yang rapi.
        </h2>
        <p class="docs-hero-description">
          Satu set token dan komponen untuk menjaga dashboard, order produksi,
          dan halaman berikutnya tetap terasa satu produk—meski dibangun dengan
          Laravel, Inertia, dan Tailwind.
        </p>
        <div class="docs-hero-actions">
          <Link href="/design-system/fondasi" class="ds-btn ds-btn-primary">
            Jelajahi fondasi
            <Icon :path="mdiArrowRight" :size="17" />
          </Link>
          <Link href="/design-system/komponen" class="ds-btn ds-btn-secondary">
            Lihat komponen
          </Link>
        </div>
      </div>

      <div class="docs-hero-visual" aria-hidden="true">
        <div class="docs-brand-card">
          <BrandMark />
          <div class="docs-brand-rule" />
          <div class="docs-brand-meta">
            <span>Warna utama</span>
            <span class="docs-brand-hex">#FF5B00</span>
          </div>
        </div>

        <div class="docs-hero-mini-card">
          <span class="docs-mini-label">Output hari ini</span>
          <strong>186 pcs</strong>
          <div class="docs-mini-progress">
            <span />
          </div>
        </div>

        <div class="docs-hero-swatches">
          <span style="background: #ff5b00" />
          <span style="background: #16181d" />
          <span style="background: #f8f9fa" />
          <span style="background: #10b981" />
        </div>
      </div>
    </section>

    <section class="docs-stat-grid" aria-label="Ringkasan design system">
      <div class="docs-stat">
        <strong>15</strong>
        <span>token warna</span>
      </div>
      <div class="docs-stat">
        <strong>18</strong>
        <span>komponen dasar</span>
      </div>
      <div class="docs-stat">
        <strong>5</strong>
        <span>pola halaman</span>
      </div>
      <div class="docs-stat">
        <strong>2</strong>
        <span>halaman preview</span>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">01 · Prinsip</span>
        <h2>Tiga hal yang menjaga arah visual</h2>
        <p>
          Sebelum menambah komponen baru, pastikan keputusan visual masih
          mengikuti prinsip berikut.
        </p>
      </div>

      <div class="docs-principle-grid">
        <article
          v-for="principle in PRINCIPLES"
          :key="principle.title"
          class="docs-principle-card"
        >
          <span class="docs-principle-icon">
            <Icon :path="principle.icon" :size="20" />
          </span>
          <h3>{{ principle.title }}</h3>
          <p>{{ principle.description }}</p>
        </article>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">02 · Warna inti</span>
        <h2>Palet yang sama, peran yang jelas</h2>
        <p>
          Oranye adalah aksi. Charcoal adalah navigasi. Abu-abu adalah
          informasi sekunder.
        </p>
      </div>

      <div class="docs-color-strip">
        <div
          v-for="token in COLOR_TOKENS.slice(0, 10)"
          :key="token.name"
          class="docs-color-chip"
        >
          <span
            class="docs-color-chip-swatch"
            :style="{ backgroundColor: token.value }"
          />
          <span class="docs-color-chip-info">
            <strong>{{ token.name }}</strong>
            <span>{{ token.value }}</span>
          </span>
        </div>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">03 · Jelajahi</span>
        <h2>Mulai dari bagian yang paling dibutuhkan</h2>
      </div>

      <div class="docs-explore-grid">
        <Link
          v-for="card in EXPLORE_CARDS"
          :key="card.href"
          class="docs-explore-card"
          :href="card.href"
        >
          <span class="docs-explore-icon">
            <Icon :path="card.icon" :size="20" />
          </span>
          <div>
            <h3>{{ card.title }}</h3>
            <p>{{ card.description }}</p>
          </div>
          <Icon
            :path="mdiArrowRight"
            :size="18"
            class="docs-explore-arrow"
          />
        </Link>
      </div>
    </section>

    <section class="docs-note-card">
      <div>
        <span class="docs-kicker">Catatan implementasi</span>
        <h2>Token dulu, komponen kemudian.</h2>
        <p>
          Semua warna dan ukuran diambil dari CSS variables di
          <code>app.css</code>. Komponen tidak menyimpan hex sendiri, sehingga
          perubahan brand cukup dilakukan di satu tempat.
        </p>
      </div>
      <div class="docs-note-badge">
        <Icon :path="mdiCheckCircleOutline" :size="20" />
        Tailwind v4 + CSS variables
      </div>
    </section>
  </AppShell>
</template>
