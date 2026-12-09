<script setup lang="ts">
import { mdiPlus } from "@mdi/js";
import { ref } from "vue";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import Input from "@/components/ui/Input.vue";
import Label from "@/components/ui/Label.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import { useToast } from "@/lib/toast";

const { toast } = useToast();
const open = ref(false);

function handleSubmit() {
  open.value = false;
  toast({
    title: "Perintah produksi dibuat",
    description: "Pola form dialog berhasil dijalankan.",
    variant: "success",
  });
}
</script>

<template>
  <Button @click="open = true">
    <Icon :path="mdiPlus" :size="18" />
    Buka Form Dialog
  </Button>

  <Dialog v-model:open="open">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>Buat Perintah Produksi</DialogTitle>
        <DialogDescription>
          Pola form dua kolom dengan aksi utama di kanan bawah.
        </DialogDescription>
      </DialogHeader>

      <form class="dialog-form" @submit.prevent="handleSubmit">
        <div class="dialog-form-grid">
          <div class="dialog-field">
            <Label for="pattern-model">Model</Label>
            <Input
              id="pattern-model"
              placeholder="Jeans Slim Fit 32"
              required
            />
          </div>
          <div class="dialog-field">
            <Label for="pattern-customer">Pelanggan</Label>
            <Input
              id="pattern-customer"
              placeholder="Toko Denim Jaya"
              required
            />
          </div>
          <div class="dialog-field">
            <Label for="pattern-qty">Jumlah (pcs)</Label>
            <Input
              id="pattern-qty"
              type="number"
              :min="1"
              :default-value="50"
            />
          </div>
          <div class="dialog-field">
            <Label for="pattern-priority">Prioritas</Label>
            <Select default-value="Normal">
              <SelectTrigger id="pattern-priority" aria-label="Prioritas">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="Tinggi">Tinggi</SelectItem>
                <SelectItem value="Normal">Normal</SelectItem>
                <SelectItem value="Rendah">Rendah</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>

        <DialogFooter>
          <DialogClose as-child>
            <Button type="button" variant="secondary">Batal</Button>
          </DialogClose>
          <Button type="submit">
            <Icon :path="mdiPlus" :size="18" />
            Simpan Order
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
