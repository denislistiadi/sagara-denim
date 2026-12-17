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
import Textarea from "@/components/ui/Textarea.vue";
import type { CustomerRecord } from "@/types";

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const props = defineProps<{ customer: CustomerRecord | null }>();
const emit = defineEmits<{ saved: [] }>();
const open = defineModel<boolean>({ required: true });

const editing = computed(() => props.customer !== null);

const form = useForm({
  code: props.customer?.code ?? "",
  name: props.customer?.name ?? "",
  phone: props.customer?.phone ?? "",
  email: props.customer?.email ?? "",
  address: props.customer?.address ?? "",
});

const activeValue = ref(
  props.customer?.is_active === false ? "nonaktif" : "aktif",
);
const error = ref<string | null>(null);

function handleSubmit() {
  error.value = null;

  const cleanCode = form.code.trim().toUpperCase();
  const cleanName = form.name.trim();
  const cleanPhone = form.phone.trim() || null;
  const cleanEmail = form.email.trim() || null;
  const cleanAddress = form.address.trim() || null;

  if (!cleanCode) {
    error.value = "Kode pelanggan wajib diisi.";
    return;
  }
  if (cleanCode.length > 32) {
    error.value = "Kode pelanggan maksimal 32 karakter.";
    return;
  }
  if (!cleanName) {
    error.value = "Nama pelanggan wajib diisi.";
    return;
  }
  if (cleanName.length > 160) {
    error.value = "Nama pelanggan maksimal 160 karakter.";
    return;
  }
  if (cleanEmail && !EMAIL_PATTERN.test(cleanEmail)) {
    error.value = "Format email pelanggan tidak valid.";
    return;
  }

  const payload: Record<string, string | boolean | null> = {
    code: cleanCode,
    name: cleanName,
    phone: cleanPhone,
    email: cleanEmail,
    address: cleanAddress,
  };

  if (props.customer) {
    payload.is_active = activeValue.value === "aktif";
  }

  form.transform(() => payload);

  if (props.customer) {
    form.patch(`/pelanggan/${props.customer.id}`, {
      preserveScroll: true,
      onSuccess: () => emit("saved"),
    });
    return;
  }

  form.post("/pelanggan", {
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
          {{ customer ? "Ubah Pelanggan" : "Tambah Pelanggan" }}
        </DialogTitle>
        <DialogDescription>
          {{
            customer
              ? `Perbarui data ${customer.code}. Riwayat order tetap tersimpan.`
              : "Pelanggan baru langsung dapat dipilih saat membuat perintah produksi."
          }}
        </DialogDescription>
      </DialogHeader>

      <form novalidate @submit.prevent="handleSubmit">
        <div class="material-form-grid">
          <Field
            label="Kode Pelanggan"
            html-for="customer-code"
            required
            hint="Huruf kecil akan diubah menjadi huruf besar."
            :error="form.errors.code"
          >
            <Input
              id="customer-code"
              v-model="form.code"
              :invalid="Boolean(form.errors.code)"
              :maxlength="32"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="CUST-001"
              @blur="form.code = form.code.trim().toUpperCase()"
            />
          </Field>

          <Field
            label="Nama Pelanggan"
            html-for="customer-name"
            required
            :error="form.errors.name"
          >
            <Input
              id="customer-name"
              v-model="form.name"
              :invalid="Boolean(form.errors.name)"
              :maxlength="160"
              :disabled="form.processing"
              placeholder="Toko Denim Jaya"
            />
          </Field>

          <Field
            label="Telepon"
            html-for="customer-phone"
            :error="form.errors.phone"
          >
            <Input
              id="customer-phone"
              v-model="form.phone"
              :invalid="Boolean(form.errors.phone)"
              :maxlength="32"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="0812-1111-2201"
            />
          </Field>

          <Field
            label="Email"
            html-for="customer-email"
            :error="form.errors.email"
          >
            <Input
              id="customer-email"
              v-model="form.email"
              type="email"
              :invalid="Boolean(form.errors.email)"
              :maxlength="255"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="pelanggan@contoh.id"
            />
          </Field>

          <Field
            label="Alamat"
            html-for="customer-address"
            class="material-form-wide"
            :error="form.errors.address"
          >
            <Textarea
              id="customer-address"
              v-model="form.address"
              :invalid="Boolean(form.errors.address)"
              :maxlength="500"
              :rows="3"
              :disabled="form.processing"
              placeholder="Alamat lengkap pelanggan"
            />
          </Field>

          <Field
            v-if="editing"
            label="Status Pelanggan"
            html-for="customer-active"
            hint="Pelanggan nonaktif tetap menyimpan riwayat order, tetapi tidak muncul di pilihan order baru."
          >
            <Select v-model="activeValue">
              <SelectTrigger
                id="customer-active"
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
            {{ customer ? "Simpan Perubahan" : "Tambah Pelanggan" }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
