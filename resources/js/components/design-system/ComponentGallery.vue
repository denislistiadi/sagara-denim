<script setup lang="ts">
import {
  mdiAlertCircleOutline,
  mdiCheckCircleOutline,
  mdiDotsHorizontal,
  mdiDownload,
  mdiInformationOutline,
  mdiPlus,
  mdiTrashCanOutline,
} from "@mdi/js";
import { ref } from "vue";
import Icon from "@/components/Icon.vue";
import Showcase from "@/components/design-system/Showcase.vue";
import Avatar from "@/components/ui/Avatar.vue";
import Badge from "@/components/ui/Badge.vue";
import StatusBadge from "@/components/ui/StatusBadge.vue";
import PriorityBadge from "@/components/ui/PriorityBadge.vue";
import Button from "@/components/ui/Button.vue";
import Checkbox from "@/components/ui/Checkbox.vue";
import Combobox, {
  type ComboboxOption,
} from "@/components/ui/Combobox.vue";
import DatePicker, {
  type DateRange,
} from "@/components/ui/DatePicker.vue";
import DateRangePicker from "@/components/ui/DateRangePicker.vue";
import Dialog from "@/components/ui/Dialog.vue";
import DialogClose from "@/components/ui/DialogClose.vue";
import DialogContent from "@/components/ui/DialogContent.vue";
import DialogDescription from "@/components/ui/DialogDescription.vue";
import DialogFooter from "@/components/ui/DialogFooter.vue";
import DialogHeader from "@/components/ui/DialogHeader.vue";
import DialogTitle from "@/components/ui/DialogTitle.vue";
import EmptyState from "@/components/ui/EmptyState.vue";
import Input from "@/components/ui/Input.vue";
import Label from "@/components/ui/Label.vue";
import SearchInput from "@/components/ui/SearchInput.vue";
import Textarea from "@/components/ui/Textarea.vue";
import Progress from "@/components/ui/Progress.vue";
import Select from "@/components/ui/Select.vue";
import SelectContent from "@/components/ui/SelectContent.vue";
import SelectItem from "@/components/ui/SelectItem.vue";
import SelectTrigger from "@/components/ui/SelectTrigger.vue";
import SelectValue from "@/components/ui/SelectValue.vue";
import TableSkeleton from "@/components/ui/TableSkeleton.vue";
import Switch from "@/components/ui/Switch.vue";
import Tabs from "@/components/ui/Tabs.vue";
import TabsContent from "@/components/ui/TabsContent.vue";
import TabsList from "@/components/ui/TabsList.vue";
import TabsTrigger from "@/components/ui/TabsTrigger.vue";
import { useToast } from "@/lib/toast";
import { ORDER_STATUS_LABELS } from "@/lib/labels";
import { PRODUCTION_ORDERS } from "@/lib/mock-data";
import type { OrderStatus, Priority } from "@/types";

const ALL_STATUSES: readonly OrderStatus[] = [
  "menunggu",
  "cutting",
  "jahit",
  "finishing",
  "qc",
  "selesai",
  "dibatalkan",
] as const;

const ALL_PRIORITIES: readonly Priority[] = [
  "tinggi",
  "normal",
  "rendah",
] as const;

const CUSTOMER_OPTIONS: readonly ComboboxOption[] = [
  {
    value: "toko-denim-jaya",
    label: "Toko Denim Jaya",
    description: "Bandung · 12 perintah aktif",
  },
  {
    value: "sagara-store",
    label: "Sagara Store",
    description: "Jakarta · 8 perintah aktif",
  },
  {
    value: "denim-lokal",
    label: "Denim Lokal Studio",
    description: "Yogyakarta · 5 perintah aktif",
  },
  {
    value: "workshop-utara",
    label: "Workshop Utara",
    description: "Surabaya · 3 perintah aktif",
  },
  {
    value: "rumah-jahit-ibu",
    label: "Rumah Jahit Ibu",
    description: "Solo · 2 perintah aktif",
  },
] as const;

const { toast } = useToast();
const switchOn = ref(true);
const checked = ref(true);
const dialogOpen = ref(false);
const status = ref<OrderStatus>("cutting");
const customer = ref("toko-denim-jaya");
const deadline = ref("2026-11-20");
const reportRange = ref<DateRange | null>({
  start: "2026-11-09",
  end: "2026-12-04",
});
</script>

<template>
  <Showcase
    title="Tombol"
    description="Empat varian utama dengan ukuran kecil, sedang, besar, dan icon-only."
  >
    <div class="component-row">
      <Button>
        <Icon :path="mdiPlus" :size="18" />
        Buat Order
      </Button>
      <Button variant="secondary">
        <Icon :path="mdiDownload" :size="18" />
        Ekspor
      </Button>
      <Button variant="ghost">Batal</Button>
      <Button variant="danger">
        <Icon :path="mdiTrashCanOutline" :size="18" />
        Hapus
      </Button>
    </div>

    <div class="component-row">
      <Button size="sm">Kecil</Button>
      <Button size="md">Sedang</Button>
      <Button size="lg">Besar</Button>
      <Button size="icon" aria-label="Aksi lainnya">
        <Icon :path="mdiDotsHorizontal" :size="19" />
      </Button>
    </div>

    <div class="component-row">
      <Button disabled>Nonaktif</Button>
      <Button loading>Menyimpan</Button>
      <Button variant="secondary" loading>Memuat</Button>
    </div>
  </Showcase>

  <Showcase
    title="Input dan kontrol"
    description="Field teks dengan prefix dan suffix, search pill, textarea, serta state validasi."
  >
    <div class="component-form-grid">
      <div class="dialog-field">
        <Label for="demo-model">Model Produk</Label>
        <Input id="demo-model" placeholder="Jeans Slim Fit 32" />
        <span class="field-hint">Contoh format: jenis, potongan, ukuran.</span>
      </div>

      <div class="dialog-field">
        <Label for="demo-search">Pencarian</Label>
        <SearchInput
          id="demo-search"
          placeholder="Cari perintah atau pelanggan..."
          aria-label="Contoh pencarian"
        />
      </div>

      <div class="dialog-field">
        <Label for="demo-price">Harga Satuan</Label>
        <Input
          id="demo-price"
          inputmode="numeric"
          default-value="185000"
          prefix="Rp"
          suffix="/ pcs"
        />
        <span class="field-hint">
          Prefix dan suffix mengikuti lebar kontrol secara otomatis.
        </span>
      </div>

      <div class="dialog-field">
        <Label for="demo-code">Kode Order</Label>
        <Input
          id="demo-code"
          default-value="2611-024"
          prefix="PRD-"
          suffix="Aktif"
        />
      </div>

      <div class="dialog-field">
        <Label for="demo-disabled">Input Nonaktif</Label>
        <Input id="demo-disabled" default-value="PRD-2611-023" disabled />
      </div>

      <div class="dialog-field">
        <Label for="demo-invalid">Jumlah Produksi</Label>
        <Input
          id="demo-invalid"
          default-value="120"
          suffix="pcs"
          invalid
        />
        <span class="ds-field-error">
          Jumlah melebihi kapasitas lini jahit.
        </span>
      </div>

      <div class="dialog-field dialog-field-full">
        <Label for="demo-notes">Catatan</Label>
        <Textarea
          id="demo-notes"
          :rows="3"
          placeholder="Detail bahan, warna, atau instruksi khusus..."
        />
      </div>
    </div>

    <div class="component-row component-row-spaced">
      <label class="component-inline-control">
        <Checkbox v-model="checked" />
        Tampilkan perintah selesai
      </label>

      <label class="component-inline-control">
        <Switch v-model="switchOn" />
        Notifikasi deadline
      </label>
    </div>
  </Showcase>

  <Showcase
    title="Select, combobox, dan tanggal"
    description="Select tunggal, select dengan pencarian, pemilih tanggal, dan rentang yang boleh melewati bulan."
  >
    <div class="component-form-grid">
      <div class="dialog-field">
        <Label for="demo-status">Status Produksi</Label>
        <Select
          :model-value="status"
          @update:model-value="(value) => (status = value as OrderStatus)"
        >
          <SelectTrigger id="demo-status" aria-label="Status produksi">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem
              v-for="option in ALL_STATUSES"
              :key="option"
              :value="option"
            >
              {{ ORDER_STATUS_LABELS[option] }}
            </SelectItem>
          </SelectContent>
        </Select>
        <span class="field-hint">
          Navigasi panah, Enter untuk memilih, Esc untuk menutup.
        </span>
      </div>

      <div class="dialog-field">
        <Label for="demo-customer">Pelanggan</Label>
        <Combobox
          id="demo-customer"
          v-model="customer"
          :options="CUSTOMER_OPTIONS"
          placeholder="Pilih pelanggan"
          search-placeholder="Cari nama pelanggan..."
          aria-label="Pelanggan"
        />
        <span class="field-hint">
          Ketik untuk menyaring; ikon hapus mengosongkan pilihan.
        </span>
      </div>

      <div class="dialog-field">
        <Label for="demo-deadline">Deadline Produksi</Label>
        <DatePicker id="demo-deadline" v-model="deadline" />
        <span class="field-hint">
          Nilai disimpan sebagai ISO YYYY-MM-DD.
        </span>
      </div>

      <div class="dialog-field">
        <Label for="demo-range">Periode Laporan</Label>
        <DateRangePicker id="demo-range" v-model="reportRange" />
        <span class="field-hint">
          Pilih tanggal mulai lalu akhir, termasuk lintas bulan.
        </span>
      </div>
    </div>

    <div class="component-note">
      <Icon :path="mdiInformationOutline" :size="18" />
      <span>
        DateRangePicker baru didokumentasikan di galeri dan belum dipasang
        sebagai filter Perintah Produksi.
      </span>
    </div>
  </Showcase>

  <Showcase
    title="Badge status"
    description="Status produksi dan prioritas selalu membawa teks, bukan hanya warna."
  >
    <div class="component-row">
      <StatusBadge
        v-for="option in ALL_STATUSES"
        :key="option"
        :status="option"
      />
    </div>
    <div class="component-row">
      <PriorityBadge
        v-for="priority in ALL_PRIORITIES"
        :key="priority"
        :priority="priority"
      />
      <Badge tone="orange" dot>Produksi aktif</Badge>
      <Badge tone="neutral">Arsip</Badge>
    </div>
  </Showcase>

  <Showcase
    title="Progress dan avatar"
    description="Progress memakai warna status; avatar memakai inisial agar tetap ringan."
  >
    <div class="component-progress-list">
      <div>
        <span>Cutting · 35%</span>
        <Progress :value="35" tone="blue" label="Cutting 35 persen" />
      </div>
      <div>
        <span>Jahit · 68%</span>
        <Progress :value="68" tone="orange" label="Jahit 68 persen" />
      </div>
      <div>
        <span>Selesai · 100%</span>
        <Progress :value="100" tone="green" label="Selesai 100 persen" />
      </div>
    </div>

    <div class="component-row">
      <Avatar name="Andi Pratama" size="sm" />
      <Avatar name="Sinta Maharani" size="md" />
      <Avatar name="Raka Wijaya" size="lg" tone="orange" />
      <Avatar name="Nadia Putri" size="md" tone="light" />
    </div>
  </Showcase>

  <Showcase
    title="Tab"
    description="Tab dipakai untuk memisahkan sudut pandang tanpa meninggalkan halaman."
  >
    <Tabs default-value="produksi">
      <TabsList>
        <TabsTrigger value="produksi">Produksi</TabsTrigger>
        <TabsTrigger value="kualitas">Kualitas</TabsTrigger>
        <TabsTrigger value="pengiriman">Pengiriman</TabsTrigger>
      </TabsList>
      <TabsContent value="produksi" class="component-tab-panel">
        <strong>24 perintah aktif</strong>
        <span>7 cutting, 10 jahit, 4 finishing, 3 QC.</span>
      </TabsContent>
      <TabsContent value="kualitas" class="component-tab-panel">
        <strong>Reject rate 2,4%</strong>
        <span>5 pcs reject dari 210 pcs yang diperiksa hari ini.</span>
      </TabsContent>
      <TabsContent value="pengiriman" class="component-tab-panel">
        <strong>92% tepat waktu</strong>
        <span>2 perintah mendekati deadline dalam 3 hari ke depan.</span>
      </TabsContent>
    </Tabs>
  </Showcase>

  <Showcase
    title="Dialog dan toast"
    description="Dialog untuk keputusan penting; toast untuk umpan balik singkat."
  >
    <div class="component-row">
      <Button @click="dialogOpen = true">Buka Dialog</Button>
      <Button
        variant="secondary"
        @click="
          toast({
            title: 'Perintah produksi berhasil disimpan',
            description: 'PRD-2611-025 masuk ke tahap Menunggu.',
            variant: 'success',
          })
        "
      >
        <Icon :path="mdiCheckCircleOutline" :size="18" />
        Toast Sukses
      </Button>
      <Button
        variant="danger"
        @click="
          toast({
            title: 'Gagal menyimpan',
            description: 'Jumlah produksi harus lebih dari nol.',
            variant: 'error',
          })
        "
      >
        <Icon :path="mdiAlertCircleOutline" :size="18" />
        Toast Error
      </Button>
      <Button
        variant="ghost"
        @click="
          toast({
            title: 'Mode demo',
            description: 'Data ini belum terhubung ke backend.',
            variant: 'info',
          })
        "
      >
        <Icon :path="mdiInformationOutline" :size="18" />
        Toast Info
      </Button>
    </div>

    <Dialog v-model:open="dialogOpen">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Hapus perintah produksi?</DialogTitle>
          <DialogDescription>
            Perintah PRD-2611-024 akan dihapus dari daftar demo. Tindakan ini
            tidak dapat dibatalkan.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <DialogClose as-child>
            <Button variant="secondary">Batal</Button>
          </DialogClose>
          <Button
            variant="danger"
            @click="
              () => {
                dialogOpen = false;
                toast({
                  title: 'Perintah produksi dihapus',
                  description: 'PRD-2611-024 dihapus dari daftar demo.',
                  variant: 'success',
                });
              }
            "
          >
            <Icon :path="mdiTrashCanOutline" :size="18" />
            Hapus Order
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </Showcase>

  <Showcase
    title="Tabel"
    description="Header abu-abu, baris ringan, dan aksi di ujung kanan."
  >
    <div class="table-scroll component-table">
      <table class="ds-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Model</th>
            <th>Status</th>
            <th>Progress</th>
            <th scope="col" aria-label="Aksi" />
          </tr>
        </thead>
        <tbody>
          <tr v-for="order in PRODUCTION_ORDERS.slice(0, 4)" :key="order.id">
            <td>
              <span class="code-badge">{{ order.code }}</span>
            </td>
            <td>
              <span class="table-primary">{{ order.model }}</span>
            </td>
            <td>
              <StatusBadge :status="order.status" />
            </td>
            <td>
              <div class="table-progress">
                <Progress
                  :value="order.progress"
                  :tone="order.progress >= 90 ? 'green' : 'orange'"
                  :label="`Progress ${order.code}`"
                />
                <span>{{ order.progress }}%</span>
              </div>
            </td>
            <td>
              <button
                type="button"
                class="table-action-btn"
                :aria-label="`Aksi ${order.code}`"
              >
                <Icon :path="mdiDotsHorizontal" :size="19" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </Showcase>

  <Showcase
    title="State"
    description="Loading, kosong, dan error harus terasa seperti bagian dari produk."
  >
    <div class="component-state-grid">
      <div class="component-state-card">
        <span class="component-state-label">Loading</span>
        <TableSkeleton :rows="3" />
      </div>

      <div class="component-state-card">
        <span class="component-state-label">Kosong</span>
        <EmptyState
          title="Belum ada order"
          description="Perintah produksi baru akan muncul di sini setelah dibuat."
        />
      </div>

      <div class="component-state-card">
        <span class="component-state-label">Error</span>
        <div class="component-error-box">
          <Icon :path="mdiAlertCircleOutline" :size="20" />
          <div>
            <strong>Gagal memuat data</strong>
            <p>Coba muat ulang halaman atau periksa koneksi API.</p>
          </div>
        </div>
        <Button variant="secondary" size="sm">Muat ulang</Button>
      </div>
    </div>
  </Showcase>
</template>
