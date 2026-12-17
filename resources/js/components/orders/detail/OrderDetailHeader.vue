<script setup lang="ts">
import { mdiArrowLeft, mdiChartBoxOutline } from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import PageHeader from "@/components/layout/PageHeader.vue";
import { todayISO, toWIBDate } from "@/lib/date";
import { formatDateTime } from "@/lib/format";
import type { ProductionOrderDetail } from "@/types";

const props = defineProps<{ order: ProductionOrderDetail }>();

const reportHref = computed(() => {
  const start = toWIBDate(props.order.created_at) ?? todayISO();
  const params = new URLSearchParams({
    order_id: props.order.id,
    order_code: props.order.code,
    start_date: start,
    end_date: todayISO(),
  });

  return `/laporan?${params.toString()}`;
});
</script>

<template>
  <Link href="/perintah-produksi" class="back-link">
    <Icon :path="mdiArrowLeft" :size="16" />
    Kembali ke daftar perintah
  </Link>

  <PageHeader
    :title="order.code"
    :subtitle="`Dibuat ${formatDateTime(order.created_at)} oleh ${
      order.created_by?.name ?? 'sistem'
    }.`"
  >
    <template #actions>
      <Link :href="reportHref" class="ds-btn ds-btn-secondary ds-btn-sm">
        <Icon :path="mdiChartBoxOutline" :size="16" />
        Lihat Laporan
      </Link>
    </template>
  </PageHeader>
</template>
