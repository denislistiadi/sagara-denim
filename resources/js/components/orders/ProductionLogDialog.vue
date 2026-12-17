<script setup lang="ts">
import { mdiAlertCircleOutline, mdiClipboardTextOutline } from "@mdi/js";
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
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
import Textarea from "@/components/ui/Textarea.vue";
import { todayISO } from "@/lib/date";
import { formatNumber } from "@/lib/format";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import { firstFormError } from "@/lib/orders";
import { getStageLogSummary } from "@/lib/workflow";
import type { ProductionOrderDetail } from "@/types";

const props = defineProps<{ order: ProductionOrderDetail }>();

const emit = defineEmits<{
  success: [];
  conflict: [message: string];
}>();

const open = defineModel<boolean>({ required: true });

const today = todayISO();
const error = ref<string | null>(null);

const form = useForm({
  log_date: today,
  output_qty: "",
  reject_qty: "",
  scrap_qty: "",
  notes: "",
});

const summary = computed(() => getStageLogSummary(props.order));
const stageLabel = computed(() => ORDER_STATUS_LABELS[props.order.status]);
const noRemaining = computed(() => summary.value.remaining <= 0);
const isQc = computed(() => props.order.status === "qc");

function handleOpenChange(value: boolean | undefined) {
  if (!form.processing) {
    open.value = Boolean(value);
  }
}

function handleSubmit() {
  const output = form.output_qty.trim() === "" ? 0 : Number(form.output_qty);
  const reject =
    isQc.value && form.reject_qty.trim() !== ""
      ? Number(form.reject_qty)
      : 0;
  const scrap = form.scrap_qty.trim() === "" ? 0 : Number(form.scrap_qty);

  if (
    !Number.isInteger(output) ||
    !Number.isInteger(reject) ||
    !Number.isInteger(scrap) ||
    output < 0 ||
    reject < 0 ||
    scrap < 0
  ) {
    error.value =
      "Output, reject, dan scrap harus bilangan bulat nol atau lebih.";
    return;
  }

  if (output + reject + scrap <= 0) {
    error.value = "Isi output, reject, atau scrap minimal satu kuantitas.";
    return;
  }

  if (output + reject + scrap > summary.value.remaining) {
    error.value = `Jumlah output, reject, dan scrap melebihi sisa input tahap ini (${formatNumber(
      summary.value.remaining,
    )} pcs).`;
    return;
  }

  if (!form.log_date) {
    error.value = "Tanggal log wajib diisi.";
    return;
  }

  if (form.log_date > today) {
    error.value = "Tanggal log tidak boleh melewati hari ini.";
    return;
  }

  error.value = null;
  form.clearErrors();
  form.transform(() => ({
    log_date: form.log_date,
    output_qty: output,
    reject_qty: reject,
    scrap_qty: scrap,
    notes: form.notes.trim() || null,
  }));
  form.post(`/perintah-produksi/${props.order.id}/logs`, {
    preserveScroll: true,
    onSuccess: () => {
      open.value = false;
      emit("success");
    },
    onError: (errors) => {
      if (typeof errors.conflict === "string") {
        open.value = false;
        emit("conflict", errors.conflict);
        return;
      }

      error.value = firstFormError(errors) ?? "Log produksi gagal disimpan.";
    },
  });
}
</script>

<template>
  <Dialog :model-value="open" @update:model-value="handleOpenChange">
    <DialogContent class="workflow-dialog">
      <DialogHeader>
        <DialogTitle>Catat Log Produksi</DialogTitle>
        <DialogDescription>
          {{ order.code }} · Tahap {{ stageLabel }}. Input tahap
          {{ formatNumber(summary.input) }} pcs. Output diteruskan, reject QC
          dapat dirework, dan scrap final tidak diteruskan.
        </DialogDescription>
      </DialogHeader>

      <form class="dialog-form" @submit.prevent="handleSubmit">
        <div class="production-log-stats">
          <div>
            <span>Input Tahap</span>
            <strong>{{ formatNumber(summary.input) }}</strong>
          </div>
          <div>
            <span>Output</span>
            <strong>{{ formatNumber(summary.output) }}</strong>
          </div>
          <div>
            <span>Reject</span>
            <strong>{{ formatNumber(summary.reject) }}</strong>
          </div>
          <div>
            <span>Scrap</span>
            <strong>{{ formatNumber(summary.scrap) }}</strong>
          </div>
          <div>
            <span>Terpakai</span>
            <strong>{{ formatNumber(summary.accounted) }}</strong>
          </div>
          <div class="production-log-remaining">
            <span>Sisa</span>
            <strong>{{ formatNumber(summary.remaining) }}</strong>
          </div>
        </div>

        <div
          v-if="noRemaining"
          class="workflow-callout workflow-callout-danger"
        >
          <Icon :path="mdiAlertCircleOutline" :size="18" />
          <p>
            Sisa input tahap ini sudah habis. Lanjutkan ke tahap berikutnya
            atau lakukan rework dari reject QC.
          </p>
        </div>

        <div class="dialog-form-grid">
          <div class="dialog-field">
            <Label for="log-date">Tanggal Log</Label>
            <DatePicker
              id="log-date"
              v-model="form.log_date"
              placeholder="Pilih tanggal log"
              :max="today"
              :clearable="false"
              aria-label="Pilih tanggal log produksi"
            />
          </div>

          <div class="dialog-field">
            <Label for="log-output">Output</Label>
            <Input
              id="log-output"
              v-model="form.output_qty"
              type="number"
              :min="0"
              :step="1"
              inputmode="numeric"
              placeholder="0"
              suffix="pcs"
              :disabled="noRemaining"
            />
          </div>

          <div v-if="isQc" class="dialog-field">
            <Label for="log-reject">Reject</Label>
            <Input
              id="log-reject"
              v-model="form.reject_qty"
              type="number"
              :min="0"
              :step="1"
              inputmode="numeric"
              placeholder="0"
              suffix="pcs"
              :disabled="noRemaining"
            />
          </div>

          <div class="dialog-field">
            <Label for="log-scrap">Scrap</Label>
            <Input
              id="log-scrap"
              v-model="form.scrap_qty"
              type="number"
              :min="0"
              :step="1"
              inputmode="numeric"
              placeholder="0"
              suffix="pcs"
              :disabled="noRemaining"
            />
          </div>

          <div class="dialog-field dialog-field-full">
            <Label for="log-notes">Catatan (opsional)</Label>
            <Textarea
              id="log-notes"
              v-model="form.notes"
              :rows="2"
              placeholder="Kendala bahan, cacat jahitan, atau keterangan lain..."
              :disabled="noRemaining"
            />
          </div>
        </div>

        <p class="production-log-hint">
          <Icon :path="mdiClipboardTextOutline" :size="16" />
          Maksimal {{ formatNumber(summary.remaining) }} pcs pada log ini.
          <template v-if="!isQc">
            Reject hanya untuk QC; gunakan scrap untuk material cacat yang
            tidak dapat diperbaiki.
          </template>
        </p>

        <p v-if="error" class="order-form-error" role="alert">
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
            type="submit"
            :loading="form.processing"
            :disabled="noRemaining"
          >
            Simpan Log
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
