<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@/components/Icon.vue";
import Tooltip from "@/components/ui/Tooltip.vue";
import TooltipContent from "@/components/ui/TooltipContent.vue";
import TooltipTrigger from "@/components/ui/TooltipTrigger.vue";
import { cn } from "@/lib/cn";
import type { NavItem } from "@/types";

const props = defineProps<{
  item: NavItem;
  active: boolean;
  rail: boolean;
}>();

const emit = defineEmits<{ navigate: [] }>();

const linkClass = computed(() =>
  cn("sidebar-nav-item", props.active && "is-active"),
);
</script>

<template>
  <Tooltip v-if="rail">
    <TooltipTrigger as-child>
      <Link
        :href="item.href"
        :class="linkClass"
        :aria-current="active ? 'page' : undefined"
        @click="emit('navigate')"
      >
        <Icon :path="item.icon" :size="20" class="sidebar-nav-icon" />
        <span class="sidebar-nav-label">{{ item.label }}</span>
      </Link>
    </TooltipTrigger>
    <TooltipContent side="right">{{ item.label }}</TooltipContent>
  </Tooltip>
  <Link
    v-else
    :href="item.href"
    :class="linkClass"
    :aria-current="active ? 'page' : undefined"
    @click="emit('navigate')"
  >
    <Icon :path="item.icon" :size="20" class="sidebar-nav-icon" />
    <span class="sidebar-nav-label">{{ item.label }}</span>
  </Link>
</template>
