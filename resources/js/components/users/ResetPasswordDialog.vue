<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { ref } from "vue";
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
import {
  PASSWORD_MAX_LENGTH,
  PASSWORD_MIN_LENGTH,
  passwordPolicyError,
} from "@/lib/users";
import type { UserRecord } from "@/types";

const props = defineProps<{
  user: UserRecord;
  isSelf: boolean;
}>();

const emit = defineEmits<{ completed: [] }>();
const open = defineModel<boolean>({ required: true });

const form = useForm({ new_password: "" });
const passwordConfirm = ref("");
const error = ref<string | null>(null);

function handleOpenChange(next: boolean | undefined) {
  if (next === false && form.processing) {
    return;
  }

  open.value = next === true;
}

function handleSubmit() {
  error.value = null;

  const policyError = passwordPolicyError(form.new_password);
  if (policyError) {
    error.value = policyError;
    return;
  }
  if (form.new_password.length > PASSWORD_MAX_LENGTH) {
    error.value = `Kata sandi maksimal ${PASSWORD_MAX_LENGTH} karakter.`;
    return;
  }
  if (form.new_password !== passwordConfirm.value) {
    error.value = "Konfirmasi kata sandi tidak sama.";
    return;
  }

  form.transform((data) => ({ new_password: data.new_password }));

  form.post(`/pengguna/${props.user.id}/reset-password`, {
    preserveScroll: true,
    onSuccess: () => emit("completed"),
  });
}
</script>

<template>
  <Dialog :model-value="open" @update:model-value="handleOpenChange">
    <DialogContent class="material-form-dialog">
      <DialogHeader>
        <DialogTitle>Reset Kata Sandi</DialogTitle>
        <DialogDescription>
          Tetapkan kata sandi baru untuk {{ user.name }} ({{ user.email }}).
        </DialogDescription>
      </DialogHeader>

      <p class="material-form-notice">
        {{
          isSelf
            ? "Anda sedang mereset kata sandi akun sendiri. Setelah berhasil, Anda akan keluar dan harus masuk kembali dengan kata sandi baru."
            : "Seluruh sesi aktif pengguna ini akan dicabut. Pengguna harus masuk kembali dengan kata sandi baru."
        }}
      </p>

      <form novalidate @submit.prevent="handleSubmit">
        <div class="material-form-grid">
          <Field
            label="Kata Sandi Baru"
            html-for="reset-password"
            required
            :hint="`Minimal ${PASSWORD_MIN_LENGTH} karakter, memuat huruf dan angka.`"
            :error="form.errors.new_password"
          >
            <Input
              id="reset-password"
              v-model="form.new_password"
              type="password"
              :invalid="Boolean(form.errors.new_password)"
              :maxlength="PASSWORD_MAX_LENGTH"
              autocomplete="new-password"
              :disabled="form.processing"
              placeholder="Kata sandi baru"
            />
          </Field>

          <Field
            label="Konfirmasi Kata Sandi"
            html-for="reset-password-confirm"
            required
          >
            <Input
              id="reset-password-confirm"
              v-model="passwordConfirm"
              type="password"
              :maxlength="PASSWORD_MAX_LENGTH"
              autocomplete="new-password"
              :disabled="form.processing"
              placeholder="Ulangi kata sandi baru"
            />
          </Field>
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
            Reset Kata Sandi
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
