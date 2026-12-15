import { onMounted, ref, type Ref } from "vue";
import type { CustomerSummary, ProductSummary, UserSummary } from "@/types";

interface OrderOptionsCache {
  customers: CustomerSummary[];
  products: ProductSummary[];
  users: UserSummary[];
}

interface OptionListResponse<T> {
  items: T[];
  total: number;
}

export interface OrderOptionsState {
  customers: Ref<CustomerSummary[]>;
  products: Ref<ProductSummary[]>;
  users: Ref<UserSummary[]>;
  loading: Ref<boolean>;
  error: Ref<string | null>;
  reload: () => Promise<void>;
}

let cache: OrderOptionsCache | null = null;
let pending: Promise<OrderOptionsCache> | null = null;

async function fetchOptions<T>(
  url: string,
  label: string,
): Promise<T[]> {
  const response = await fetch(url, {
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
    },
    credentials: "same-origin",
  });

  if (!response.ok) {
    throw new Error(`${label} gagal dimuat.`);
  }

  const data = (await response.json()) as OptionListResponse<T>;

  return data.items ?? [];
}

async function loadOptions(): Promise<OrderOptionsCache> {
  if (cache) {
    return cache;
  }

  if (!pending) {
    pending = Promise.all([
      fetchOptions<CustomerSummary>("/options/customers", "Pelanggan"),
      fetchOptions<ProductSummary>("/options/products", "Model produk"),
      fetchOptions<UserSummary>("/options/users", "Pengguna"),
    ])
      .then(([customers, products, users]) => {
        cache = { customers, products, users };

        return cache;
      })
      .finally(() => {
        pending = null;
      });
  }

  return pending;
}

/**
 * Pilihan pelanggan, model, dan pengguna untuk form perintah produksi.
 *
 * Hasil disimpan di cache modul agar berpindah antara daftar dan detail tidak
 * memicu tiga request baru setiap kali.
 */
export function useOrderOptions(): OrderOptionsState {
  const customers = ref<CustomerSummary[]>(cache?.customers ?? []);
  const products = ref<ProductSummary[]>(cache?.products ?? []);
  const users = ref<UserSummary[]>(cache?.users ?? []);
  const loading = ref(cache === null);
  const error = ref<string | null>(null);

  function apply(value: OrderOptionsCache) {
    customers.value = value.customers;
    products.value = value.products;
    users.value = value.users;
  }

  async function reload(): Promise<void> {
    loading.value = true;
    error.value = null;

    try {
      apply(await loadOptions());
    } catch (loadError) {
      error.value =
        loadError instanceof Error
          ? loadError.message
          : "Pilihan master data gagal dimuat.";
    } finally {
      loading.value = false;
    }
  }

  onMounted(() => {
    if (cache) {
      apply(cache);
      loading.value = false;
      return;
    }

    void reload();
  });

  return { customers, products, users, loading, error, reload };
}
