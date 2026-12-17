<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiArrowRight,
  mdiCheckCircleOutline,
} from "@mdi/js";
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import Label from "@/components/ui/Label.vue";
import Textarea from "@/components/ui/Textarea.vue";
import { formatNumber } from "@/lib/format";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import { firstFormError } from "@/lib/orders";
import {
  canReworkOrder,
  getStageLogSummary,
  LOGGABLE_STATUSES,
  type WorkflowAction,
} from "@/lib/workflow";
import type { ProductionOrderDetail } from "@/types";

const props = defineProps<{
  order: ProductionOrderDetail;
  action: WorkflowAction | null;
}>();

const emit = defineEmits<{
  success: [];
  conflict: [message: string];
}>();

const open = defineModel<boolean>({ required: true });

const error = ref<string | null>(null);

const form = useForm({
  expected_status: props.order.status,
  to_status: props.action?.to ?? props.order.status,
  notes: "",
});

const summary = computed(() => getStageLogSummary(props.order));
const stageIsLoggable = computed(() =>
  LOGGABLE_STATUSES.includes(props.order.status),
);
const isCancel = computed(() => Boolean(props.action?.isCancel));
const isRework = computed(() => Boolean(props.action?.isRework));
const isCompletion = computed(() => props.action?.to === "selesai");
const finalOutput = computed(() => props.order.workflow_summary.final_output);
const finalLoss = computed(() => props.order.workflow_summary.final_loss);
const missingLog = computed(
  () =>
    Boolean(props.action) &&
    !isCancel.value &&
    stageIsLoggable.value &&
    summary.value.input > 0 &&
    !summary.value.hasLog,
);
const incompleteLog = computed(
  () =>
    Boolean(props.action) &&
    !isCancel.value &&
    stageIsLoggable.value &&
    summary.value.input > 0 &&
    summary.value.hasLog &&
    !summary.value.complete,
);
const reworkBlocked = computed(
  () => isRework.value && !canReworkOrder(props.order),
);
const completionBlocked = computed(
  () => isCompletion.value && finalOutput.value <= 0,
);
const requiresNotes = computed(
  () =>
    Boolean(props.action?.requiresNotes) ||
    (isCompletion.value && finalLoss.value > 0),
);
const transitionBlocked = computed(
  () =>
    missingLog.value ||
    incompleteLog.value ||
    reworkBlocked.value ||
    completionBlocked.value,
);

function handleOpenChange(value: boolean | undefined) {
  if (!form.processing) {
    open.value = Boolean(value);
  }
}

function handleSubmit() {
  const action = props.action;

  if (!action || transitionBlocked.value) {
    return;
  }

  if (requiresNotes.value && !form.notes.trim()) {
    error.value = action.isCancel
      ? "Alasan wajib diisi untuk membatalkan perintah."
      : isCompletion.value
        ? `Alasan wajib diisi karena ada kehilangan ${formatNumber(
            finalLoss.value,
          )} pcs dari total order.`
        : "Alasan wajib diisi untuk mengembalikan order ke tahap sebelumnya.";
    return;
  }

  error.value = null;
  form.clearErrors();
  form.transform(() => ({
    expected_status: form.expected_status,
    to_status: action.to,
    notes: form.notes.trim() || null,
  }));
  form.patch(`/perintah-produksi/${props.order.id}/status`, {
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

      error.value =
        firstFormError(errors) ?? "Status perintah produksi gagal diubah.";
    },
  });
}
</script>

<template>
  <Dialog :model-value="open" @update:model-value="handleOpenChange">
    <DialogContent class="workflow-dialog">
      <DialogHeader>
        <DialogTitle>{{ action?.label ?? "Ubah Status" }}</DialogTitle>
        <DialogDescription>
          {{
            action
              ? `${order.code} akan dipindahkan dari status ${ORDER_STATUS_LABELS[order.status]} ke ${ORDER_STATUS_LABELS[action.to]}.`
              : ""
          }}
        </DialogDescription>
      </DialogHeader>

      <form v-if="action" class="dialog-form" @submit.prevent="handleSubmit">
        <div class="workflow-flow" aria-hidden="true">
          <span class="workflow-flow-chip">
            {{ ORDER_STATUS_LABELS[order.status] }}
          </span>
          <Icon :path="mdiArrowRight" :size="18" />
          <span class="workflow-flow-chip workflow-flow-chip-target">
            {{ ORDER_STATUS_LABELS[action.to] }}
          </span>
        </div>

        <div
          v-if="stageIsLoggable"
          :class="
            missingLog || incompleteLog
              ? 'workflow-stage-summary workflow-stage-summary-danger'
              : 'workflow-stage-summary'
          "
        >
          <div class="workflow-stage-summary-head">
            <h3>Log tahap {{ ORDER_STATUS_LABELS[order.status] }}</h3>
            <Icon
              :path="
                missingLog || incompleteLog
                  ? mdiAlertCircleOutline
                  : mdiCheckCircleOutline
              "
              :size="18"
            />
          </div>
          <dl>
            <div>
              <dt>Input Tahap</dt>
              <dd>{{ formatNumber(summary.input) }}</dd>
            </div>
            <div>
              <dt>Output</dt>
              <dd>{{ formatNumber(summary.output) }}</dd>
            </div>
            <div>
              <dt>Reject</dt>
              <dd>{{ formatNumber(summary.reject) }}</dd>
            </div>
            <div>
              <dt>Scrap</dt>
              <dd>{{ formatNumber(summary.scrap) }}</dd>
            </div>
            <div>
              <dt>Terpakai</dt>
              <dd>{{ formatNumber(summary.accounted) }}</dd>
            </div>
            <div>
              <dt>Sisa</dt>
              <dd>{{ formatNumber(summary.remaining) }}</dd>
            </div>
          </dl>
          <p v-if="missingLog" class="workflow-stage-summary-note">
            Catat minimal satu log tahap ini sebelum melanjutkan.
          </p>
          <p v-if="incompleteLog" class="workflow-stage-summary-note">
            Output + reject + scrap baru {{ formatNumber(summary.accounted) }}
            dari {{ formatNumber(summary.input) }} pcs. Lengkapi akuntansi
            tahap ini sebelum melanjutkan.
          </p>
          <p
            v-if="!missingLog && !incompleteLog && summary.input === 0"
            class="workflow-stage-summary-note"
          >
            Tahap ini tidak memiliki input. Transisi dapat dilanjutkan tanpa
            log.
          </p>
        </div>

        <div
          v-if="reworkBlocked"
          class="workflow-callout workflow-callout-warning"
        >
          <Icon :path="mdiAlertCircleOutline" :size="18" />
          <p>
            Rework hanya dapat dilakukan bila ada reject QC yang dapat
            diperbaiki. Scrap bersifat final dan tidak diteruskan.
          </p>
        </div>

        <div
          v-if="isCompletion"
          :class="
            completionBlocked
              ? 'workflow-callout workflow-callout-danger'
              : 'workflow-stage-summary'
          "
        >
          <div class="workflow-stage-summary-head">
            <h3>Rekonsiliasi Akhir</h3>
            <Icon
              :path="
                completionBlocked
                  ? mdiAlertCircleOutline
                  : mdiCheckCircleOutline
              "
              :size="18"
            />
          </div>
          <dl>
            <div>
              <dt>Output Final</dt>
              <dd>{{ formatNumber(finalOutput) }}</dd>
            </div>
            <div>
              <dt>Kehilangan</dt>
              <dd>{{ formatNumber(finalLoss) }}</dd>
            </div>
            <div>
              <dt>Total Order</dt>
              <dd>{{ formatNumber(order.total_quantity) }}</dd>
            </div>
          </dl>
          <p v-if="completionBlocked" class="workflow-stage-summary-note">
            Output final masih nol. Selesaikan produksi atau batalkan
            perintah.
          </p>
          <p v-else-if="finalLoss > 0" class="workflow-stage-summary-note">
            Kehilangan {{ formatNumber(finalLoss) }} pcs dari total order.
            Alasan wajib diisi sebelum menyelesaikan perintah.
          </p>
          <p v-else class="workflow-stage-summary-note">
            Output final sama dengan total order.
          </p>
        </div>

        <div class="dialog-field">
          <Label for="transition-notes">
            Catatan{{ requiresNotes ? " *" : " (opsional)" }}
          </Label>
          <Textarea
            id="transition-notes"
            v-model="form.notes"
            :rows="3"
            :placeholder="
              requiresNotes
                ? action.isCancel
                  ? 'Tuliskan alasan pembatalan...'
                  : isCompletion
                    ? 'Tuliskan alasan kehilangan kuantitas...'
                    : 'Tuliskan alasan rework...'
                : 'Catatan tambahan untuk perubahan status...'
            "
            :invalid="requiresNotes && Boolean(error)"
            :autofocus="requiresNotes"
          />
          <span class="field-hint">
            {{
              requiresNotes
                ? "Alasan wajib diisi dan akan tersimpan di timeline."
                : "Catatan akan tersimpan di timeline status."
            }}
          </span>
        </div>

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
            :variant="action.isCancel ? 'danger' : 'primary'"
            :loading="form.processing"
            :disabled="transitionBlocked"
          >
            {{ action.isCancel ? "Batalkan Perintah" : action.label }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
