<script setup lang="ts">
import { mdiArrowRight } from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@/components/Icon.vue";
import type { PipelineStage } from "@/components/dashboard/types";
import Progress from "@/components/ui/Progress.vue";
import SectionCard from "@/components/ui/SectionCard.vue";

const props = defineProps<{ stages: readonly PipelineStage[] }>();

const STAGE_TONE = {
  Menunggu: "amber",
  Cutting: "blue",
  Jahit: "orange",
  Finishing: "purple",
  QC: "green",
} as const;

const total = computed(() =>
  props.stages.reduce((sum, stage) => sum + stage.count, 0),
);

function toneFor(label: string): "amber" | "blue" | "orange" | "purple" | "green" {
  return STAGE_TONE[label as keyof typeof STAGE_TONE] ?? "orange";
}
</script>

<template>
  <SectionCard
    class="dashboard-panel"
    content-class-name="pipeline-body"
    title="Antrean Produksi"
    subtitle="Distribusi perintah per tahap"
  >
    <template #action>
      <Link href="/antrean-produksi" class="section-link">
        Lihat antrean
        <Icon :path="mdiArrowRight" :size="15" />
      </Link>
    </template>

    <div class="pipeline-list">
      <div
        v-for="stage in stages"
        :key="stage.label"
        class="pipeline-row"
      >
        <span
          class="pipeline-icon"
          :style="{
            color: stage.color,
            backgroundColor: `${stage.color}14`,
          }"
        >
          <Icon :path="stage.icon" :size="18" />
        </span>

        <div class="pipeline-main">
          <div class="pipeline-head">
            <span class="pipeline-name">{{ stage.label }}</span>
            <span class="pipeline-count">{{ stage.count }} order</span>
          </div>
          <Progress
            :value="stage.percent"
            :tone="toneFor(stage.label)"
            :label="`${stage.label}: ${stage.count} order`"
            class="pipeline-progress"
          />
        </div>
      </div>
    </div>

    <p v-if="stages.length === 0" class="dashboard-panel-empty">
      Belum ada order aktif dalam antrean produksi.
    </p>

    <div class="pipeline-footer">
      <span>Total dalam antrean</span>
      <strong>{{ total }} order</strong>
    </div>
  </SectionCard>
</template>
