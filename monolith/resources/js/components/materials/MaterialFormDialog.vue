<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId } from "vue";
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
import { firstFormError } from "@/lib/materials";
import type { MaterialSummary } from "@/types";

type MaterialFormRecord = MaterialSummary & { movement_count?: number };

const UNIT_SUGGESTIONS = ["meter", "roll", "pcs", "kg", "liter"] as const;
const DECIMAL_PATTERN = /^\d+(?:[.,]\d{1,2})?$/;
const MAX_STOCK = 9_999_999_999.99;

const props = defineProps<{
  material: MaterialFormRecord | null;
  categories: string[];
}>();

const emit = defineEmits<{ saved: [] }>();
const open = defineModel<boolean>({ required: true });

const formId = useId().replace(/:/g, "");
const editing = computed(() => props.material !== null);
const locked = computed(
  () => Boolean(props.material && (props.material.movement_count ?? 0) > 0),
);

const form = useForm({
  sku: props.material?.sku ?? "",
  name: props.material?.name ?? "",
  category: props.material?.category ?? "",
  unit: props.material?.unit ?? "",
  minimum_stock: props.material?.minimum_stock ?? "0",
  initial_stock: "0",
  is_active: props.material?.is_active ?? true,
});

const activeValue = ref(
  props.material?.is_active === false ? "nonaktif" : "aktif",
);
const error = ref<string | null>(null);

function normalizeDecimal(value: string): string {
  return value.trim().replace(",", ".");
}

function isDecimal(value: string): boolean {
  if (!DECIMAL_PATTERN.test(value.trim())) {
    return false;
  }

  const parsed = Number(normalizeDecimal(value));
  return Number.isFinite(parsed) && parsed >= 0 && parsed <= MAX_STOCK;
}

function handleSubmit() {
  error.value = null;

  const cleanSku = form.sku.trim().toUpperCase();
  const cleanName = form.name.trim();
  const cleanCategory = form.category.trim();
  const cleanUnit = form.unit.trim();

  if (!cleanSku) {
    error.value = "SKU wajib diisi.";
    return;
  }
  if (cleanSku.length > 32) {
    error.value = "SKU maksimal 32 karakter.";
    return;
  }
  if (!cleanName) {
    error.value = "Nama bahan wajib diisi.";
    return;
  }
  if (cleanName.length > 160) {
    error.value = "Nama bahan maksimal 160 karakter.";
    return;
  }
  if (!cleanCategory) {
    error.value = "Kategori wajib diisi.";
    return;
  }
  if (cleanCategory.length > 80) {
    error.value = "Kategori maksimal 80 karakter.";
    return;
  }
  if (!cleanUnit) {
    error.value = "Satuan wajib diisi.";
    return;
  }
  if (cleanUnit.length > 16) {
    error.value = "Satuan maksimal 16 karakter.";
    return;
  }
  if (!isDecimal(form.minimum_stock)) {
    error.value = "Minimum stok harus angka nol atau lebih, maksimal 2 desimal.";
    return;
  }
  if (!editing.value && !isDecimal(form.initial_stock)) {
    error.value = "Stok awal harus angka nol atau lebih, maksimal 2 desimal.";
    return;
  }

  if (props.material) {
    const payload: Record<string, string | boolean | null> = {
      name: cleanName,
      category: cleanCategory,
      minimum_stock: normalizeDecimal(form.minimum_stock),
      is_active: activeValue.value === "aktif",
    };

    if (!locked.value) {
      payload.sku = cleanSku;
      payload.unit = cleanUnit;
    }

    form.transform(() => payload);
    form.patch(`/bahan/${props.material.id}`, {
      preserveScroll: true,
      onSuccess: () => emit("saved"),
    });
    return;
  }

  form.transform(() => ({
    sku: cleanSku,
    name: cleanName,
    category: cleanCategory,
    unit: cleanUnit,
    minimum_stock: normalizeDecimal(form.minimum_stock),
    initial_stock: normalizeDecimal(form.initial_stock),
  }));
  form.post("/bahan", {
    preserveScroll: true,
    onSuccess: () => emit("saved"),
  });
}

const generalError = computed(
  () => error.value ?? firstFormError(form.errors),
);
</script>

<template>
  <Dialog v-model="open">
    <DialogContent class="material-form-dialog">
      <DialogHeader>
        <DialogTitle>
          {{ material ? "Ubah Bahan" : "Tambah Bahan" }}
        </DialogTitle>
        <DialogDescription>
          {{
            material
              ? `Perbarui master ${material.sku}. Saldo stok hanya berubah lewat mutasi.`
              : "Bahan baru langsung masuk daftar inventori. Stok awal akan dicatat sebagai mutasi masuk."
          }}
        </DialogDescription>
      </DialogHeader>

      <form novalidate @submit.prevent="handleSubmit">
        <div class="material-form-grid">
          <Field
            label="SKU"
            :html-for="`${formId}-sku`"
            required
            :hint="
              locked
                ? 'SKU dan satuan terkunci karena sudah ada mutasi stok.'
                : 'Huruf kecil akan diubah menjadi huruf besar.'
            "
            :error="form.errors.sku"
          >
            <Input
              :id="`${formId}-sku`"
              v-model="form.sku"
              :invalid="Boolean(form.errors.sku)"
              :maxlength="32"
              autocomplete="off"
              :disabled="form.processing || locked"
              placeholder="MTL-DNM-14"
              @blur="form.sku = form.sku.trim().toUpperCase()"
            />
          </Field>

          <Field
            label="Nama Bahan"
            :html-for="`${formId}-name`"
            required
            :error="form.errors.name"
          >
            <Input
              :id="`${formId}-name`"
              v-model="form.name"
              :invalid="Boolean(form.errors.name)"
              :maxlength="160"
              :disabled="form.processing"
              placeholder="Denim Raw 14 oz"
            />
          </Field>

          <Field
            label="Kategori"
            :html-for="`${formId}-category`"
            required
            hint="Pilih kategori yang sudah ada atau ketik kategori baru."
            :error="form.errors.category"
          >
            <Input
              :id="`${formId}-category`"
              v-model="form.category"
              :invalid="Boolean(form.errors.category)"
              :maxlength="80"
              :list="`${formId}-categories`"
              :disabled="form.processing"
              placeholder="Kain"
            />
            <datalist :id="`${formId}-categories`">
              <option v-for="item in categories" :key="item" :value="item" />
            </datalist>
          </Field>

          <Field
            label="Satuan"
            :html-for="`${formId}-unit`"
            required
            :hint="
              locked
                ? 'SKU dan satuan terkunci karena sudah ada mutasi stok.'
                : 'Contoh: meter, roll, pcs, kg, liter.'
            "
            :error="form.errors.unit"
          >
            <Input
              :id="`${formId}-unit`"
              v-model="form.unit"
              :invalid="Boolean(form.errors.unit)"
              :maxlength="16"
              :list="`${formId}-units`"
              :disabled="form.processing || locked"
              placeholder="meter"
            />
            <datalist :id="`${formId}-units`">
              <option
                v-for="item in UNIT_SUGGESTIONS"
                :key="item"
                :value="item"
              />
            </datalist>
          </Field>

          <Field
            label="Minimum Stok"
            :html-for="`${formId}-minimum`"
            required
            hint="Batas peringatan restock. Boleh 0 jika tanpa batas."
            :error="form.errors.minimum_stock"
          >
            <Input
              :id="`${formId}-minimum`"
              v-model="form.minimum_stock"
              :invalid="Boolean(form.errors.minimum_stock)"
              inputmode="decimal"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="120.00"
            />
          </Field>

          <Field
            v-if="!editing"
            label="Stok Awal"
            :html-for="`${formId}-initial`"
            hint="Stok awal di atas nol akan tercatat sebagai mutasi masuk."
            :error="form.errors.initial_stock"
          >
            <Input
              :id="`${formId}-initial`"
              v-model="form.initial_stock"
              :invalid="Boolean(form.errors.initial_stock)"
              inputmode="decimal"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="0"
            />
          </Field>

          <Field
            v-if="editing"
            label="Status Bahan"
            :html-for="`${formId}-active`"
            hint="Bahan nonaktif tetap menyimpan stok dan riwayat, tetapi menolak mutasi baru."
            :error="form.errors.is_active"
          >
            <Select v-model="activeValue">
              <SelectTrigger
                :id="`${formId}-active`"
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

        <p v-if="generalError" class="material-form-error" role="alert">
          {{ generalError }}
        </p>

        <DialogFooter>
          <DialogClose as-child>
            <Button
              type="button"
              variant="secondary"
              :disabled="form.processing"
            >
              Batal
            </Button>
          </DialogClose>
          <Button type="submit" :loading="form.processing">
            {{ material ? "Simpan Perubahan" : "Tambah Bahan" }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
