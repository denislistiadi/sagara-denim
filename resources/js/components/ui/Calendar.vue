<script lang="ts">
export interface CalendarRange {
  start?: string | null;
  end?: string | null;
}
</script>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from "vue";
import { mdiChevronLeft, mdiChevronRight } from "@mdi/js";
import Icon from "@/components/Icon.vue";
import {
  addDays,
  formatDateLong,
  formatMonthYear,
  getCalendarDays,
  isDateDisabled,
  isToday,
  normalizeRange,
  shiftMonth,
  startOfMonth,
  WEEKDAYS_SHORT,
  type CalendarDay,
  type ISODate,
} from "@/lib/date";
import { cn } from "@/lib/cn";

const props = withDefaults(
  defineProps<{
    month: ISODate;
    selected?: ISODate | null;
    range?: CalendarRange;
    hovered?: ISODate | null;
    min?: ISODate;
    max?: ISODate;
  }>(),
  { selected: null, hovered: null },
);

const emit = defineEmits<{
  "update:month": [month: ISODate];
  select: [date: ISODate];
  hover: [date: ISODate | null];
}>();

const days = computed(() => getCalendarDays(props.month));
const gridRef = ref<HTMLDivElement | null>(null);
const rangeStart = computed(() => props.range?.start ?? null);
const rangeEnd = computed(() => props.range?.end ?? null);
const isPreviewing = computed(
  () => Boolean(rangeStart.value && !rangeEnd.value && props.hovered),
);
const effectiveEnd = computed(() =>
  rangeEnd.value ?? (isPreviewing.value ? props.hovered : null),
);
const normalizedRange = computed<[ISODate, ISODate] | null>(() => {
  if (rangeStart.value && effectiveEnd.value) {
    return normalizeRange(rangeStart.value, effectiveEnd.value);
  }

  return rangeStart.value ? [rangeStart.value, rangeStart.value] : null;
});

const initialFocus =
  props.selected ?? rangeStart.value ?? startOfMonth(props.month);
const focusedDate = ref<ISODate>(initialFocus);
const pendingFocus = ref<ISODate | null>(null);

const activeDate = computed(() =>
  days.value.some((day) => day.iso === focusedDate.value)
    ? focusedDate.value
    : startOfMonth(props.month),
);

watch(
  () => props.month,
  async () => {
    const pending = pendingFocus.value;

    if (!pending) {
      return;
    }

    await nextTick();

    const target = gridRef.value?.querySelector<HTMLButtonElement>(
      `[data-date="${pending}"]`,
    );

    if (target) {
      target.focus();
      pendingFocus.value = null;
    }
  },
);

function focusDay(date: ISODate) {
  if (isDateDisabled(date, props.min, props.max)) {
    return;
  }

  focusedDate.value = date;

  const target = gridRef.value?.querySelector<HTMLButtonElement>(
    `[data-date="${date}"]`,
  );

  if (target) {
    target.focus();
    return;
  }

  pendingFocus.value = date;
  emit("update:month", startOfMonth(date));
}

function changeMonth(offset: -1 | 1) {
  const nextMonth = startOfMonth(addDays(props.month, offset === -1 ? -1 : 32));

  focusedDate.value = nextMonth;
  emit("update:month", nextMonth);
}

function handleDayKeyDown(
  event: KeyboardEvent,
  date: ISODate,
  weekday: number,
) {
  let target: ISODate | null = null;

  switch (event.key) {
    case "ArrowLeft":
      target = addDays(date, -1);
      break;
    case "ArrowRight":
      target = addDays(date, 1);
      break;
    case "ArrowUp":
      target = addDays(date, -7);
      break;
    case "ArrowDown":
      target = addDays(date, 7);
      break;
    case "Home":
      target = addDays(date, -weekday);
      break;
    case "End":
      target = addDays(date, 6 - weekday);
      break;
    case "PageUp":
      target = shiftMonth(date, -1);
      break;
    case "PageDown":
      target = shiftMonth(date, 1);
      break;
    default:
      return;
  }

  event.preventDefault();
  focusDay(target);
}

function isRangeBoundaryStart(day: CalendarDay) {
  const range = normalizedRange.value;
  return Boolean(
    range && range[0] !== range[1] && day.iso === range[0],
  );
}

function isRangeBoundaryEnd(day: CalendarDay) {
  const range = normalizedRange.value;
  return Boolean(
    range && range[0] !== range[1] && day.iso === range[1],
  );
}

function isInRange(day: CalendarDay) {
  const range = normalizedRange.value;
  return Boolean(
    !isDateDisabled(day.iso, props.min, props.max) &&
      range &&
      day.iso >= range[0] &&
      day.iso <= range[1],
  );
}

function isSelectedDay(day: CalendarDay) {
  return Boolean(
    !isDateDisabled(day.iso, props.min, props.max) &&
      (props.selected === day.iso ||
        rangeStart.value === day.iso ||
        rangeEnd.value === day.iso),
  );
}

function dayClasses(day: CalendarDay, index: number) {
  const disabled = isDateDisabled(day.iso, props.min, props.max);
  const range = normalizedRange.value;
  const showRange = Boolean(range && range[0] !== range[1]);
  const selected = isSelectedDay(day);
  const inRange = isInRange(day);
  const boundaryStart = isRangeBoundaryStart(day);
  const boundaryEnd = isRangeBoundaryEnd(day);

  return cn(
    "ds-calendar-day",
    !day.inMonth && "ds-calendar-day-outside",
    day.isWeekend && "ds-calendar-day-weekend",
    isToday(day.iso) && "ds-calendar-day-today",
    selected && "ds-calendar-day-selected",
    boundaryStart && "ds-calendar-day-range-start",
    boundaryEnd && "ds-calendar-day-range-end",
    inRange &&
      !selected &&
      showRange &&
      (isPreviewing.value
        ? "ds-calendar-day-preview"
        : "ds-calendar-day-range"),
    inRange && index % 7 === 0 && !boundaryStart && "ds-calendar-day-week-start",
    inRange && index % 7 === 6 && !boundaryEnd && "ds-calendar-day-week-end",
    disabled && "ds-calendar-day-disabled",
    activeDate.value === day.iso && "ds-calendar-day-focus",
  );
}
</script>

<template>
  <div :class="cn('ds-calendar')">
    <div class="ds-calendar-head">
      <button
        type="button"
        class="ds-calendar-nav"
        aria-label="Bulan sebelumnya"
        @click="changeMonth(-1)"
      >
        <Icon :path="mdiChevronLeft" :size="18" />
      </button>
      <span class="ds-calendar-title" aria-live="polite">
        {{ formatMonthYear(month) }}
      </span>
      <button
        type="button"
        class="ds-calendar-nav"
        aria-label="Bulan berikutnya"
        @click="changeMonth(1)"
      >
        <Icon :path="mdiChevronRight" :size="18" />
      </button>
    </div>

    <div class="ds-calendar-weekdays" aria-hidden="true">
      <span v-for="weekday in WEEKDAYS_SHORT" :key="weekday">{{ weekday }}</span>
    </div>

    <div
      ref="gridRef"
      class="ds-calendar-grid"
      role="group"
      :aria-label="`Kalender ${formatMonthYear(month)}`"
      @mouseleave="emit('hover', null)"
    >
      <button
        v-for="(day, index) in days"
        :key="day.iso"
        type="button"
        :data-date="day.iso"
        :class="dayClasses(day, index)"
        :aria-label="formatDateLong(day.iso)"
        :aria-pressed="isSelectedDay(day) || undefined"
        :aria-current="isToday(day.iso) ? 'date' : undefined"
        :aria-disabled="
          isDateDisabled(day.iso, min, max) || undefined
        "
        :disabled="isDateDisabled(day.iso, min, max)"
        :tabindex="activeDate === day.iso ? 0 : -1"
        @click="emit('select', day.iso)"
        @focus="focusedDate = day.iso"
        @mouseenter="emit('hover', day.iso)"
        @keydown="handleDayKeyDown($event, day.iso, day.weekday)"
      >
        {{ day.day }}
      </button>
    </div>
  </div>
</template>
