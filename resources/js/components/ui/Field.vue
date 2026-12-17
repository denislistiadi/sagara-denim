<script setup lang="ts">
import { cn } from "@/lib/cn";
import Label from "@/components/ui/Label.vue";

const props = withDefaults(
  defineProps<{
    label: string;
    htmlFor: string;
    hint?: string;
    error?: string;
    required?: boolean;
  }>(),
  { required: false },
);

const hintId = props.hint ? `${props.htmlFor}-hint` : undefined;
const errorId = props.error ? `${props.htmlFor}-error` : undefined;
const describedBy =
  [errorId, hintId].filter(Boolean).join(" ") || undefined;
</script>

<template>
  <div :class="cn('dialog-field')">
    <Label :for="htmlFor">
      {{ label }}
      <span v-if="required" class="ds-required" aria-hidden="true">*</span>
    </Label>
    <slot :described-by="describedBy" :invalid="Boolean(error)" />
    <span v-if="error" :id="errorId" class="ds-field-error" role="alert">
      {{ error }}
    </span>
    <span v-else-if="hint" :id="hintId" class="field-hint">{{ hint }}</span>
  </div>
</template>
