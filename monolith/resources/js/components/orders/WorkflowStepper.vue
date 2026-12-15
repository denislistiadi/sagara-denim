<script setup lang="ts">
import { mdiCheck } from "@mdi/js";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import { getStatusStepIndex } from "@/lib/workflow";
import type { OrderStatus, ProductionOrderDetail } from "@/types";

const props = defineProps<{ order: ProductionOrderDetail }>();

const STEP_STATUSES: OrderStatus[] = [
  "menunggu",
  "cutting",
  "jahit",
  "finishing",
  "qc",
  "selesai",
];

type StepState = "done" | "active" | "cancelled" | "upcoming";

const cancelled = computed(() => props.order.status === "dibatalkan");
const currentIndex = computed(() => getStatusStepIndex(props.order.status));
const cancelEntry = computed(() =>
  cancelled.value
    ? [...props.order.status_history]
        .reverse()
        .find((entry) => entry.to_status === "dibatalkan")
    : undefined,
);
const cancelledIndex = computed(() =>
  cancelEntry.value?.from_status
    ? getStatusStepIndex(cancelEntry.value.from_status)
    : -1,
);

function stepState(index: number): StepState {
  if (cancelled.value) {
    if (cancelledIndex.value >= 0 && index < cancelledIndex.value) {
      return "done";
    }
    if (index === cancelledIndex.value) {
      return "cancelled";
    }
    return "upcoming";
  }

  if (index < currentIndex.value) {
    return "done";
  }
  if (index === currentIndex.value) {
    return "active";
  }
  return "upcoming";
}
</script>

<template>
  <section class="order-panel workflow-panel">
    <div class="order-panel-head">
      <div>
        <h2>Alur Produksi</h2>
        <p>Posisi perintah pada tahapan produksi saat ini.</p>
      </div>
    </div>

    <div v-if="cancelled" class="workflow-cancelled-note" role="status">
      <span class="workflow-cancelled-dot" aria-hidden="true" />
      <span>
        Alur produksi dihentikan. Perintah dibatalkan{{
          cancelEntry?.from_status
            ? ` saat berada di tahap ${ORDER_STATUS_LABELS[cancelEntry.from_status]}.`
            : "."
        }}
      </span>
    </div>

    <ol
      class="workflow-stepper"
      aria-label="Alur produksi"
      :data-cancelled="cancelled ? 'true' : undefined"
    >
      <li
        v-for="(status, index) in STEP_STATUSES"
        :key="status"
        :class="`workflow-step workflow-step-${stepState(index)}`"
        :aria-current="stepState(index) === 'active' ? 'step' : undefined"
      >
        <span class="workflow-step-marker" aria-hidden="true">
          <Icon v-if="stepState(index) === 'done'" :path="mdiCheck" :size="16" />
          <template v-else>{{ index + 1 }}</template>
        </span>
        <span class="workflow-step-label">
          {{ ORDER_STATUS_LABELS[status] }}
        </span>
      </li>
    </ol>
  </section>
</template>
