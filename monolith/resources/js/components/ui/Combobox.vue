<script lang="ts">
export interface ComboboxOption {
  value: string;
  label: string;
  description?: string;
  disabled?: boolean;
}
</script>

<script setup lang="ts">
import { computed, nextTick, ref, useAttrs, useId, watch } from "vue";
import { mdiCheck, mdiChevronDown, mdiClose } from "@mdi/js";
import {
  PopoverContent,
  PopoverPortal,
  PopoverRoot,
  PopoverTrigger,
} from "reka-ui";
import Icon from "@/components/Icon.vue";
import ControlShell from "@/components/ui/ControlShell.vue";
import SearchInput from "@/components/ui/SearchInput.vue";
import { cn } from "@/lib/cn";

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();

const props = withDefaults(
  defineProps<{
    options: readonly ComboboxOption[];
    modelValue?: string;
    defaultValue?: string;
    placeholder?: string;
    searchPlaceholder?: string;
    emptyMessage?: string;
    disabled?: boolean;
    invalid?: boolean;
    clearable?: boolean;
    prefix?: string;
    id?: string;
    name?: string;
    align?: "start" | "center" | "end";
    ariaLabel?: string;
  }>(),
  {
    defaultValue: "",
    placeholder: "Pilih opsi",
    searchPlaceholder: "Cari...",
    emptyMessage: "Tidak ada hasil.",
    disabled: false,
    invalid: false,
    clearable: true,
    align: "start",
  },
);

const emit = defineEmits<{
  "update:modelValue": [value: string];
  change: [value: string];
}>();

const listboxId = useId();
const listRef = ref<HTMLElement | null>(null);
const uncontrolledValue = ref(props.defaultValue);
const open = ref(false);
const query = ref("");
const activeIndex = ref(0);

const currentValue = computed(() =>
  props.modelValue !== undefined ? props.modelValue : uncontrolledValue.value,
);

const selectedOption = computed(() =>
  props.options.find((option) => option.value === currentValue.value),
);

const filteredOptions = computed(() => {
  const normalizedQuery = query.value.trim().toLowerCase();

  if (!normalizedQuery) {
    return props.options;
  }

  return props.options.filter((option) =>
    `${option.label} ${option.description ?? ""}`
      .toLowerCase()
      .includes(normalizedQuery),
  );
});

const activeDescendant = computed(() =>
  filteredOptions.value[activeIndex.value]
    ? `${listboxId}-option-${activeIndex.value}`
    : undefined,
);

watch(
  [activeIndex, open, () => filteredOptions.value.length],
  async () => {
    if (!open.value) {
      return;
    }

    await nextTick();

    const active = listRef.value?.querySelector<HTMLElement>(
      `[data-option-index="${activeIndex.value}"]`,
    );

    active?.scrollIntoView({ block: "nearest" });
  },
);

function handleOpenChange(nextOpen: boolean) {
  open.value = nextOpen;

  if (nextOpen) {
    const selectedIndex = props.options.findIndex(
      (option) => option.value === currentValue.value,
    );
    query.value = "";
    activeIndex.value = selectedIndex >= 0 ? selectedIndex : 0;
  }
}

function commit(option: ComboboxOption) {
  if (option.disabled) {
    return;
  }

  if (props.modelValue === undefined) {
    uncontrolledValue.value = option.value;
  }

  emit("update:modelValue", option.value);
  emit("change", option.value);
  open.value = false;
}

function clear(event: MouseEvent) {
  event.stopPropagation();

  if (props.disabled) {
    return;
  }

  if (props.modelValue === undefined) {
    uncontrolledValue.value = "";
  }

  emit("update:modelValue", "");
  emit("change", "");
}

function moveActive(direction: 1 | -1) {
  if (filteredOptions.value.length === 0) {
    return;
  }

  let nextIndex = activeIndex.value;

  for (let step = 0; step < filteredOptions.value.length; step += 1) {
    nextIndex =
      (nextIndex + direction + filteredOptions.value.length) %
      filteredOptions.value.length;

    if (!filteredOptions.value[nextIndex]?.disabled) {
      activeIndex.value = nextIndex;
      return;
    }
  }
}

function handleKeyDown(event: KeyboardEvent) {
  if (event.key === "ArrowDown") {
    event.preventDefault();
    moveActive(1);
    return;
  }

  if (event.key === "ArrowUp") {
    event.preventDefault();
    moveActive(-1);
    return;
  }

  if (event.key === "Home") {
    event.preventDefault();
    activeIndex.value = 0;
    return;
  }

  if (event.key === "End") {
    event.preventDefault();
    activeIndex.value = filteredOptions.value.length - 1;
    return;
  }

  if (event.key === "Enter") {
    event.preventDefault();
    const option = filteredOptions.value[activeIndex.value];
    if (option) {
      commit(option);
    }
    return;
  }

  if (event.key === "Escape") {
    event.preventDefault();
    open.value = false;
  }
}

function handleOpenAutoFocus(event: Event) {
  event.preventDefault();

  const content = event.currentTarget as HTMLElement | null;

  void nextTick(() => {
    content?.querySelector<HTMLElement>("input[type='search']")?.focus();
  });
}
</script>

<template>
  <PopoverRoot :open="open" @update:open="handleOpenChange">
    <ControlShell
      :class="cn('ds-combobox', attrs.class as string | undefined)"
      :prefix="prefix"
      :show-suffix="clearable && Boolean(selectedOption)"
      :invalid="invalid"
      :disabled="disabled"
      :data-state="open ? 'open' : undefined"
    >
      <template #suffix>
        <button
          type="button"
          class="ds-control-clear"
          :disabled="disabled"
          aria-label="Hapus pilihan"
          @click="clear"
        >
          <Icon :path="mdiClose" :size="15" />
        </button>
      </template>

      <PopoverTrigger as-child>
        <button
          :id="id"
          type="button"
          class="ds-combobox-trigger"
          role="combobox"
          :aria-label="ariaLabel"
          :aria-expanded="open"
          aria-haspopup="listbox"
          :aria-controls="open ? listboxId : undefined"
          :disabled="disabled"
        >
          <span
            :class="
              cn('ds-control-value', !selectedOption && 'ds-control-placeholder')
            "
          >
            {{ selectedOption?.label ?? placeholder }}
          </span>
          <Icon
            :path="mdiChevronDown"
            :size="18"
            class="ds-combobox-chevron"
          />
        </button>
      </PopoverTrigger>
    </ControlShell>

    <input v-if="name" type="hidden" :name="name" :value="currentValue" />

    <PopoverPortal>
      <PopoverContent
        :class="cn('ds-popover ds-combobox-content')"
        data-ds-overlay=""
        :align="align"
        :side-offset="6"
        @open-auto-focus="handleOpenAutoFocus"
      >
        <SearchInput
          :model-value="query"
          :placeholder="searchPlaceholder"
          aria-label="Cari pilihan"
          aria-autocomplete="list"
          :aria-controls="listboxId"
          :aria-activedescendant="activeDescendant"
          autocomplete="off"
          wrapper-class-name="ds-combobox-search"
          @update:model-value="
            (value) => {
              query = value;
              activeIndex = 0;
            }
          "
          @keydown="handleKeyDown"
        />

        <div
          :id="listboxId"
          ref="listRef"
          class="ds-combobox-list"
          role="listbox"
          :aria-label="ariaLabel ?? 'Daftar pilihan'"
        >
          <template v-if="filteredOptions.length > 0">
            <button
              v-for="(option, index) in filteredOptions"
              :id="`${listboxId}-option-${index}`"
              :key="option.value"
              type="button"
              :data-option-index="index"
              :class="
                cn(
                  'ds-combobox-option',
                  index === activeIndex && 'ds-combobox-option-active',
                  option.value === currentValue && 'ds-combobox-option-selected',
                )
              "
              role="option"
              :aria-selected="option.value === currentValue"
              :aria-disabled="option.disabled || undefined"
              :disabled="option.disabled"
              :tabindex="-1"
              @mouseenter="activeIndex = index"
              @mousedown.prevent
              @click="commit(option)"
            >
              <span class="ds-combobox-option-copy">
                <span class="ds-combobox-option-label">{{ option.label }}</span>
                <span
                  v-if="option.description"
                  class="ds-combobox-option-description"
                >
                  {{ option.description }}
                </span>
              </span>
              <Icon
                v-if="option.value === currentValue"
                :path="mdiCheck"
                :size="16"
                class="ds-combobox-option-check"
              />
            </button>
          </template>
          <div v-else class="ds-combobox-empty">{{ emptyMessage }}</div>
        </div>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
