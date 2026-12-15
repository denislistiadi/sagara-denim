<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import ArchiveOrderDialog from "@/components/orders/ArchiveOrderDialog.vue";
import OrderDetailHeader from "@/components/orders/detail/OrderDetailHeader.vue";
import OrderItemsTable from "@/components/orders/detail/OrderItemsTable.vue";
import OrderLogsTable from "@/components/orders/detail/OrderLogsTable.vue";
import OrderSummaryCard from "@/components/orders/detail/OrderSummaryCard.vue";
import OrderTimeline from "@/components/orders/detail/OrderTimeline.vue";
import OrderFormDialog from "@/components/orders/OrderFormDialog.vue";
import OrderWorkflowActions from "@/components/orders/OrderWorkflowActions.vue";
import ProductionLogDialog from "@/components/orders/ProductionLogDialog.vue";
import StatusTransitionDialog from "@/components/orders/StatusTransitionDialog.vue";
import WorkflowStepper from "@/components/orders/WorkflowStepper.vue";
import { sessionUser } from "@/lib/auth";
import { useOrderOptions } from "@/lib/composables/useOrderOptions";
import { firstFormError } from "@/lib/orders";
import { useToast } from "@/lib/toast";
import type { WorkflowAction } from "@/lib/workflow";
import type { ProductionOrderDetail } from "@/types";

const props = defineProps<{ order: ProductionOrderDetail }>();

const page = usePage();
const { toast } = useToast();
const { customers, products, users } = useOrderOptions();

const role = computed(
  () => sessionUser(page.props as Record<string, unknown>)?.role,
);
const currentUser = computed(() =>
  sessionUser(page.props as Record<string, unknown>),
);

const formOpen = ref(false);
const archiveOpen = ref(false);
const archiveForm = useForm({ redirect_to: "/perintah-produksi" });
const transitionOpen = ref(false);
const transitionAction = ref<WorkflowAction | null>(null);
const logOpen = ref(false);

watch(transitionOpen, (open) => {
  if (!open) {
    transitionAction.value = null;
  }
});

function openTransition(action: WorkflowAction) {
  transitionAction.value = action;
  transitionOpen.value = true;
}

function handleSaved() {
  formOpen.value = false;
}

function handleTransitionSuccess() {
  transitionOpen.value = false;
  transitionAction.value = null;
}

function handleLogSuccess() {
  logOpen.value = false;
}

function handleConflict(message: string) {
  transitionOpen.value = false;
  transitionAction.value = null;
  logOpen.value = false;
  toast({
    title: "Data sudah berubah",
    description: message,
    variant: "error",
  });
}

function handleArchive() {
  archiveForm.delete(`/perintah-produksi/${props.order.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      archiveOpen.value = false;
    },
    onError: (errors) => {
      toast({
        title: "Gagal mengarsipkan",
        description:
          firstFormError(errors) ?? "Perintah produksi gagal diarsipkan.",
        variant: "error",
      });
    },
  });
}
</script>

<template>
  <OrderDetailHeader :order="order" />
  <OrderSummaryCard :order="order" />
  <WorkflowStepper :order="order" />
  <OrderWorkflowActions
    :order="order"
    :role="role"
    @transition="openTransition"
    @log="logOpen = true"
    @edit="formOpen = true"
    @archive="archiveOpen = true"
  />
  <OrderItemsTable :items="order.items" />

  <div class="order-detail-grid">
    <OrderTimeline :history="order.status_history" />
    <OrderLogsTable :logs="order.production_logs" />
  </div>

  <StatusTransitionDialog
    v-if="transitionAction"
    v-model="transitionOpen"
    :order="order"
    :action="transitionAction"
    @success="handleTransitionSuccess"
    @conflict="handleConflict"
  />

  <ProductionLogDialog
    v-if="logOpen"
    v-model="logOpen"
    :order="order"
    @success="handleLogSuccess"
    @conflict="handleConflict"
  />

  <OrderFormDialog
    v-if="formOpen"
    v-model="formOpen"
    :order="order"
    :customers="customers"
    :products="products"
    :users="users"
    :current-user="currentUser"
    @saved="handleSaved"
  />

  <ArchiveOrderDialog
    v-if="archiveOpen"
    v-model="archiveOpen"
    :order="order"
    :archiving="archiveForm.processing"
    :description="`${order.code} akan disembunyikan dari daftar aktif. Riwayat produksinya tetap tersimpan dan tidak dapat dipulihkan dari antarmuka pada tahap ini.`"
    @confirm="handleArchive"
  />
</template>
