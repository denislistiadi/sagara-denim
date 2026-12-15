<script setup lang="ts">
import {
  mdiArchiveOutline,
  mdiArrowLeft,
  mdiArrowRight,
  mdiClipboardTextOutline,
  mdiCloseCircleOutline,
  mdiDotsHorizontal,
  mdiPencilOutline,
} from "@mdi/js";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import DropdownMenu from "@/components/ui/DropdownMenu.vue";
import DropdownMenuContent from "@/components/ui/DropdownMenuContent.vue";
import DropdownMenuItem from "@/components/ui/DropdownMenuItem.vue";
import DropdownMenuSeparator from "@/components/ui/DropdownMenuSeparator.vue";
import DropdownMenuTrigger from "@/components/ui/DropdownMenuTrigger.vue";
import { formatNumber } from "@/lib/format";
import {
  canArchiveOrder,
  canCreateLog,
  canEditOrder,
  canReworkOrder,
  getAvailableTransitions,
  getStageLogSummary,
  isTerminalStatus,
  LOGGABLE_STATUSES,
  type WorkflowAction,
} from "@/lib/workflow";
import type { ProductionOrderDetail, UserRole } from "@/types";

const props = defineProps<{
  order: ProductionOrderDetail;
  role?: UserRole;
}>();

const emit = defineEmits<{
  transition: [action: WorkflowAction];
  log: [];
  edit: [];
  archive: [];
}>();

const actions = computed(() =>
  getAvailableTransitions(props.order.status, props.role).filter(
    (action) => !action.isRework || canReworkOrder(props.order),
  ),
);
const primary = computed(() => actions.value.find((action) => action.tone === "primary"));
const secondary = computed(() =>
  actions.value.filter((action) => action !== primary.value),
);
const showLog = computed(() => canCreateLog(props.order, props.role));
const showEdit = computed(() => canEditOrder(props.order, props.role));
const showArchive = computed(() => canArchiveOrder(props.order, props.role));
const terminal = computed(() => isTerminalStatus(props.order.status));
const stageSummary = computed(() => getStageLogSummary(props.order));
const showStageSummary = computed(() =>
  LOGGABLE_STATUSES.includes(props.order.status),
);
const needsLog = computed(
  () => stageSummary.value.input > 0 && !stageSummary.value.hasLog,
);
const needsAccounting = computed(
  () =>
    stageSummary.value.input > 0 &&
    stageSummary.value.hasLog &&
    !stageSummary.value.complete,
);
const showPanel = computed(
  () =>
    Boolean(primary.value) ||
    secondary.value.length > 0 ||
    showLog.value ||
    showEdit.value ||
    showArchive.value,
);

function actionIcon(action: WorkflowAction): string {
  if (action.isCancel) {
    return mdiCloseCircleOutline;
  }

  if (action.isRework) {
    return mdiArrowLeft;
  }

  return mdiArrowRight;
}
</script>

<template>
  <section v-if="showPanel" class="order-panel workflow-actions-panel">
    <div class="order-panel-head">
      <div>
        <h2>Aksi Produksi</h2>
        <p>
          {{
            terminal
              ? "Perintah sudah berada di status akhir. Arsipkan bila tidak lagi diperlukan."
              : "Jalankan transisi tahap, catat output, atau kelola data perintah."
          }}
        </p>
      </div>
    </div>

    <div class="workflow-actions-body">
      <div class="workflow-actions-primary">
        <Button v-if="primary" @click="emit('transition', primary)">
          <Icon :path="mdiArrowRight" :size="17" />
          {{ primary.label }}
        </Button>

        <Button v-if="showLog" variant="secondary" @click="emit('log')">
          <Icon :path="mdiClipboardTextOutline" :size="17" />
          Catat Log Produksi
        </Button>

        <DropdownMenu v-if="secondary.length > 0">
          <DropdownMenuTrigger as-child>
            <Button variant="secondary">
              <Icon :path="mdiDotsHorizontal" :size="17" />
              Aksi Lain
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem
              v-for="action in secondary"
              :key="`${action.to}-${action.label}`"
              :danger="action.isCancel"
              @select="emit('transition', action)"
            >
              <Icon :path="actionIcon(action)" :size="17" />
              {{ action.label }}
            </DropdownMenuItem>
            <DropdownMenuSeparator v-if="showEdit || showArchive" />
            <DropdownMenuItem v-if="showEdit" @select="emit('edit')">
              <Icon :path="mdiPencilOutline" :size="17" />
              Ubah Perintah
            </DropdownMenuItem>
            <DropdownMenuItem
              v-if="showArchive"
              danger
              @select="emit('archive')"
            >
              <Icon :path="mdiArchiveOutline" :size="17" />
              Arsipkan
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <Button
          v-if="secondary.length === 0 && showEdit"
          variant="secondary"
          @click="emit('edit')"
        >
          <Icon :path="mdiPencilOutline" :size="17" />
          Ubah
        </Button>

        <Button
          v-if="secondary.length === 0 && showArchive"
          variant="danger"
          @click="emit('archive')"
        >
          <Icon :path="mdiArchiveOutline" :size="17" />
          Arsipkan
        </Button>
      </div>

      <div v-if="showStageSummary" class="workflow-log-summary">
        <span>
          Input <strong>{{ formatNumber(stageSummary.input) }}</strong>
        </span>
        <span>
          Output <strong>{{ formatNumber(stageSummary.output) }}</strong>
        </span>
        <span>
          Reject <strong>{{ formatNumber(stageSummary.reject) }}</strong>
        </span>
        <span>
          Scrap <strong>{{ formatNumber(stageSummary.scrap) }}</strong>
        </span>
        <span>
          Sisa <strong>{{ formatNumber(stageSummary.remaining) }}</strong> pcs
        </span>
        <span v-if="needsLog" class="workflow-log-summary-warning">
          Catat minimal satu log sebelum pindah tahap.
        </span>
        <span v-if="needsAccounting" class="workflow-log-summary-warning">
          Akuntansi tahap belum lengkap:
          {{ formatNumber(stageSummary.accounted) }} dari
          {{ formatNumber(stageSummary.input) }} pcs.
        </span>
      </div>
    </div>
  </section>
</template>
