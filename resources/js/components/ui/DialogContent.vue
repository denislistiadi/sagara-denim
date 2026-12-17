<script setup lang="ts">
import { mdiClose } from "@mdi/js";
import {
  DialogClose,
  DialogContent,
  DialogOverlay,
  DialogPortal,
} from "reka-ui";
import { useAttrs } from "vue";
import Icon from "@/components/Icon.vue";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();

type OverlayInteractionEvent = CustomEvent<{ originalEvent?: Event }>;

function isOverlayInteraction(event: OverlayInteractionEvent): boolean {
  const target = event.detail?.originalEvent?.target;
  return target instanceof Element && Boolean(target.closest("[data-ds-overlay]"));
}

function handleOutside(event: OverlayInteractionEvent) {
  if (isOverlayInteraction(event)) {
    event.preventDefault();
  }
}
</script>

<template>
  <DialogPortal>
    <DialogOverlay class="ds-dialog-overlay" />
    <DialogContent
      :class="cn('ds-dialog-content', attrs.class as string | undefined)"
      @pointer-down-outside="handleOutside"
      @focus-outside="handleOutside"
      @interact-outside="handleOutside"
    >
      <slot />
      <DialogClose class="ds-dialog-close" aria-label="Tutup dialog">
        <Icon :path="mdiClose" :size="18" />
      </DialogClose>
    </DialogContent>
  </DialogPortal>
</template>
