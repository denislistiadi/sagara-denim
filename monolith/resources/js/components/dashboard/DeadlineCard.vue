<script setup lang="ts">
import { mdiArrowRight } from "@mdi/js";
import { Link } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import type { DeadlineItem } from "@/components/dashboard/types";
import Badge from "@/components/ui/Badge.vue";
import PriorityBadge from "@/components/ui/PriorityBadge.vue";
import SectionCard from "@/components/ui/SectionCard.vue";
import { formatDate } from "@/lib/format";

defineProps<{ deadlines: readonly DeadlineItem[] }>();
</script>

<template>
  <SectionCard
    class="dashboard-panel"
    title="Deadline Terdekat"
    subtitle="Perintah yang perlu perhatian"
  >
    <template #action>
      <Link href="/perintah-produksi" class="section-link">
        Lihat semua
        <Icon :path="mdiArrowRight" :size="15" />
      </Link>
    </template>

    <div class="deadline-list">
      <div
        v-for="item in deadlines"
        :key="item.code"
        class="deadline-item"
      >
        <span class="deadline-date">
          <strong>{{ formatDate(item.deadline).split(" ")[0] }}</strong>
          <span>{{ formatDate(item.deadline).split(" ")[1] }}</span>
        </span>
        <div class="deadline-main">
          <span class="deadline-model">{{ item.model }}</span>
          <span class="deadline-meta">
            {{ item.code }} · {{ item.customer }}
          </span>
        </div>
        <Badge v-if="item.isOverdue" tone="red">Terlambat</Badge>
        <PriorityBadge v-else :priority="item.priority" />
      </div>
    </div>

    <p v-if="deadlines.length === 0" class="dashboard-panel-empty">
      Belum ada deadline order aktif yang perlu dipantau.
    </p>
  </SectionCard>
</template>
