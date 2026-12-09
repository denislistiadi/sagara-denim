<script setup lang="ts">
import { computed, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { mdiChevronDown, mdiLogout } from "@mdi/js";
import Icon from "@/components/Icon.vue";
import Avatar from "@/components/ui/Avatar.vue";
import DropdownMenu from "@/components/ui/DropdownMenu.vue";
import DropdownMenuContent from "@/components/ui/DropdownMenuContent.vue";
import DropdownMenuItem from "@/components/ui/DropdownMenuItem.vue";
import DropdownMenuLabel from "@/components/ui/DropdownMenuLabel.vue";
import DropdownMenuSeparator from "@/components/ui/DropdownMenuSeparator.vue";
import DropdownMenuTrigger from "@/components/ui/DropdownMenuTrigger.vue";
import { DEMO_USER, sessionUser } from "@/lib/auth";
import { USER_ROLE_LABELS } from "@/lib/labels";

const page = usePage();
const loggingOut = ref(false);

const authUser = computed(() => sessionUser(page.props as Record<string, unknown>));
const user = computed(() => authUser.value ?? DEMO_USER);
const isDemo = computed(() => authUser.value === null);
const roleLabel = computed(() => USER_ROLE_LABELS[user.value.role]);

function handleLogout() {
  if (loggingOut.value) {
    return;
  }

  loggingOut.value = true;

  if (isDemo.value) {
    router.visit("/");
    loggingOut.value = false;
    return;
  }

  router.post("/logout", {}, {
    onFinish: () => {
      loggingOut.value = false;
    },
  });
}
</script>

<template>
  <DropdownMenu>
    <DropdownMenuTrigger as-child>
      <button
        type="button"
        class="user-profile-btn"
        :aria-label="`Menu profil ${user.name}`"
      >
        <Avatar :name="user.name" size="sm" />
        <span class="user-info-text">
          <span class="user-name-text">{{ user.name }}</span>
          <span class="user-role-text">{{ roleLabel }}</span>
        </span>
        <Icon
          :path="mdiChevronDown"
          :size="17"
          class="user-menu-chevron"
        />
      </button>
    </DropdownMenuTrigger>

    <DropdownMenuContent align="end" class="user-menu-content">
      <DropdownMenuLabel>
        <div class="user-menu-header">
          <Avatar :name="user.name" size="md" />
          <div class="user-menu-identity">
            <div class="user-popup-name">{{ user.name }}</div>
            <div class="user-popup-email">{{ user.email }}</div>
            <span class="user-role-badge">{{ roleLabel }}</span>
          </div>
        </div>
      </DropdownMenuLabel>

      <DropdownMenuSeparator />

      <DropdownMenuItem
        danger
        :disabled="loggingOut"
        @select="handleLogout"
      >
        <Icon :path="mdiLogout" :size="18" />
        {{ loggingOut ? "Sedang keluar..." : "Keluar" }}
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>
