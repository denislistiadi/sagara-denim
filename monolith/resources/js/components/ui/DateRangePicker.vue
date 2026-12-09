<script setup lang="ts">
import { computed, nextTick, ref, useAttrs } from "vue";
import { mdiCalendarRange } from "@mdi/js";
import { PopoverContent, PopoverPortal, PopoverRoot } from "reka-ui";
import Icon from "@/components/Icon.vue";
import Button from "@/components/ui/Button.vue";
import Calendar from "@/components/ui/Calendar.vue";
import DateTrigger from "@/components/ui/DateTrigger.vue";
import {
  compareISO,
  formatDateRange,
  formatDateShort,
  startOfMonth,
  todayISO,
  type ISODate,
} from "@/lib/date";
import { cn } from "@/lib/cn";
import type { DateRange } from "@/components/ui/DatePicker.vue";

const INITIAL_MONTH: ISODate = "2026-11-01";

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();

const props = withDefaults(
  defineProps<{
    modelValue?: DateRange | null;
    defaultValue?: DateRange | null;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    clearable?: boolean;
    min?: ISODate;
    max?: ISODate;
    id?: string;
    align?: "start" | "center" | "end";
    ariaLabel?: string;
  }>(),
  {
    defaultValue: null,
    placeholder: "Pilih rentang tanggal",
    disabled: false,
    invalid: false,
    clearable: true,
    align: "start",
    ariaLabel: "Pilih rentang tanggal",
  },
);

const emit = defineEmits<{
  "update:modelValue": [value: DateRange | null];
  change: [value: DateRange | null];
}>();

const uncontrolledValue = ref<DateRange | null>(props.defaultValue);
const open = ref(false);
const currentValue = computed<DateRange | null>(() =>
  props.modelValue !== undefined ? props.modelValue : uncontrolledValue.value,
);
const draft = ref<{ start: ISODate | null; end: ISODate | null }>({
  start: currentValue.value?.start ?? null,
  end: currentValue.value?.end ?? null,
});
const hovered = ref<ISODate | null>(null);
const month = ref(startOfMonth(currentValue.value?.start ?? INITIAL_MONTH));

const canApply = computed(() => Boolean(draft.value.start && draft.value.end));
const isEmptyDraft = computed(() => !draft.value.start && !draft.value.end);

function setValue(nextValue: DateRange | null) {
  if (props.modelValue === undefined) {
    uncontrolledValue.value = nextValue;
  }

  emit("update:modelValue", nextValue);
  emit("change", nextValue);
}

function handleOpenChange(nextOpen: boolean) {
  open.value = nextOpen;

  if (nextOpen) {
    draft.value = {
      start: currentValue.value?.start ?? null,
      end: currentValue.value?.end ?? null,
    };
    hovered.value = null;
    month.value = startOfMonth(currentValue.value?.start ?? todayISO());
  }
}

function handleSelect(date: ISODate) {
  if (!draft.value.start || draft.value.end) {
    draft.value = { start: date, end: null };
    hovered.value = null;
    return;
  }

  if (compareISO(date, draft.value.start) < 0) {
    draft.value = { start: date, end: draft.value.start };
  } else {
    draft.value = { start: draft.value.start, end: date };
  }

  hovered.value = null;
}

function apply() {
  if (!draft.value.start || !draft.value.end) {
    return;
  }

  setValue({ start: draft.value.start, end: draft.value.end });
  open.value = false;
}

function clear(event: MouseEvent) {
  event.stopPropagation();
  setValue(null);
}

function handleHover(date: ISODate | null) {
  if (draft.value.start && !draft.value.end) {
    hovered.value = date;
  }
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
      :label="currentValue ? formatDateRange(currentValue.start, currentValue.end) : ''"
      :placeholder="placeholder"
      :has-value="Boolean(currentValue)"
      :disabled="disabled"
      :invalid="invalid"
      :open="open"
      :clearable="clearable"
      clear-label="Hapus rentang tanggal"
      :id="id"
      :aria-label="ariaLabel"
      @clear="clear"
    >
      <template #prefix>
        <Icon :path="mdiCalendarRange" :size="17" />
      </template>
    </DateTrigger>

    <PopoverPortal>
      <PopoverContent
        :class="
          cn(
            'ds-popover ds-datepicker-content ds-datepicker-range-content',
          )
        "
        data-ds-overlay=""
        :align="align"
        :side-offset="6"
        :collision-padding="12"
        @open-auto-focus="handleOpenAutoFocus"
      >
        <div class="ds-datepicker-range-intro">
          <span>
            {{
              draft.start && !draft.end
                ? "Pilih tanggal akhir"
                : draft.start && draft.end
                  ? "Rentang siap diterapkan"
                  : "Pilih tanggal mulai"
            }}
          </span>
        </div>

        <Calendar
          v-model:month="month"
          :range="draft"
          :hovered="hovered"
          :min="min"
          :max="max"
          @hover="handleHover"
          @select="handleSelect"
        />

        <div class="ds-range-summary">
          <div>
            <span>Mulai</span>
            <strong>
              {{ draft.start ? formatDateShort(draft.start) : "Belum dipilih" }}
            </strong>
          </div>
          <div>
            <span>Akhir</span>
            <strong>
              {{ draft.end ? formatDateShort(draft.end) : "Belum dipilih" }}
            </strong>
          </div>
        </div>

        <div class="ds-datepicker-footer ds-datepicker-actions">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            :disabled="isEmptyDraft"
            @click="
              () => {
                draft = { start: null, end: null };
                hovered = null;
                setValue(null);
                open = false;
              }
            "
          >
            Reset
          </Button>
          <Button type="button" size="sm" :disabled="!canApply" @click="apply">
            Terapkan
          </Button>
        </div>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
