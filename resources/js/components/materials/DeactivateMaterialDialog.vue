<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@/components/ui/Button.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import { formatQuantity } from "@/lib/format";
import { firstFormError } from "@/lib/materials";
import type { MaterialSummary } from "@/types";

type MaterialStatusRecord = MaterialSummary & { movement_count?: number };

const props = defineProps<{ material: MaterialStatusRecord }>();
const emit = defineEmits<{ saved: [] }>();
const open = defineModel<boolean>({ required: true });

const activating = computed(() => !props.material.is_active);
const form = useForm({ is_active: !props.material.is_active });

const error = computed(() => firstFormError(form.errors));

function handleOpenChange(next: boolean | undefined) {
  if (form.processing && next === false) {
    return;
  }

  open.value = next ?? false;
}

function handleConfirm() {
  form.transform(() => ({ is_active: !props.material.is_active }));
  form.patch(`/bahan/${props.material.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      open.value = false;
      emit("saved");
    },
  });
}
</script>

<template>
  <Dialog :model-value="open" @update:model-value="handleOpenChange">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>
          {{ activating ? "Aktifkan bahan kembali?" : "Nonaktifkan bahan?" }}
        </DialogTitle>
        <DialogDescription>
          <template v-if="activating">
            {{ material.sku }} akan dapat menerima mutasi stok lagi. Saldo saat
            ini {{ formatQuantity(material.stock_qty) }} {{ material.unit }}.
          </template>
          <template v-else>
            {{ material.sku }} akan hilang dari daftar aktif dan tidak dapat
            menerima mutasi stok. Saldo
            {{ formatQuantity(material.stock_qty) }} {{ material.unit }} serta
            seluruh riwayatnya tetap tersimpan.
          </template>
        </DialogDescription>
      </DialogHeader>

      <p v-if="error" class="material-form-error" role="alert">
        {{ error }}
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
        <Button
          type="button"
          :variant="activating ? 'primary' : 'danger'"
          :loading="form.processing"
          @click="handleConfirm"
        >
          {{ activating ? "Aktifkan" : "Nonaktifkan" }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
