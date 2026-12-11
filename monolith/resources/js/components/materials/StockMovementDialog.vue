<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import Button from "@/components/ui/Button.vue";
import Combobox, {
  type ComboboxOption,
} from "@/components/ui/Combobox.vue";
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
import { formatQuantity } from "@/lib/format";
import {
  STOCK_MOVEMENT_LABELS,
  STOCK_MOVEMENT_OPTIONS,
} from "@/lib/labels";
import {
  canAdjustStock,
  fetchProductionOrderOptions,
  firstFormError,
  toNumber,
} from "@/lib/materials";
import type {
  MaterialDetail,
  ProductionOrderOption,
  StockMovementType,
  UserRole,
} from "@/types";

const DECIMAL_PATTERN = /^\d+(?:[.,]\d{1,2})?$/;
const MAX_STOCK = 9_999_999_999.99;

const props = defineProps<{
  material: MaterialDetail;
  initialType: StockMovementType;
  role?: UserRole;
}>();

const emit = defineEmits<{ saved: []; close: [] }>();

const formId = useId().replace(/:/g, "");
const open = ref(true);
const error = ref<string | null>(null);
const orders = ref<ProductionOrderOption[]>([]);
const ordersLoading = ref(false);
const ordersError = ref<string | null>(null);
let ordersLoaded = false;

const form = useForm({
  movement_type: props.initialType as StockMovementType,
  quantity: "",
  target_stock: props.material.stock_qty,
  note: "",
  production_order_id: "",
});

watch(open, (value) => {
  if (!value) {
    emit("close");
  }
});

const allowAdjust = computed(() => canAdjustStock(props.role));
const typeOptions = computed(() =>
  allowAdjust.value
    ? STOCK_MOVEMENT_OPTIONS
    : STOCK_MOVEMENT_OPTIONS.filter(
        (option) => option.value !== "penyesuaian",
      ),
);

const orderOptions = computed<ComboboxOption[]>(() =>
  orders.value.map((order) => ({
    value: order.id,
    label: `${order.code} · ${order.model_summary}`,
    description: order.customer?.name ?? "Stok internal",
  })),
);

const currentStock = computed(() => toNumber(props.material.stock_qty));

function normalizeDecimal(value: string): string {
  return value.trim().replace(",", ".");
}

function parseDecimal(value: string): number {
  return Number(normalizeDecimal(value));
}

function isDecimal(value: string): boolean {
  if (!DECIMAL_PATTERN.test(value.trim())) {
    return false;
  }

  const parsed = parseDecimal(value);
  return Number.isFinite(parsed) && parsed >= 0 && parsed <= MAX_STOCK;
}

const quantityValue = computed(() =>
  isDecimal(form.quantity) ? parseDecimal(form.quantity) : 0,
);
const targetValue = computed(() =>
  isDecimal(form.target_stock) ? parseDecimal(form.target_stock) : 0,
);
const previewStock = computed(() => {
  if (form.movement_type === "masuk") {
    return currentStock.value + quantityValue.value;
  }

  if (form.movement_type === "keluar") {
    return currentStock.value - quantityValue.value;
  }

  return targetValue.value;
});
const previewInvalid = computed(() => previewStock.value < 0);

const generalError = computed(
  () => error.value ?? firstFormError(form.errors),
);

async function loadOrders() {
  if (ordersLoaded || ordersLoading.value) {
    return;
  }

  ordersLoading.value = true;
  ordersError.value = null;

  try {
    orders.value = await fetchProductionOrderOptions();
    ordersLoaded = true;
  } catch (loadError) {
    ordersError.value =
      loadError instanceof Error
        ? loadError.message
        : "Daftar perintah produksi gagal dimuat.";
  } finally {
    ordersLoading.value = false;
  }
}

watch(
  () => form.movement_type,
  (type) => {
    error.value = null;
    form.clearErrors();

    if (type === "keluar") {
      void loadOrders();
    }
  },
  { immediate: true },
);

function handleSubmit() {
  error.value = null;

  if (!allowAdjust.value && form.movement_type === "penyesuaian") {
    error.value = "Anda tidak memiliki akses ke sumber daya ini.";
    return;
  }

  if (form.movement_type === "penyesuaian") {
    if (!isDecimal(form.target_stock)) {
      error.value =
        "Target stok harus angka nol atau lebih, maksimal 2 desimal.";
      return;
    }
    if (form.note.trim().length < 3) {
      error.value = "Alasan penyesuaian wajib diisi minimal 3 karakter.";
      return;
    }
  } else {
    if (!isDecimal(form.quantity) || quantityValue.value <= 0) {
      error.value = "Jumlah harus angka lebih dari nol, maksimal 2 desimal.";
      return;
    }
    if (
      form.movement_type === "keluar" &&
      quantityValue.value > currentStock.value
    ) {
      error.value = `Stok tidak cukup. Sisa stok ${formatQuantity(
        props.material.stock_qty,
      )} ${props.material.unit}.`;
      return;
    }
  }

  if (form.note.trim().length > 1_000) {
    error.value = "Catatan maksimal 1.000 karakter.";
    return;
  }

  const payload: Record<string, string | null> = {
    movement_type: form.movement_type,
    note: form.note.trim() || null,
  };

  if (form.movement_type === "penyesuaian") {
    payload.target_stock = normalizeDecimal(form.target_stock);
  } else {
    payload.quantity = normalizeDecimal(form.quantity);
  }

  if (form.movement_type === "keluar" && form.production_order_id !== "") {
    payload.production_order_id = form.production_order_id;
  }

  form.transform(() => payload);
  form.post(`/bahan/${props.material.id}/movements`, {
    preserveScroll: true,
    onSuccess: () => emit("saved"),
  });
}
</script>

<template>
  <Dialog v-model="open">
    <DialogContent class="stock-movement-dialog">
      <DialogHeader>
        <DialogTitle>Catat Mutasi Stok</DialogTitle>
        <DialogDescription>
          {{ material.name }} · saldo saat ini
          {{ formatQuantity(material.stock_qty) }} {{ material.unit }}. Setiap
          perubahan saldo tercatat permanen di riwayat.
        </DialogDescription>
      </DialogHeader>

      <form novalidate @submit.prevent="handleSubmit">
        <div class="material-form-grid">
          <Field
            label="Tipe Mutasi"
            :html-for="`${formId}-type`"
            required
            hint="Stok masuk dan keluar mengubah saldo sesuai jumlah."
            :error="form.errors.movement_type"
          >
            <Select v-model="form.movement_type">
              <SelectTrigger
                :id="`${formId}-type`"
                :invalid="Boolean(form.errors.movement_type)"
                :disabled="form.processing"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="option in typeOptions"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ option.label }}
                </SelectItem>
              </SelectContent>
            </Select>
          </Field>

          <Field
            v-if="form.movement_type === 'penyesuaian'"
            label="Target Stok"
            :html-for="`${formId}-target`"
            required
            hint="Saldo akan disamakan dengan nilai ini."
            :error="form.errors.target_stock"
          >
            <Input
              :id="`${formId}-target`"
              v-model="form.target_stock"
              :invalid="Boolean(form.errors.target_stock)"
              inputmode="decimal"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="0"
            />
          </Field>
          <Field
            v-else
            label="Jumlah"
            :html-for="`${formId}-quantity`"
            required
            :hint="`Dalam satuan ${material.unit}.`"
            :error="form.errors.quantity"
          >
            <Input
              :id="`${formId}-quantity`"
              v-model="form.quantity"
              :invalid="Boolean(form.errors.quantity)"
              inputmode="decimal"
              autocomplete="off"
              :disabled="form.processing"
              placeholder="0"
            />
          </Field>

          <Field
            label="Catatan"
            :html-for="`${formId}-note`"
            :required="form.movement_type === 'penyesuaian'"
            :hint="
              form.movement_type === 'penyesuaian'
                ? 'Wajib diisi, misalnya hasil stock opname.'
                : 'Opsional, misalnya penerimaan supplier atau pemakaian cutting.'
            "
            class="stock-movement-note"
            :error="form.errors.note"
          >
            <Textarea
              :id="`${formId}-note`"
              v-model="form.note"
              :invalid="Boolean(form.errors.note)"
              :rows="3"
              :maxlength="1000"
              :disabled="form.processing"
              :placeholder="
                form.movement_type === 'penyesuaian'
                  ? 'Hasil stock opname'
                  : 'Pemakaian produksi'
              "
            />
          </Field>

          <Field
            v-if="form.movement_type === 'keluar'"
            label="Tautkan ke Perintah Produksi"
            :html-for="`${formId}-order`"
            :hint="
              ordersError ??
              'Opsional. Tautan hanya referensi, stok tidak dipotong otomatis.'
            "
            :error="form.errors.production_order_id"
          >
            <Combobox
              :id="`${formId}-order`"
              v-model="form.production_order_id"
              :options="orderOptions"
              :placeholder="
                ordersLoading
                  ? 'Memuat perintah produksi...'
                  : 'Pilih perintah produksi'
              "
              search-placeholder="Cari kode atau model..."
              empty-message="Perintah produksi tidak ditemukan."
              :disabled="form.processing || ordersLoading"
              :invalid="Boolean(form.errors.production_order_id)"
              clearable
            />
          </Field>
        </div>

        <div
          :class="
            previewInvalid
              ? 'stock-movement-preview stock-movement-preview-invalid'
              : 'stock-movement-preview'
          "
        >
          <span>Saldo setelah mutasi</span>
          <strong>
            {{ formatQuantity(previewStock) }} {{ material.unit }}
          </strong>
          <span class="stock-movement-preview-type">
            {{ STOCK_MOVEMENT_LABELS[form.movement_type] }}
          </span>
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
            Simpan Mutasi
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
