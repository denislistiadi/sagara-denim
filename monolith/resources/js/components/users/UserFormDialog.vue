<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@/components/ui/Button.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import Field from "@/components/ui/Field.vue";
import Input from "@/components/ui/Input.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import { USER_ROLE_LABELS } from "@/lib/labels";
import {
  PASSWORD_MAX_LENGTH,
  PASSWORD_MIN_LENGTH,
  passwordPolicyError,
} from "@/lib/users";
import type { UserRecord, UserRole } from "@/types";

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const props = withDefaults(
  defineProps<{
    user: UserRecord | null;
    currentUserId?: string;
  }>(),
  { currentUserId: undefined },
);

const emit = defineEmits<{ saved: [] }>();
const open = defineModel<boolean>({ required: true });

const isSelf = computed(
  () => props.user !== null && props.user.id === props.currentUserId,
);

const form = useForm({
  email: props.user?.email ?? "",
  name: props.user?.name ?? "",
  role: (props.user?.role ?? "operator") as UserRole,
  password: "",
});

const passwordConfirm = ref("");
const activeValue = ref(
  props.user?.is_active === false ? "nonaktif" : "aktif",
);
const error = ref<string | null>(null);

function handleSubmit() {
  error.value = null;

  const cleanName = form.name.trim();
  const cleanEmail = form.email.trim().toLowerCase();

  if (!cleanName) {
    error.value = "Nama pengguna wajib diisi.";
    return;
  }
  if (cleanName.length > 120) {
    error.value = "Nama pengguna maksimal 120 karakter.";
    return;
  }
  if (!cleanEmail) {
    error.value = "Email wajib diisi.";
    return;
  }
  if (!EMAIL_PATTERN.test(cleanEmail)) {
    error.value = "Format email tidak valid.";
    return;
  }

  if (!props.user) {
    const policyError = passwordPolicyError(form.password);
    if (policyError) {
      error.value = policyError;
      return;
    }
    if (form.password.length > PASSWORD_MAX_LENGTH) {
      error.value = `Kata sandi maksimal ${PASSWORD_MAX_LENGTH} karakter.`;
      return;
    }
    if (form.password !== passwordConfirm.value) {
      error.value = "Konfirmasi kata sandi tidak sama.";
      return;
    }

    form.transform((data) => ({
      email: cleanEmail,
      name: cleanName,
      role: data.role,
      password: data.password,
    }));

    form.post("/pengguna", {
      preserveScroll: true,
      onSuccess: () => emit("saved"),
    });

    return;
  }

  form.transform(() => {
    const payload: Record<string, string | boolean> = {
      email: cleanEmail,
      name: cleanName,
    };

    if (!isSelf.value) {
      payload.role = form.role;
      payload.is_active = activeValue.value === "aktif";
    }

    return payload;
  });

  form.patch(`/pengguna/${props.user.id}`, {
    preserveScroll: true,
    onSuccess: () => emit("saved"),
  });
}
</script>

<template>
  <Dialog v-model="open">
    <DialogContent class="material-form-dialog">
      <DialogHeader>
        <DialogTitle>
          {{ user ? "Ubah Pengguna" : "Tambah Pengguna" }}
        </DialogTitle>
        <DialogDescription>
          {{
            user
              ? `Perbarui data akun ${user.name}. Perubahan peran dan status akan mengakhiri sesi pengguna.`
              : "Akun baru dapat langsung masuk menggunakan email dan kata sandi yang ditetapkan admin."
          }}
        </DialogDescription>
      </DialogHeader>

      <form novalidate @submit.prevent="handleSubmit">
        <div class="material-form-grid">
          <Field
            label="Nama Pengguna"
            html-for="user-name"
            required
            :error="form.errors.name"
          >
            <Input
              id="user-name"
              v-model="form.name"
              :invalid="Boolean(form.errors.name)"
              :maxlength="120"
              :disabled="form.processing"
              placeholder="Raka Pratama"
            />
          </Field>

          <Field
            label="Email"
            html-for="user-email"
            required
            :error="form.errors.email"
          >
            <Input
              id="user-email"
              v-model="form.email"
              type="email"
              :invalid="Boolean(form.errors.email)"
              :maxlength="255"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="nama@sagara.co.id"
            />
          </Field>

          <Field
            label="Peran"
            html-for="user-role"
            :hint="
              isSelf
                ? 'Peran akun sendiri tidak dapat diubah.'
                : 'Peran menentukan menu dan aksi yang tersedia.'
            "
            :error="form.errors.role"
          >
            <Select
              :model-value="form.role"
              :disabled="form.processing || isSelf"
              @update:model-value="(value) => (form.role = value as UserRole)"
            >
              <SelectTrigger
                id="user-role"
                :invalid="Boolean(form.errors.role)"
                :disabled="form.processing || isSelf"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="admin">
                  {{ USER_ROLE_LABELS.admin }}
                </SelectItem>
                <SelectItem value="operator">
                  {{ USER_ROLE_LABELS.operator }}
                </SelectItem>
                <SelectItem value="qc">{{ USER_ROLE_LABELS.qc }}</SelectItem>
              </SelectContent>
            </Select>
          </Field>

          <Field
            v-if="user && !isSelf"
            label="Status Akun"
            html-for="user-active"
            hint="Akun nonaktif tidak dapat masuk, tetapi datanya tetap tersimpan."
          >
            <Select v-model="activeValue">
              <SelectTrigger
                id="user-active"
                :disabled="form.processing"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="aktif">Aktif</SelectItem>
                <SelectItem value="nonaktif">Nonaktif</SelectItem>
              </SelectContent>
            </Select>
          </Field>

          <template v-if="!user">
            <Field
              label="Kata Sandi"
              html-for="user-password"
              required
              :hint="`Minimal ${PASSWORD_MIN_LENGTH} karakter, memuat huruf dan angka.`"
              :error="form.errors.password"
            >
              <Input
                id="user-password"
                v-model="form.password"
                type="password"
                :invalid="Boolean(form.errors.password)"
                :maxlength="PASSWORD_MAX_LENGTH"
                autocomplete="new-password"
                :disabled="form.processing"
                placeholder="Kata sandi baru"
              />
            </Field>

            <Field
              label="Konfirmasi Kata Sandi"
              html-for="user-password-confirm"
              required
            >
              <Input
                id="user-password-confirm"
                v-model="passwordConfirm"
                type="password"
                :maxlength="PASSWORD_MAX_LENGTH"
                autocomplete="new-password"
                :disabled="form.processing"
                placeholder="Ulangi kata sandi"
              />
            </Field>
          </template>
        </div>

        <p v-if="error" class="material-form-error" role="alert">
          {{ error }}
        </p>

        <DialogFooter>
          <DialogClose as-child>
            <Button type="button" variant="secondary" :disabled="form.processing">
              Batal
            </Button>
          </DialogClose>
          <Button type="submit" :loading="form.processing">
            {{ user ? "Simpan Perubahan" : "Tambah Pengguna" }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
