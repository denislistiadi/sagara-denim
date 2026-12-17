<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiCheckCircleOutline,
  mdiCloseCircleOutline,
  mdiMagnify,
  mdiPlus,
} from "@mdi/js";
import { Head, Link } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import PatternDialogDemo from "@/components/design-system/PatternDialogDemo.vue";
import AppShell from "@/components/layout/AppShell.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import DocsNav from "@/components/ui/DocsNav.vue";
import SearchInput from "@/components/ui/SearchInput.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
</script>

<template>
  <Head title="Pola" />
  <AppShell>
    <PageHeader
      title="Pola"
      subtitle="Susunan komponen yang berulang di seluruh aplikasi."
    />
    <DocsNav />

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">01 · App shell</span>
        <h2>Kerangka yang selalu sama</h2>
        <p>
          Sidebar gelap 240px, header 60px, dan kanvas terang. Di bawah 960px
          sidebar berubah menjadi overlay.
        </p>
      </div>

      <div class="pattern-shell">
        <div class="pattern-shell-sidebar">
          <span class="pattern-shell-logo" />
          <span class="pattern-shell-nav pattern-shell-nav-active" />
          <span class="pattern-shell-nav" />
          <span class="pattern-shell-nav" />
          <span class="pattern-shell-nav pattern-shell-nav-short" />
        </div>
        <div class="pattern-shell-main">
          <div class="pattern-shell-header">
            <span class="pattern-shell-toggle" />
            <span class="pattern-shell-title" />
            <span class="pattern-shell-user" />
          </div>
          <div class="pattern-shell-content">
            <span class="pattern-shell-page-title" />
            <span class="pattern-shell-page-subtitle" />
            <div class="pattern-shell-cards">
              <span />
              <span />
              <span />
            </div>
            <div class="pattern-shell-panel" />
          </div>
        </div>
        <div class="pattern-shell-labels" aria-hidden="true">
          <span class="pattern-label-sidebar">Sidebar 240px</span>
          <span class="pattern-label-header">Header 60px</span>
          <span class="pattern-label-content">Canvas #F8F9FA</span>
        </div>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">02 · Page header</span>
        <h2>Judul, konteks, aksi</h2>
        <p>
          Setiap halaman dimulai dengan judul 19px, subjudul 13px, dan aksi
          utama di sisi kanan.
        </p>
      </div>

      <div class="pattern-canvas">
        <div class="pattern-page-header">
          <div>
            <h3>Perintah Produksi</h3>
            <p>
              Kelola perintah produksi celana jeans dari cutting sampai selesai.
            </p>
          </div>
          <span class="ds-btn ds-btn-primary ds-btn-sm">
            <Icon :path="mdiPlus" :size="17" />
            Buat Perintah Produksi
          </span>
        </div>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">03 · Toolbar tabel</span>
        <h2>Pencarian dan filter</h2>
        <p>
          Search pill di kiri, filter status di kanan. Toolbar selalu berada di
          atas tabel dan menyatu dengan kartu.
        </p>
      </div>

      <div class="pattern-canvas pattern-toolbar-canvas">
        <div class="table-toolbar pattern-toolbar">
          <SearchInput
            placeholder="Cari kode, model, pelanggan, atau PIC..."
            aria-label="Contoh pencarian order"
            wrapper-class-name="table-search"
          />
          <Select default-value="Semua">
            <SelectTrigger class="table-filter" aria-label="Contoh filter status">
              <SelectValue />
            </SelectTrigger>
            <SelectContent align="end">
              <SelectItem value="Semua">Semua status</SelectItem>
              <SelectItem value="Cutting">Cutting</SelectItem>
              <SelectItem value="Jahit">Jahit</SelectItem>
              <SelectItem value="Selesai">Selesai</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div class="pattern-toolbar-hint">
          <Icon :path="mdiMagnify" :size="17" />
          Gunakan kata kunci yang spesifik agar hasil cepat ditemukan.
        </div>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">04 · Form dialog</span>
        <h2>Keputusan tanpa pindah halaman</h2>
        <p>
          Dialog dipakai untuk membuat perintah produksi, konfirmasi hapus, atau
          aksi singkat lain. Maksimal dua kolom di desktop.
        </p>
      </div>

      <div class="pattern-canvas pattern-dialog-canvas">
        <div>
          <h3>Form Perintah Produksi</h3>
          <p>
            Field pendek berdampingan, catatan memenuhi lebar penuh, aksi di
            kanan bawah.
          </p>
        </div>
        <PatternDialogDemo />
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">05 · State</span>
        <h2>Loading, kosong, error</h2>
        <p>
          State tidak boleh terasa seperti halaman yang rusak. Beri konteks dan
          langkah berikutnya.
        </p>
      </div>

      <div class="pattern-state-grid">
        <article class="pattern-state-card">
          <span class="pattern-state-label">Loading</span>
          <TableSkeleton :rows="3" />
        </article>

        <article class="pattern-state-card">
          <span class="pattern-state-label">Kosong</span>
          <EmptyState
            title="Belum ada perintah produksi"
            description="Mulai dengan membuat perintah produksi pertama."
          >
            <template #action>
              <Link
                href="/perintah-produksi"
                class="ds-btn ds-btn-primary ds-btn-sm"
              >
                <Icon :path="mdiPlus" :size="16" />
                Buat Perintah
              </Link>
            </template>
          </EmptyState>
        </article>

        <article class="pattern-state-card">
          <span class="pattern-state-label">Error</span>
          <div class="component-error-box">
            <Icon :path="mdiAlertCircleOutline" :size="20" />
            <div>
              <strong>Gagal memuat order</strong>
              <p>Periksa koneksi API lalu coba lagi.</p>
            </div>
          </div>
          <span class="ds-btn ds-btn-secondary ds-btn-sm">Muat ulang</span>
        </article>
      </div>
    </section>

    <section class="docs-section">
      <div class="docs-section-head">
        <span class="docs-kicker">06 · Panduan</span>
        <h2>Lakukan dan hindari</h2>
      </div>

      <div class="docs-guideline-grid">
        <article class="docs-guideline-card docs-guideline-do">
          <div class="docs-guideline-head">
            <Icon :path="mdiCheckCircleOutline" :size="20" />
            <h3>Lakukan</h3>
          </div>
          <ul>
            <li>Gunakan token warna dan radius yang sudah ada.</li>
            <li>Pertahankan satu aksi utama per area.</li>
            <li>Tampilkan status dengan teks dan warna.</li>
            <li>Beri jarak 24px antar bagian halaman.</li>
          </ul>
        </article>

        <article class="docs-guideline-card docs-guideline-dont">
          <div class="docs-guideline-head">
            <Icon :path="mdiCloseCircleOutline" :size="20" />
            <h3>Hindari</h3>
          </div>
          <ul>
            <li>Menambah hex baru tanpa memperbarui token.</li>
            <li>Memakai lebih dari satu tombol gradient.</li>
            <li>Menyembunyikan status hanya dengan warna.</li>
            <li>Membuat radius berbeda untuk komponen sejenis.</li>
          </ul>
        </article>
      </div>
    </section>
  </AppShell>
</template>
