import { onBeforeUnmount, onMounted, ref } from "vue";

/**
 * Reaktif terhadap media query, aman untuk SSR.
 *
 * Nilai awal selalu `false` saat SSR, lalu disinkronkan setelah mount.
 */
export function useMediaQuery(query: string): Readonly<{ value: boolean }> {
  const matches = ref(false);
  let mediaQuery: MediaQueryList | null = null;

  function update(event: MediaQueryList | MediaQueryListEvent) {
    matches.value = event.matches;
  }

  onMounted(() => {
    mediaQuery = window.matchMedia(query);
    update(mediaQuery);
    mediaQuery.addEventListener("change", update);
  });

  onBeforeUnmount(() => {
    mediaQuery?.removeEventListener("change", update);
  });

  return matches;
}
