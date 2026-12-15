<script setup lang="ts">
import Button from "@/components/ui/Button.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import type { ProductionOrderListItem } from "@/types";

defineProps<{
  order: Pick<ProductionOrderListItem, "code"> | null;
  archiving: boolean;
  description?: string;
}>();

const emit = defineEmits<{ confirm: [] }>();
const open = defineModel<boolean>({ required: true });
</script>

<template>
  <Dialog v-model="open">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>Arsipkan perintah produksi?</DialogTitle>
        <DialogDescription>
          {{
            description ??
            (order
              ? `${order.code} akan disembunyikan dari daftar aktif. Riwayat produksinya tetap tersimpan.`
              : "")
          }}
        </DialogDescription>
      </DialogHeader>
      <DialogFooter>
        <DialogClose as-child>
          <Button type="button" variant="secondary" :disabled="archiving">
            Batal
          </Button>
        </DialogClose>
        <Button
          type="button"
          variant="danger"
          :loading="archiving"
          @click="emit('confirm')"
        >
          Arsipkan
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
