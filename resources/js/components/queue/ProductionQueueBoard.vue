<script setup lang="ts">
import { mdiAlertCircleOutline, mdiFactory } from "@mdi/js";
import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import Icon from "@/components/Icon.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import QueueCard from "@/components/queue/QueueCard.vue";
import Button from "@/components/ui/Button.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import SearchInput from "@/components/ui/SearchInput.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import Skeleton from "@/components/ui/Skeleton.vue";
import { formatNumber } from "@/lib/format";
import { ORDER_STATUS_LABELS, PRIORITY_OPTIONS } from "@/lib/labels";
import { ALL, firstFormError } from "@/lib/orders";
import { ACTIVE_STATUSES } from "@/lib/workflow";
import type {
  Priority,
  ProductionQueueFilters,
  ProductionQueueResponse,
} from "@/types";

type PriorityFilter = Priority | typeof ALL;

const props = defineProps<{
  queue: ProductionQueueResponse;
  filters: ProductionQueueFilters;
}>();

const search = ref(props.filters.search);
const priority = ref<PriorityFilter>(props.filters.priority ?? ALL);
const loading = ref(false);
const loadError = ref<string | null>(null);
let searchTimer: number | undefined;

const hasFilter = computed(
  () => search.value.trim().length > 0 || priority.value !== ALL,
);
const subtitle = computed(
  () =>
    `${formatNumber(props.queue.total_orders)} perintah aktif · ${formatNumber(
      props.queue.total_quantity,
    )} pcs di lantai produksi.`,
);

function clearSearchTimer() {
  if (searchTimer !== undefined) {
    window.clearTimeout(searchTimer);
    searchTimer = undefined;
  }
}

function buildParams(): Record<string, string> {
  const params: Record<string, string> = {};
  const term = search.value.trim();

  if (term !== "") {
    params.search = term;
  }

  if (priority.value !== ALL) {
    params.priority = priority.value;
  }

  return params;
}

function visit() {
  clearSearchTimer();
  loading.value = true;
  loadError.value = null;

  router.get("/antrean-produksi", buildParams(), {
    preserveScroll: true,
    preserveState: true,
    replace: true,
    onError: (errors) => {
      loadError.value =
        firstFormError(errors) ?? "Antrean produksi gagal dimuat.";
    },
    onFinish: () => {
      loading.value = false;
    },
  });
}

function updateSearch(value: string) {
  search.value = value;
  clearSearchTimer();
  searchTimer = window.setTimeout(() => {
    searchTimer = undefined;
    visit();
  }, 300);
}

function handlePriority(value: string | undefined) {
  priority.value = (value ?? ALL) as PriorityFilter;
  visit();
}

function resetFilters() {
  search.value = "";
  priority.value = ALL;
  visit();
}

watch(
  () => props.filters,
  (next) => {
    if (next.search !== search.value.trim()) {
      search.value = next.search;
    }

    const nextPriority = next.priority ?? ALL;

    if (nextPriority !== priority.value) {
      priority.value = nextPriority;
    }
  },
);

onBeforeUnmount(clearSearchTimer);
</script>

<template>
  <PageHeader title="Antrean Produksi" :subtitle="subtitle" />

  <section class="queue-panel" :aria-busy="loading">
    <div class="table-toolbar">
      <SearchInput
        :model-value="search"
        placeholder="Cari kode, model, pelanggan, atau catatan..."
        aria-label="Cari antrean produksi"
        wrapper-class-name="table-search"
        @update:model-value="updateSearch"
      />

      <div class="table-toolbar-actions">
        <Select
          :model-value="priority"
          @update:model-value="handlePriority"
        >
          <SelectTrigger
            class="table-filter"
            aria-label="Filter prioritas antrean"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent align="end">
            <SelectItem :value="ALL">Semua prioritas</SelectItem>
            <SelectItem
              v-for="option in PRIORITY_OPTIONS"
              :key="option.value"
              :value="option.value"
            >
              {{ option.label }}
            </SelectItem>
          </SelectContent>
        </Select>

        <Button
          v-if="hasFilter"
          variant="secondary"
          size="sm"
          @click="resetFilters"
        >
          Reset filter
        </Button>
      </div>
    </div>

    <div v-if="loading" class="queue-board-scroll" aria-hidden="true">
      <div class="queue-board">
        <section
          v-for="status in ACTIVE_STATUSES"
          :key="status"
          class="queue-stage"
          :data-stage="status"
        >
          <div class="queue-stage-head">
            <div class="queue-stage-title">
              <span class="queue-stage-dot" />
              <Skeleton class="h-4 w-20" />
            </div>
            <Skeleton class="h-4 w-12" />
          </div>
          <div class="queue-stage-body">
            <div
              v-for="index in 3"
              :key="index"
              class="queue-card queue-card-skeleton"
            >
              <Skeleton class="h-4 w-24" />
              <Skeleton class="h-4 w-full" />
              <Skeleton class="h-3 w-32" />
              <Skeleton class="h-2 w-full" />
              <Skeleton class="h-3 w-28" />
            </div>
          </div>
        </section>
      </div>
    </div>

    <EmptyState
      v-else-if="loadError"
      :icon="mdiAlertCircleOutline"
      title="Antrean gagal dimuat"
      :description="loadError"
    >
      <template #action>
        <Button variant="secondary" size="sm" @click="visit">Coba lagi</Button>
      </template>
    </EmptyState>

    <div v-else class="queue-board-scroll">
      <div class="queue-board">
        <section
          v-for="stage in queue.stages"
          :key="stage.status"
          class="queue-stage"
          :data-stage="stage.status"
          :aria-labelledby="`queue-stage-${stage.status}`"
        >
          <header class="queue-stage-head">
            <div class="queue-stage-title">
              <span class="queue-stage-dot" aria-hidden="true" />
              <h2 :id="`queue-stage-${stage.status}`">
                {{ ORDER_STATUS_LABELS[stage.status] }}
              </h2>
            </div>
            <div class="queue-stage-stats">
              <span>{{ formatNumber(stage.order_count) }}</span>
              <small>{{ formatNumber(stage.total_quantity) }} pcs</small>
            </div>
          </header>

          <div class="queue-stage-body">
            <template v-if="stage.orders.length > 0">
              <QueueCard
                v-for="order in stage.orders"
                :key="order.id"
                :order="order"
              />
            </template>
            <div v-else class="queue-stage-empty">
              <Icon :path="mdiFactory" :size="22" />
              <p>Belum ada perintah di tahap ini.</p>
            </div>

            <p
              v-if="stage.order_count > stage.orders.length"
              class="queue-stage-more"
            >
              Menampilkan {{ stage.orders.length }} dari
              {{ formatNumber(stage.order_count) }} perintah, diurutkan
              berdasarkan prioritas dan deadline.
            </p>
          </div>
        </section>
      </div>
    </div>
  </section>
</template>
