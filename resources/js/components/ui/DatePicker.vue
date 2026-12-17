<script lang="ts">
export interface DateRange {
  start: string;
  end: string;
}
</script>

<script setup lang="ts">
import { computed, nextTick, ref, useAttrs } from "vue";
import { mdiCalendarOutline } from "@mdi/js";
import { PopoverContent, PopoverPortal, PopoverRoot } from "reka-ui";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import Calendar from "@/components/ui/Calendar.vue";
import DateTrigger from "@/components/ui/DateTrigger.vue";
import {
  formatDateShort,
  isDateDisabled,
  startOfMonth,
  todayISO,
  type ISODate,
} from "@/lib/date";
import { cn } from "@/lib/cn";

const INITIAL_MONTH: ISODate = "2026-11-01";

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();

const props = withDefaults(
  defineProps<{
    modelValue?: ISODate;
    defaultValue?: ISODate;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    clearable?: boolean;
    min?: ISODate;
    max?: ISODate;
    id?: string;
    name?: string;
    align?: "start" | "center" | "end";
    ariaLabel?: string;
  }>(),
  {
    defaultValue: "",
    placeholder: "Pilih tanggal",
    disabled: false,
    invalid: false,
    clearable: true,
    align: "start",
    ariaLabel: "Pilih tanggal",
  },
);

const emit = defineEmits<{
  "update:modelValue": [value: ISODate];
  change: [value: ISODate];
}>();

const uncontrolledValue = ref<ISODate>(props.defaultValue);
const open = ref(false);
const today = ref<ISODate>(INITIAL_MONTH);

const currentValue = computed(() =>
  props.modelValue !== undefined ? props.modelValue : uncontrolledValue.value,
);
const validValue = computed<ISODate | null>(() => currentValue.value || null);

const month = ref(startOfMonth(validValue.value ?? INITIAL_MONTH));
const todayDisabled = computed(() =>
  isDateDisabled(today.value, props.min, props.max),
);

function setValue(nextValue: ISODate) {
  if (props.modelValue === undefined) {
    uncontrolledValue.value = nextValue;
  }

  emit("update:modelValue", nextValue);
  emit("change", nextValue);
}

function handleOpenChange(nextOpen: boolean) {
  open.value = nextOpen;

  if (nextOpen) {
    const now = todayISO();
    today.value = now;
    month.value = startOfMonth(validValue.value ?? now);
  }
}

function commit(nextValue: ISODate) {
  setValue(nextValue);
  open.value = false;
}

function clear(event: MouseEvent) {
  event.stopPropagation();
  setValue("");
}

function handleOpenAutoFocus(event: Event) {
  event.preventDefault();

  const content = event.currentTarget as HTMLElement | null;

  void nextTick(() => {
    const target =
      content?.querySelector<HTMLElement>(".ds-calendar-day[tabindex='0']") ??
      content?.querySelector<HTMLElement>(".ds-calendar-day");
    target?.focus();
  });
}
</script>

<template>
  <PopoverRoot :open="open" @update:open="handleOpenChange">
    <DateTrigger
      :class="attrs.class as string | undefined"
      :label="validValue ? formatDateShort(validValue) : ''"
      :placeholder="placeholder"
      :has-value="Boolean(validValue)"
      :disabled="disabled"
      :invalid="invalid"
      :open="open"
      :clearable="clearable"
      clear-label="Hapus tanggal"
      :id="id"
      :aria-label="ariaLabel"
      @clear="clear"
    >
      <template #prefix>
        <Icon :path="mdiCalendarOutline" :size="17" />
      </template>
    </DateTrigger>

    <input v-if="name" type="hidden" :name="name" :value="currentValue" />

    <PopoverPortal>
      <PopoverContent
        :class="cn('ds-popover ds-datepicker-content')"
        data-ds-overlay=""
        :align="align"
        :side-offset="6"
        :collision-padding="12"
        @open-auto-focus="handleOpenAutoFocus"
      >
        <Calendar
          v-model:month="month"
          :selected="validValue"
          :min="min"
          :max="max"
          @select="commit"
        />

        <div class="ds-datepicker-footer">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            :disabled="!validValue"
            @click="setValue('')"
          >
            Bersihkan
          </Button>
          <Button
            type="button"
            variant="secondary"
            size="sm"
            :disabled="todayDisabled"
            @click="commit(today)"
          >
            Hari ini
          </Button>
        </div>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
