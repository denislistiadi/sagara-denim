<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import {
  mdiEmailOutline,
  mdiEyeOffOutline,
  mdiEyeOutline,
  mdiLockOutline,
} from "@mdi/js";
import BrandMark from "@/components/BrandMark.vue";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import Input from "@/components/ui/Input.vue";
import Label from "@/components/ui/Label.vue";
import ToastViewport from "@/components/ui/ToastViewport.vue";

const page = usePage();
const form = useForm({
  email: "",
  password: "",
});
const showPassword = ref(false);

const expired = computed(() => {
  const url = new URL(page.url, "http://localhost");

  return url.searchParams.get("reason") === "expired";
});

const error = computed(() => {
  const sharedErrors = (page.props as { errors?: Record<string, string> })
    .errors;

  return (
    form.errors.email ??
    form.errors.password ??
    sharedErrors?.email ??
    sharedErrors?.password ??
    null
  );
});

function handleSubmit() {
  form.post("/login");
}
</script>

<template>
  <Head title="Masuk" />

  <div class="auth-page">
    <aside class="auth-brand-panel">
      <div class="auth-brand-top">
        <BrandMark />
      </div>

      <div class="auth-brand-copy">
        <span class="auth-eyebrow">Manajemen Produksi</span>
        <h1>Kelola perintah produksi dari cutting sampai selesai.</h1>
        <p>
          Satu tempat untuk memantau model, jumlah, tenggat, dan kualitas
          produksi celana jeans Sagara Denim.
        </p>
        <ul class="auth-feature-list">
          <li>Perintah produksi dengan banyak model dalam satu dokumen.</li>
          <li>Status, prioritas, dan tenggat yang selalu terlihat.</li>
          <li>Akses sesuai peran admin, operator, dan QC.</li>
        </ul>
      </div>

      <p class="auth-brand-footer">
        Sagara Denim <span aria-hidden="true">·</span> Produksi Celana Jeans
      </p>
    </aside>

    <main class="auth-form-panel">
      <div class="auth-form-card">
        <div class="auth-mobile-brand">
          <BrandMark />
        </div>

        <div class="auth-form-head">
          <h2>Masuk ke akun Anda</h2>
          <p>Gunakan email dan kata sandi yang diberikan admin produksi.</p>
        </div>

        <div v-if="expired" class="auth-notice" role="status">
          Sesi berakhir. Silakan masuk kembali untuk melanjutkan.
        </div>

        <form class="auth-form" @submit.prevent="handleSubmit">
          <div class="dialog-field">
            <Label for="login-email">Email</Label>
            <Input
              id="login-email"
              v-model="form.email"
              type="email"
              autocomplete="email"
              placeholder="nama@sagara.co.id"
              required
              autofocus
            >
              <template #prefix>
                <Icon :path="mdiEmailOutline" :size="17" />
              </template>
            </Input>
          </div>

          <div class="dialog-field">
            <Label for="login-password">Kata Sandi</Label>
            <Input
              id="login-password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="current-password"
              placeholder="Masukkan kata sandi"
              required
              minlength="6"
            >
              <template #prefix>
                <Icon :path="mdiLockOutline" :size="17" />
              </template>
              <template #suffix>
                <button
                  type="button"
                  class="auth-password-toggle"
                  :aria-label="
                    showPassword
                      ? 'Sembunyikan kata sandi'
                      : 'Tampilkan kata sandi'
                  "
                  @click="showPassword = !showPassword"
                >
                  <Icon
                    :path="showPassword ? mdiEyeOffOutline : mdiEyeOutline"
                    :size="17"
                  />
                </button>
              </template>
            </Input>
          </div>

          <p v-if="error" class="auth-error" role="alert">
            {{ error }}
          </p>

          <Button
            type="submit"
            size="lg"
            class="auth-submit"
            :loading="form.processing"
          >
            Masuk
          </Button>
        </form>

        <p class="auth-form-footer">
          Hubungi admin produksi jika Anda belum memiliki akses.
        </p>
      </div>
    </main>
  </div>

  <ToastViewport />
</template>
