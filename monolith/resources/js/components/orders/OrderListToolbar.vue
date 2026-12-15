<script setup lang="ts">
import SearchInput from "@/components/ui/SearchInput.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import { ORDER_STATUS_OPTIONS, PRIORITY_OPTIONS } from "@/lib/labels";
import { ALL } from "@/lib/orders";
import type { OrderStatus, Priority } from "@/types";

defineProps<{
  search: string;
  statusFilter: OrderStatus | typeof ALL;
  priorityFilter: Priority | typeof ALL;
}>();

const emit = defineEmits<{
  "update:search": [value: string];
  "update:statusFilter": [value: OrderStatus | typeof ALL];
  "update:priorityFilter": [value: Priority | typeof ALL];
}>();
</script>

<template>
  <div class="table-toolbar">
    <SearchInput
      :model-value="search"
      placeholder="Cari kode, model, pelanggan, atau catatan..."
      aria-label="Cari perintah produksi"
      wrapper-class-name="table-search"
      @update:model-value="emit('update:search', $event)"
    />

    <div class="table-toolbar-actions">
      <Select
        :model-value="statusFilter"
        @update:model-value="
          emit('update:statusFilter', $event as OrderStatus | typeof ALL)
        "
      >
        <SelectTrigger class="table-filter" aria-label="Filter status">
          <SelectValue />
        </SelectTrigger>
        <SelectContent align="end">
          <SelectItem :value="ALL">Semua status</SelectItem>
          <SelectItem
            v-for="option in ORDER_STATUS_OPTIONS"
            :key="option.value"
            :value="option.value"
          >
            {{ option.label }}
          </SelectItem>
        </SelectContent>
      </Select>

      <Select
        :model-value="priorityFilter"
        @update:model-value="
          emit('update:priorityFilter', $event as Priority | typeof ALL)
        "
      >
        <SelectTrigger class="table-filter" aria-label="Filter prioritas">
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
    </div>
  </div>
</template>
