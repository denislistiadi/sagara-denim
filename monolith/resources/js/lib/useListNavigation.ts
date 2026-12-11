import { ref, watch, type Ref } from "vue";
import { router } from "@inertiajs/vue3";

export type ListActiveFilter = "aktif" | "nonaktif" | "semua";

export interface ListFilterState {
  search: string;
  active: ListActiveFilter;
  page: number;
  page_size: number;
}

export type ListFilterValue = string | number | boolean | null | undefined;

export type ListExtraFilters = Record<string, ListFilterValue>;

export interface ListNavigationOptions<T extends ListExtraFilters> {
  /** Filter tambahan yang dibaca dari props halaman. */
  extraFilters?: () => T;
  /** Nilai default filter tambahan; nilai default tidak dikirim ke query. */
  extraDefaults?: Partial<T>;
  /** Sertakan `active` pada query string (default true). */
  includeActive?: boolean;
  /** Sertakan `search` pada query string (default true). */
  includeSearch?: boolean;
}

/**
 * Sinkronkan pencarian, filter, dan halaman dengan query string Inertia.
 *
 * Pencarian ditunda 300 ms agar setiap ketikan tidak memicu request baru,
 * sementara perubahan filter langsung kembali ke halaman pertama.
 *
 * Filter tambahan (misalnya kategori bahan atau tipe mutasi) dapat diberikan
 * lewat `extraFilters`. Nilai yang sama dengan `extraDefaults` tidak ikut
 * dikirim sehingga URL tetap ringkas.
 */
export function useListNavigation<T extends ListExtraFilters = ListExtraFilters>(
  url: string,
  filters: () => ListFilterState,
  options: ListNavigationOptions<T> = {},
) {
  const initial = filters();
  const extraDefaults = (options.extraDefaults ?? {}) as T;
  const extra = ref({
    ...extraDefaults,
    ...(options.extraFilters?.() ?? {}),
  }) as Ref<T>;
  const search = ref(initial.search);
  const active = ref<ListActiveFilter>(initial.active);
  const page = ref(initial.page);
  const pageSize = ref(initial.page_size);
  const loading = ref(false);
  const searchDirty = ref(false);

  const includeActive = options.includeActive !== false;
  const includeSearch = options.includeSearch !== false;

  let searchTimer: number | undefined;

  watch(
    filters,
    (next) => {
      pageSize.value = next.page_size;

      if (searchDirty.value) {
        if (next.search === search.value.trim()) {
          searchDirty.value = false;
        }
      } else if (next.search !== search.value) {
        search.value = next.search;
      }

      if (next.active !== active.value) {
        active.value = next.active;
      }

      if (next.page !== page.value) {
        page.value = next.page;
      }

      if (options.extraFilters) {
        const current = options.extraFilters();

        for (const key of Object.keys(current) as Array<keyof T>) {
          if (extra.value[key] !== current[key]) {
            extra.value = { ...extra.value, [key]: current[key] };
          }
        }
      }
    },
    { deep: true },
  );

  function clearSearchTimer() {
    if (searchTimer !== undefined) {
      window.clearTimeout(searchTimer);
      searchTimer = undefined;
    }
  }

  function buildParams(nextPage: number): Record<string, string | number | boolean> {
    const params: Record<string, string | number | boolean> = {
      page: nextPage,
      page_size: pageSize.value,
    };

    if (includeActive) {
      params.active = active.value;
    }

    const term = search.value.trim();

    if (includeSearch && term !== "") {
      params.search = term;
    }

    for (const [key, value] of Object.entries(extra.value)) {
      if (value === undefined || value === null || value === "") {
        continue;
      }

      if (value === extraDefaults[key]) {
        continue;
      }

      params[key] = value;
    }

    return params;
  }

  function visit(nextPage = page.value) {
    loading.value = true;

    router.get(url, buildParams(nextPage), {
      preserveScroll: true,
      preserveState: true,
      replace: true,
      onFinish: () => {
        loading.value = false;
      },
    });
  }

  function updateSearch(value: string) {
    search.value = value;
    searchDirty.value = true;
    clearSearchTimer();

    searchTimer = window.setTimeout(() => {
      searchTimer = undefined;
      page.value = 1;
      visit(1);
    }, 300);
  }

  function updateActive(value: ListActiveFilter) {
    active.value = value;
    page.value = 1;
    visit(1);
  }

  function updateExtra<K extends keyof T>(key: K, value: T[K]) {
    extra.value = { ...extra.value, [key]: value };
    page.value = 1;
    visit(1);
  }

  function updateExtras(values: Partial<T>) {
    extra.value = { ...extra.value, ...values };
    page.value = 1;
    visit(1);
  }

  /**
   * Ubah beberapa filter sekaligus dalam satu kunjungan Inertia.
   */
  function updateFilters(values: {
    search?: string;
    active?: ListActiveFilter;
    extra?: Partial<T>;
  }) {
    clearSearchTimer();
    searchDirty.value = false;

    if (values.search !== undefined) {
      search.value = values.search;
    }

    if (values.active !== undefined) {
      active.value = values.active;
    }

    if (values.extra !== undefined) {
      extra.value = { ...extra.value, ...values.extra };
    }

    page.value = 1;
    visit(1);
  }

  function updatePage(value: number) {
    page.value = value;
    visit(value);
  }

  function resetFilters() {
    clearSearchTimer();
    searchDirty.value = false;
    search.value = "";
    active.value = "aktif";
    extra.value = { ...extraDefaults } as T;
    page.value = 1;
    visit(1);
  }

  function ensurePage(totalPages: number) {
    if (totalPages > 0 && page.value > totalPages) {
      updatePage(totalPages);
    }
  }

  return {
    search,
    active,
    page,
    extra,
    loading,
    updateSearch,
    updateActive,
    updateExtra,
    updateExtras,
    updateFilters,
    updatePage,
    resetFilters,
    ensurePage,
  };
}
