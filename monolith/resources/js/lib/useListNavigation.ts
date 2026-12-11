import { ref, watch } from "vue";
import { router } from "@inertiajs/vue3";

export type ListActiveFilter = "aktif" | "nonaktif" | "semua";

export interface ListFilterState {
  search: string;
  active: ListActiveFilter;
  page: number;
  page_size: number;
}

/**
 * Sinkronkan pencarian, filter status, dan halaman dengan query string Inertia.
 *
 * Pencarian ditunda 300 ms agar setiap ketikan tidak memicu request baru,
 * sementara perubahan filter langsung kembali ke halaman pertama.
 */
export function useListNavigation(
  url: string,
  filters: () => ListFilterState,
) {
  const initial = filters();
  const search = ref(initial.search);
  const active = ref<ListActiveFilter>(initial.active);
  const page = ref(initial.page);
  const pageSize = ref(initial.page_size);
  const loading = ref(false);
  const searchDirty = ref(false);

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
    },
    { deep: true },
  );

  function clearSearchTimer() {
    if (searchTimer !== undefined) {
      window.clearTimeout(searchTimer);
      searchTimer = undefined;
    }
  }

  function visit(nextPage = page.value) {
    const term = search.value.trim();
    const params: Record<string, string | number> = {
      page: nextPage,
      page_size: pageSize.value,
      active: active.value,
    };

    if (term !== "") {
      params.search = term;
    }

    loading.value = true;

    router.get(url, params, {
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

  function updatePage(value: number) {
    page.value = value;
    visit(value);
  }

  function resetFilters() {
    clearSearchTimer();
    searchDirty.value = false;
    search.value = "";
    active.value = "aktif";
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
    loading,
    updateSearch,
    updateActive,
    updatePage,
    resetFilters,
    ensurePage,
  };
}
