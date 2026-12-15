<script setup lang="ts">
import { mdiLockOutline, mdiPlus, mdiTrashCanOutline } from "@mdi/js";
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId } from "vue";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import Combobox, {
  type ComboboxOption,
} from "@/components/ui/Combobox.vue";
import DatePicker from "@/components/ui/DatePicker.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import Input from "@/components/ui/Input.vue";
import Label from "@/components/ui/Label.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import Textarea from "@/components/ui/Textarea.vue";
import type { SessionUser } from "@/lib/auth";
import { PRIORITY_OPTIONS } from "@/lib/labels";
import { firstFormError } from "@/lib/orders";
import { canEditItems } from "@/lib/workflow";
import type {
  CustomerSummary,
  Priority,
  ProductSummary,
  ProductionOrderDetail,
  UserSummary,
} from "@/types";

interface FormItem {
  key: string;
  productId: string;
  quantity: string;
  notes: string;
}

type ItemPayload = {
  product_id: string;
  quantity: number;
  notes: string | null;
};

const DEFAULT_QUANTITY = "50";

const props = defineProps<{
  order: ProductionOrderDetail | null;
  customers: CustomerSummary[];
  products: ProductSummary[];
  users: UserSummary[];
  currentUser: SessionUser | null;
}>();

const emit = defineEmits<{ saved: [mode: "create" | "edit"] }>();
const open = defineModel<boolean>({ required: true });

const formId = useId().replace(/:/g, "");
const itemCounter = ref(0);
const localError = ref<string | null>(null);

const form = useForm({
  customer_id: props.order?.customer?.id ?? "",
  pic_id: props.order
    ? (props.order.pic?.id ?? "")
    : (props.currentUser?.id ?? ""),
  priority: props.order?.priority ?? ("normal" as Priority),
  deadline: props.order?.deadline ?? "",
  notes: props.order?.notes ?? "",
});

function newItem(): FormItem {
  itemCounter.value += 1;

  return {
    key: `item-${itemCounter.value}`,
    productId: "",
    quantity: DEFAULT_QUANTITY,
    notes: "",
  };
}

const items = ref<FormItem[]>(
  props.order
    ? props.order.items.map((item, index) => ({
        key: `existing-${item.id}-${index}`,
        productId: item.product.id,
        quantity: String(item.quantity),
        notes: item.notes ?? "",
      }))
    : [newItem()],
);

const itemsLocked = computed(() =>
  props.order ? !canEditItems(props.order) : false,
);
const generalError = computed(
  () => localError.value ?? firstFormError(form.errors),
);

const customerOptions = computed<ComboboxOption[]>(() =>
  props.customers.map((customer) => ({
    value: customer.id,
    label: customer.name,
    description: customer.code,
  })),
);

const userOptions = computed<ComboboxOption[]>(() =>
  props.users.map((user) => ({
    value: user.id,
    label: user.name,
    description:
      user.role === "admin"
        ? "Admin Produksi"
        : user.role === "qc"
          ? "QC"
          : "Operator Produksi",
  })),
);

const productOptions = computed<ComboboxOption[]>(() =>
  props.products.map((product) => ({
    value: product.id,
    label: product.name,
    description: [product.code, product.size, product.color]
      .filter(Boolean)
      .join(" · "),
  })),
);

const totalQuantity = computed(() =>
  items.value.reduce((total, item) => {
    const quantity = Number(item.quantity);

    return total + (Number.isFinite(quantity) && quantity > 0 ? quantity : 0);
  }, 0),
);

function updateItem(key: string, patch: Partial<FormItem>) {
  items.value = items.value.map((item) =>
    item.key === key ? { ...item, ...patch } : item,
  );
}

function removeItem(key: string) {
  if (items.value.length === 1) {
    return;
  }

  items.value = items.value.filter((item) => item.key !== key);
}

function addItem() {
  items.value = [...items.value, newItem()];
}

function handlePriority(value: string | undefined) {
  form.priority = (value ?? "normal") as Priority;
}

function handleSubmit() {
  localError.value = null;
  form.clearErrors();

  if (!itemsLocked.value) {
    if (items.value.length === 0) {
      localError.value = "Tambahkan minimal satu item model.";
      return;
    }

    if (items.value.some((item) => !item.productId)) {
      localError.value = "Pilih model produk untuk setiap item.";
      return;
    }

    const productIds = items.value.map((item) => item.productId);
    if (new Set(productIds).size !== productIds.length) {
      localError.value =
        "Model produk tidak boleh duplikat dalam satu perintah.";
      return;
    }

    if (
      items.value.some((item) => {
        const quantity = Number(item.quantity);

        return !Number.isInteger(quantity) || quantity <= 0;
      })
    ) {
      localError.value =
        "Jumlah setiap item harus bilangan bulat lebih dari nol.";
      return;
    }
  }

  const itemPayload: ItemPayload[] = items.value.map((item) => ({
    product_id: item.productId,
    quantity: Number(item.quantity),
    notes: item.notes.trim() || null,
  }));

  const headerPayload = {
    customer_id: form.customer_id || null,
    pic_id: form.pic_id || null,
    priority: form.priority,
    deadline: form.deadline || null,
    notes: form.notes.trim() || null,
  };

  if (props.order) {
    form.transform(() =>
      itemsLocked.value
        ? headerPayload
        : { ...headerPayload, items: itemPayload },
    );
    form.patch(`/perintah-produksi/${props.order.id}`, {
      preserveScroll: true,
      onSuccess: () => emit("saved", "edit"),
    });
    return;
  }

  form.transform(() => ({ ...headerPayload, items: itemPayload }));
  form.post("/perintah-produksi", {
    preserveScroll: true,
    onSuccess: () => emit("saved", "create"),
  });
}
</script>

<template>
  <Dialog v-model="open">
    <DialogContent class="order-form-dialog">
      <DialogHeader>
        <DialogTitle>
          {{ order ? "Ubah Perintah Produksi" : "Buat Perintah Produksi" }}
        </DialogTitle>
        <DialogDescription>
          {{
            order
              ? `Perbarui data header dan item untuk ${order.code}.`
              : "Perintah baru akan masuk ke tahap Menunggu dengan kode otomatis."
          }}
        </DialogDescription>
      </DialogHeader>

      <form class="dialog-form" novalidate @submit.prevent="handleSubmit">
        <div class="dialog-form-grid">
          <div class="dialog-field">
            <Label :for="`${formId}-customer`">Pelanggan</Label>
            <Combobox
              :id="`${formId}-customer`"
              v-model="form.customer_id"
              :options="customerOptions"
              placeholder="Stok internal (tanpa pelanggan)"
              search-placeholder="Cari pelanggan..."
              empty-message="Pelanggan tidak ditemukan."
              aria-label="Pilih pelanggan"
            />
          </div>

          <div class="dialog-field">
            <Label :for="`${formId}-pic`">PIC Produksi</Label>
            <Combobox
              :id="`${formId}-pic`"
              v-model="form.pic_id"
              :options="userOptions"
              placeholder="Belum ditentukan"
              search-placeholder="Cari PIC..."
              empty-message="Pengguna tidak ditemukan."
              aria-label="Pilih PIC produksi"
            />
          </div>

          <div class="dialog-field">
            <Label :for="`${formId}-priority`">Prioritas</Label>
            <Select
              :model-value="form.priority"
              @update:model-value="handlePriority"
            >
              <SelectTrigger
                :id="`${formId}-priority`"
                aria-label="Prioritas"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="option in PRIORITY_OPTIONS"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ option.label }}
                </SelectItem>
              </SelectContent>
            </Select>
          </div>

          <div class="dialog-field">
            <Label :for="`${formId}-deadline`">Deadline</Label>
            <DatePicker
              :id="`${formId}-deadline`"
              v-model="form.deadline"
              placeholder="Tanpa deadline"
              aria-label="Pilih deadline perintah produksi"
            />
          </div>

          <div class="dialog-field dialog-field-full">
            <Label :for="`${formId}-notes`">Catatan</Label>
            <Textarea
              :id="`${formId}-notes`"
              v-model="form.notes"
              :rows="2"
              placeholder="Bahan, warna, atau detail produksi lainnya..."
            />
          </div>
        </div>

        <div class="order-items-section">
          <div class="order-items-head">
            <div>
              <h3>Item Model</h3>
              <p>
                {{
                  itemsLocked
                    ? "Item dikunci karena produksi sudah berjalan."
                    : "Minimal satu model. Total dihitung otomatis."
                }}
              </p>
            </div>
            <Button
              type="button"
              variant="secondary"
              size="sm"
              :disabled="itemsLocked"
              @click="addItem"
            >
              <Icon :path="mdiPlus" :size="16" />
              Tambah model
            </Button>
          </div>

          <div v-if="itemsLocked" class="order-items-lock">
            <Icon :path="mdiLockOutline" :size="18" />
            <p>
              Item dikunci karena produksi sudah berjalan. Data header seperti
              pelanggan, prioritas, deadline, dan catatan masih dapat diubah.
            </p>
          </div>

          <div class="order-item-list">
            <div
              v-for="(item, index) in items"
              :key="item.key"
              :class="
                itemsLocked
                  ? 'order-item-row order-item-row-locked'
                  : 'order-item-row'
              "
            >
              <div class="order-item-index" aria-hidden="true">
                {{ index + 1 }}
              </div>

              <div class="order-item-product">
                <Label :for="`item-product-${item.key}`">Model</Label>
                <Combobox
                  :id="`item-product-${item.key}`"
                  :model-value="item.productId"
                  :options="productOptions"
                  placeholder="Pilih model produk"
                  search-placeholder="Cari model..."
                  empty-message="Model tidak ditemukan."
                  :aria-label="`Model item ${index + 1}`"
                  :disabled="itemsLocked"
                  @update:model-value="
                    (value) => updateItem(item.key, { productId: value })
                  "
                />
              </div>

              <div class="order-item-quantity">
                <Label :for="`item-quantity-${item.key}`">Jumlah</Label>
                <Input
                  :id="`item-quantity-${item.key}`"
                  :model-value="item.quantity"
                  type="number"
                  :min="1"
                  :step="1"
                  suffix="pcs"
                  required
                  :disabled="itemsLocked"
                  @update:model-value="
                    (value) => updateItem(item.key, { quantity: value })
                  "
                />
              </div>

              <div class="order-item-notes">
                <Label :for="`item-notes-${item.key}`">Catatan item</Label>
                <Input
                  :id="`item-notes-${item.key}`"
                  :model-value="item.notes"
                  placeholder="Opsional"
                  :disabled="itemsLocked"
                  @update:model-value="
                    (value) => updateItem(item.key, { notes: value })
                  "
                />
              </div>

              <button
                type="button"
                class="order-item-remove"
                :disabled="itemsLocked || items.length === 1"
                :aria-label="`Hapus item ${index + 1}`"
                @click="removeItem(item.key)"
              >
                <Icon :path="mdiTrashCanOutline" :size="17" />
              </button>
            </div>
          </div>

          <div class="order-items-total">
            <span>Total quantity</span>
            <strong>{{ totalQuantity.toLocaleString("id-ID") }} pcs</strong>
          </div>
        </div>

        <p v-if="generalError" class="order-form-error" role="alert">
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
            {{ form.processing ? "Menyimpan..." : "Simpan Perintah" }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
