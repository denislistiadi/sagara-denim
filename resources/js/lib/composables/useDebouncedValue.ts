import { onBeforeUnmount, ref, watch, type Ref } from "vue";

/**
 * Kembalikan nilai yang terlambat beberapa saat.
 *
 * Dipakai untuk kotak pencarian: setiap ketikan tidak langsung memanggil
 * API, melainkan menunggu `delayMs` sejak ketikan terakhir.
 */
export function useDebouncedValue<T>(value: Ref<T>, delayMs = 300): Ref<T> {
  const debouncedValue = ref(value.value) as Ref<T>;
  let timer: ReturnType<typeof setTimeout> | undefined;

  watch(value, (next) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      debouncedValue.value = next;
    }, delayMs);
  });

  onBeforeUnmount(() => {
    clearTimeout(timer);
  });

  return debouncedValue;
}
