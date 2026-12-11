<script setup lang="ts">
import {
  mdiDotsHorizontal,
  mdiLockReset,
  mdiPencilOutline,
  mdiPowerPlugOffOutline,
  mdiPowerPlugOutline,
} from "@mdi/js";
import Icon from "@/components/Icon.vue";
import Badge, { type BadgeTone } from "@/components/ui/Badge.vue";
import DropdownMenu from "@/components/ui/DropdownMenu.vue";
import DropdownMenuContent from "@/components/ui/DropdownMenuContent.vue";
import DropdownMenuItem from "@/components/ui/DropdownMenuItem.vue";
import DropdownMenuSeparator from "@/components/ui/DropdownMenuSeparator.vue";
import DropdownMenuTrigger from "@/components/ui/DropdownMenuTrigger.vue";
import { formatDateTime } from "@/lib/format";
import { USER_ROLE_LABELS } from "@/lib/labels";
import type { UserRecord, UserRole } from "@/types";

const ROLE_TONE: Record<UserRole, BadgeTone> = {
  admin: "orange",
  operator: "blue",
  qc: "purple",
};

withDefaults(
  defineProps<{
    users: UserRecord[];
    currentUserId?: string;
  }>(),
  { currentUserId: undefined },
);

const emit = defineEmits<{
  edit: [user: UserRecord];
  resetPassword: [user: UserRecord];
  toggleActive: [user: UserRecord];
}>();
</script>

<template>
  <div class="table-scroll">
    <table class="ds-table">
      <thead>
        <tr>
          <th>Nama &amp; Email</th>
          <th>Peran</th>
          <th>Status</th>
          <th>Dibuat</th>
          <th scope="col" aria-label="Aksi" />
        </tr>
      </thead>
      <tbody>
        <tr v-for="user in users" :key="user.id">
          <td>
            <span class="table-primary">{{ user.name }}</span>
            <div class="table-secondary">{{ user.email }}</div>
          </td>
          <td>
            <Badge :tone="ROLE_TONE[user.role]">
              {{ USER_ROLE_LABELS[user.role] }}
            </Badge>
          </td>
          <td>
            <div class="table-inline-badges">
              <Badge :tone="user.is_active ? 'green' : 'neutral'" dot>
                {{ user.is_active ? "Aktif" : "Nonaktif" }}
              </Badge>
              <Badge v-if="user.id === currentUserId" tone="neutral">
                Akun Anda
              </Badge>
            </div>
          </td>
          <td>
            <span class="table-date">
              {{ formatDateTime(user.created_at) }}
            </span>
          </td>
          <td>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <button
                  type="button"
                  class="table-action-btn"
                  :aria-label="`Aksi untuk ${user.name}`"
                >
                  <Icon :path="mdiDotsHorizontal" :size="19" />
                </button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem @select="emit('edit', user)">
                  <Icon :path="mdiPencilOutline" :size="17" />
                  Ubah pengguna
                </DropdownMenuItem>
                <DropdownMenuItem @select="emit('resetPassword', user)">
                  <Icon :path="mdiLockReset" :size="17" />
                  Reset kata sandi
                </DropdownMenuItem>
                <template v-if="user.id !== currentUserId">
                  <DropdownMenuSeparator />
                  <DropdownMenuItem
                    :danger="user.is_active"
                    @select="emit('toggleActive', user)"
                  >
                    <Icon
                      :path="
                        user.is_active
                          ? mdiPowerPlugOffOutline
                          : mdiPowerPlugOutline
                      "
                      :size="17"
                    />
                    {{ user.is_active ? "Nonaktifkan" : "Aktifkan" }}
                  </DropdownMenuItem>
                </template>
              </DropdownMenuContent>
            </DropdownMenu>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
