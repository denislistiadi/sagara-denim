<script setup lang="ts">
import Button from "@/components/ui/Button.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";

const props = withDefaults(
  defineProps<{
    activating: boolean;
    pending: boolean;
    error?: string | null;
    title: string;
    description: string;
    confirmLabel: string;
  }>(),
  { error: null },
);

const emit = defineEmits<{ confirm: [] }>();
const open = defineModel<boolean>({ required: true });

function handleOpenChange(next: boolean | undefined) {
  if (next === false && props.pending) {
    return;
  }

  open.value = next === true;
}
</script>

<template>
  <Dialog :model-value="open" @update:model-value="handleOpenChange">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription>{{ description }}</DialogDescription>
      </DialogHeader>

      <p v-if="error" class="material-form-error" role="alert">
        {{ error }}
      </p>

      <DialogFooter>
        <DialogClose as-child>
          <Button type="button" variant="secondary" :disabled="pending">
            Batal
          </Button>
        </DialogClose>
        <Button
          type="button"
          :variant="activating ? 'primary' : 'danger'"
          :loading="pending"
          @click="emit('confirm')"
        >
          {{ confirmLabel }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
