<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { cn } from "@/lib/cn";

type ButtonVariant = "primary" | "secondary" | "ghost" | "danger";
type ButtonSize = "sm" | "md" | "lg" | "icon";

const props = withDefaults(
  defineProps<{
    variant?: ButtonVariant;
    size?: ButtonSize;
    href?: string;
    as?: "button" | "a";
    type?: "button" | "submit" | "reset";
    loading?: boolean;
    disabled?: boolean;
  }>(),
  {
    variant: "primary",
    size: "md",
    as: "button",
    type: "button",
    loading: false,
    disabled: false,
  },
);

const VARIANT_CLASS: Record<ButtonVariant, string> = {
  primary: "ds-btn-primary",
  secondary: "ds-btn-secondary",
  ghost: "ds-btn-ghost",
  danger: "ds-btn-danger",
};

const SIZE_CLASS: Record<ButtonSize, string> = {
  sm: "ds-btn-sm",
  md: "",
  lg: "ds-btn-lg",
  icon: "ds-btn-icon",
};

const classes = computed(() =>
  cn("ds-btn", VARIANT_CLASS[props.variant], SIZE_CLASS[props.size]),
);
</script>

<template>
  <Link v-if="href" :href="href" :class="classes">
    <span v-if="loading" class="ds-spinner" aria-hidden="true" />
    <slot />
  </Link>
  <a v-else-if="as === 'a'" :href="href" :class="classes">
    <span v-if="loading" class="ds-spinner" aria-hidden="true" />
    <slot />
  </a>
  <button
    v-else
    :type="type"
    :class="classes"
    :disabled="disabled || loading"
    :aria-busy="loading || undefined"
  >
    <span v-if="loading" class="ds-spinner" aria-hidden="true" />
    <slot />
  </button>
</template>
