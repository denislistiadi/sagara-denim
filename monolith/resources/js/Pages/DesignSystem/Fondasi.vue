<script setup lang="ts">
import { mdiCheckCircleOutline, mdiInformationOutline } from "@mdi/js";
import { Head } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import Badge from "@/components/ui/Badge.vue";
import DocsNav from "@/components/ui/DocsNav.vue";
import {
  COLOR_TOKENS,
  ICON_SAMPLES,
  RADIUS_TOKENS,
  SHADOW_TOKENS,
  SPACING_TOKENS,
  TYPE_TOKENS,
} from "@/lib/design-tokens";
</script>

<template>
  <Head title="Fondasi" />
  <AppShell>
    <PageHeader
      title="Fondasi"
      subtitle="Token visual yang menjadi sumber kebenaran seluruh antarmuka."
    />
    <DocsNav />

    <section id="warna" class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">01 · Warna</span>
        <h2>Palet dan perannya</h2>
        <p>
          Gunakan token semantik, bukan nilai hex langsung. Oranye untuk aksi,
          charcoal untuk navigasi, dan abu-abu untuk informasi sekunder.
        </p>
      </div>

      <div class="docs-swatch-grid">
        <article
          v-for="token in COLOR_TOKENS"
          :key="token.name"
          class="docs-swatch"
        >
          <div
            class="docs-swatch-color"
            :style="{ backgroundColor: token.value }"
            :data-dark="token.dark ? 'true' : 'false'"
          />
          <div class="docs-swatch-info">
            <div class="docs-swatch-name-row">
              <strong>{{ token.name }}</strong>
              <span class="docs-swatch-hex">{{ token.value }}</span>
            </div>
            <code class="docs-swatch-var">{{ token.variable }}</code>
            <p>{{ token.description }}</p>
          </div>
        </article>
      </div>
    </section>

    <section id="tipografi" class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">02 · Tipografi</span>
        <h2>Plus Jakarta Sans</h2>
        <p>
          Satu keluarga huruf untuk seluruh aplikasi. Bobot 700 dipakai untuk
          judul dan angka penting, 600 untuk label, 400 untuk isi.
        </p>
      </div>

      <div class="docs-type-card">
        <div
          v-for="token in TYPE_TOKENS"
          :key="token.name"
          class="docs-type-row"
        >
          <div class="docs-type-meta">
            <strong>{{ token.name }}</strong>
            <span>{{ token.meta }}</span>
          </div>
          <div :class="token.className">{{ token.sample }}</div>
        </div>
      </div>
    </section>

    <section id="spacing" class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">03 · Spacing</span>
        <h2>Ritme 4px</h2>
        <p>
          Jarak utama memakai kelipatan 4px. Konten halaman memakai padding
          24px di desktop dan 16px di tablet.
        </p>
      </div>

      <div class="docs-spacing-card">
        <div
          v-for="token in SPACING_TOKENS"
          :key="token.name"
          class="docs-spacing-row"
        >
          <span class="docs-spacing-label">{{ token.name }}</span>
          <span class="docs-spacing-bar" :style="{ width: token.value }" />
          <span class="docs-spacing-value">{{ token.value }}</span>
        </div>
      </div>
    </section>

    <div class="docs-two-column">
      <section id="radius" class="docs-section">
        <div class="docs-section-head">
          <span class="docs-kicker">04 · Radius</span>
          <h2>Sudut membulat</h2>
          <p>Radius mengikuti peran komponen, bukan selera per halaman.</p>
        </div>

        <div class="docs-radius-grid">
          <div
            v-for="token in RADIUS_TOKENS"
            :key="token.name"
            class="docs-radius-item"
          >
            <span
              class="docs-radius-box"
              :style="{ borderRadius: token.value }"
            />
            <div>
              <strong>{{ token.name }}</strong>
              <span>{{ token.value }}</span>
              <p>{{ token.note }}</p>
            </div>
          </div>
        </div>
      </section>

      <section id="shadow" class="docs-section">
        <div class="docs-section-head">
          <span class="docs-kicker">05 · Elevasi</span>
          <h2>Bayangan lembut</h2>
          <p>
            Kartu memakai bayangan tipis. Glow oranye hanya untuk aksi utama.
          </p>
        </div>

        <div class="docs-shadow-grid">
          <div
            v-for="token in SHADOW_TOKENS"
            :key="token.name"
            :class="`docs-shadow-card ${token.className}`"
          >
            <strong>{{ token.name }}</strong>
            <span>{{ token.value }}</span>
          </div>
        </div>
      </section>
    </div>

    <section id="ikon" class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">06 · Ikonografi</span>
        <h2>Material Design Icons</h2>
        <p>
          Ikon 20px dengan stroke visual yang konsisten. Ikon navigasi mewarisi
          warna teks; ikon status boleh memakai warna semantik.
        </p>
      </div>

      <div class="docs-icon-grid">
        <div
          v-for="sample in ICON_SAMPLES"
          :key="sample.name"
          class="docs-icon-item"
        >
          <span class="docs-icon-box">
            <Icon :path="sample.icon" :size="20" />
          </span>
          <span>{{ sample.name }}</span>
        </div>
      </div>
    </section>

    <div class="docs-two-column">
      <section id="motion" class="docs-section">
        <div class="docs-section-head">
          <span class="docs-kicker">07 · Motion</span>
          <h2>Gerak yang membantu</h2>
          <p>
            Transisi 150–200ms untuk hover dan fokus. 400ms hanya untuk
            perubahan data seperti progress.
          </p>
        </div>

        <div class="docs-motion-list">
          <div>
            <Badge tone="orange">150ms</Badge>
            <span>Hover tombol dan item sidebar</span>
          </div>
          <div>
            <Badge tone="blue">200ms</Badge>
            <span>Kartu, dropdown, dan dialog</span>
          </div>
          <div>
            <Badge tone="purple">400ms</Badge>
            <span>Progress bar dan chart</span>
          </div>
        </div>
      </section>

      <section id="aksesibilitas" class="docs-section">
        <div class="docs-section-head">
          <span class="docs-kicker">08 · Aksesibilitas</span>
          <h2>Kontras dan fokus</h2>
          <p>
            Fokus selalu terlihat. Oranye untuk teks kecil memakai varian lebih
            gelap agar tetap terbaca.
          </p>
        </div>

        <div class="docs-accessibility-card">
          <div>
            <Icon :path="mdiCheckCircleOutline" :size="20" />
            <span>Focus ring 2px dengan offset 2px</span>
          </div>
          <div>
            <Icon :path="mdiInformationOutline" :size="20" />
            <span>Status memakai teks, bukan hanya warna</span>
          </div>
          <div>
            <Icon :path="mdiCheckCircleOutline" :size="20" />
            <span>Target sentuh minimal 34×34px</span>
          </div>
        </div>
      </section>
    </div>
  </AppShell>
</template>
