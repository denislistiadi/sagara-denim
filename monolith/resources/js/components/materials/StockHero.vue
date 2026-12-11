<script setup lang="ts">
import {
  mdiArrowDown,
  mdiArrowUp,
  mdiScaleBalance,
} from "@mdi/js";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import Badge from "@/components/ui/Badge.vue";
import Button from "@/components/ui/Button.vue";
import Progress from "@/components/ui/Progress.vue";
import { formatDateTime, formatQuantity } from "@/lib/format";
import { STOCK_STATUS_LABELS } from "@/lib/labels";
import {
  canAdjustStock,
  canRecordStock,
  stockProgress,
  stockStatusTone,
} from "@/lib/materials";
import type {
  MaterialDetail,
  StockMovementType,
  UserRole,
} from "@/types";

const props = defineProps<{
  material: MaterialDetail;
  role?: UserRole;
}>();

const emit = defineEmits<{ openMovement: [type: StockMovementType] }>();

const canRecord = computed(
  () => canRecordStock(props.role) && props.material.is_active,
);
const canAdjust = computed(
  () => canAdjustStock(props.role) && props.material.is_active,
);
const progress = computed(() => stockProgress(props.material));
</script>

<template>
  <section class="stock-hero">
    <div class="stock-hero-main">
      <span class="stock-hero-eyebrow">Saldo stok saat ini</span>
      <div class="stock-hero-value">
        {{ formatQuantity(material.stock_qty) }}
        <span>{{ material.unit }}</span>
      </div>
      <div class="stock-hero-badges">
        <Badge :tone="stockStatusTone(material.status)" dot>
          {{ STOCK_STATUS_LABELS[material.status] }}
        </Badge>
        <Badge :tone="material.is_active ? 'green' : 'neutral'">
          {{ material.is_active ? "Aktif" : "Nonaktif" }}
        </Badge>
      </div>

      <dl class="stock-hero-meta">
        <div>
          <dt>Minimum stok</dt>
          <dd>
            {{ formatQuantity(material.minimum_stock) }} {{ material.unit }}
          </dd>
        </div>
        <div>
          <dt>Mutasi tercatat</dt>
          <dd>{{ material.movement_count }} mutasi</dd>
        </div>
        <div>
          <dt>Terakhir diperbarui</dt>
          <dd>{{ formatDateTime(material.updated_at) }}</dd>
        </div>
      </dl>

      <div class="stock-hero-progress">
        <Progress
          :value="progress"
          :tone="stockStatusTone(material.status)"
          :label="`Stok ${material.name} terhadap minimum`"
        />
        <span>{{ progress }}% dari minimum</span>
      </div>
    </div>

    <div class="stock-hero-actions">
      <template v-if="canRecord">
        <Button type="button" @click="emit('openMovement', 'masuk')">
          <Icon :path="mdiArrowDown" :size="17" />
          Stok Masuk
        </Button>
        <Button
          type="button"
          variant="secondary"
          @click="emit('openMovement', 'keluar')"
        >
          <Icon :path="mdiArrowUp" :size="17" />
          Stok Keluar
        </Button>
      </template>
      <Button
        v-if="canAdjust"
        type="button"
        variant="secondary"
        @click="emit('openMovement', 'penyesuaian')"
      >
        <Icon :path="mdiScaleBalance" :size="17" />
        Penyesuaian
      </Button>
    </div>
  </section>
</template>
