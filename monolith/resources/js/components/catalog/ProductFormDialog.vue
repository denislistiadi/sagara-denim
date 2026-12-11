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
import type { ProductRecord } from "@/types";

const props = defineProps<{ product: ProductRecord | null }>();
const emit = defineEmits<{ saved: [] }>();
const open = defineModel<boolean>({ required: true });

const editing = computed(() => props.product !== null);

const form = useForm({
  code: props.product?.code ?? "",
  name: props.product?.name ?? "",
  size: props.product?.size ?? "",
  color: props.product?.color ?? "",
  description: props.product?.description ?? "",
});

const activeValue = ref(
  props.product?.is_active === false ? "nonaktif" : "aktif",
);
const error = ref<string | null>(null);

function handleSubmit() {
  error.value = null;

  const cleanCode = form.code.trim().toUpperCase();
  const cleanName = form.name.trim();
  const cleanSize = form.size.trim() || null;
  const cleanColor = form.color.trim() || null;
  const cleanDescription = form.description.trim() || null;

  if (!cleanCode) {
    error.value = "Kode produk wajib diisi.";
    return;
  }
  if (cleanCode.length > 32) {
    error.value = "Kode produk maksimal 32 karakter.";
    return;
  }
  if (!cleanName) {
    error.value = "Nama produk wajib diisi.";
    return;
  }
  if (cleanName.length > 160) {
    error.value = "Nama produk maksimal 160 karakter.";
    return;
  }
  if (cleanSize && cleanSize.length > 16) {
    error.value = "Ukuran maksimal 16 karakter.";
    return;
  }
  if (cleanColor && cleanColor.length > 64) {
    error.value = "Warna maksimal 64 karakter.";
    return;
  }

  const payload: Record<string, string | boolean | null> = {
    code: cleanCode,
    name: cleanName,
    size: cleanSize,
    color: cleanColor,
    description: cleanDescription,
  };

  if (props.product) {
    payload.is_active = activeValue.value === "aktif";
  }

  form.transform(() => payload);

  if (props.product) {
    form.patch(`/produk/${props.product.id}`, {
      preserveScroll: true,
      onSuccess: () => emit("saved"),
    });
    return;
  }

  form.post("/produk", {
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
          {{ product ? "Ubah Produk" : "Tambah Produk" }}
        </DialogTitle>
        <DialogDescription>
          {{
            product
              ? `Perbarui data ${product.code}. Riwayat order tetap tersimpan.`
              : "Model produk baru langsung dapat dipilih saat membuat perintah produksi."
          }}
        </DialogDescription>
      </DialogHeader>

      <form novalidate @submit.prevent="handleSubmit">
        <div class="material-form-grid">
          <Field
            label="Kode Produk"
            html-for="product-code"
            required
            hint="Huruf kecil akan diubah menjadi huruf besar."
            :error="form.errors.code"
          >
            <Input
              id="product-code"
              v-model="form.code"
              :invalid="Boolean(form.errors.code)"
              :maxlength="32"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="MDL-SLIM-32"
              @blur="form.code = form.code.trim().toUpperCase()"
            />
          </Field>

          <Field
            label="Nama Produk"
            html-for="product-name"
            required
            :error="form.errors.name"
          >
            <Input
              id="product-name"
              v-model="form.name"
              :invalid="Boolean(form.errors.name)"
              :maxlength="160"
              :disabled="form.processing"
              placeholder="Jeans Slim Fit"
            />
          </Field>

          <Field
            label="Ukuran"
            html-for="product-size"
            :error="form.errors.size"
          >
            <Input
              id="product-size"
              v-model="form.size"
              :invalid="Boolean(form.errors.size)"
              :maxlength="16"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="32"
            />
          </Field>

          <Field
            label="Warna"
            html-for="product-color"
            :error="form.errors.color"
          >
            <Input
              id="product-color"
              v-model="form.color"
              :invalid="Boolean(form.errors.color)"
              :maxlength="64"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="Indigo"
            />
          </Field>

          <Field
            label="Deskripsi"
            html-for="product-description"
            class="material-form-wide"
            :error="form.errors.description"
          >
            <Textarea
              id="product-description"
              v-model="form.description"
              :invalid="Boolean(form.errors.description)"
              :maxlength="500"
              :rows="3"
              :disabled="form.processing"
              placeholder="Catatan model, bahan, atau detail jahitan"
            />
          </Field>

          <Field
            v-if="editing"
            label="Status Produk"
            html-for="product-active"
            hint="Produk nonaktif tetap menyimpan riwayat order, tetapi tidak muncul di pilihan item baru."
          >
            <Select v-model="activeValue">
              <SelectTrigger
                id="product-active"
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
            {{ product ? "Simpan Perubahan" : "Tambah Produk" }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
