import type {
  OrderStatus,
  Priority,
  ProductionOrderDetail,
  UserRole,
} from "@/types";

export const ALL = "semua";

export type StatusFilter = OrderStatus | typeof ALL;
export type PriorityFilter = Priority | typeof ALL;

export type OrderProgressTone = "green" | "blue" | "orange" | "amber";

/** Apakah pengguna boleh membuat atau mengubah perintah produksi. */
export function canWriteOrders(role?: UserRole | null): boolean {
  return role === "admin" || role === "operator";
}

/** Warna progress yang sama dengan tabel daftar dan kartu antrean. */
export function progressTone(progress: number): OrderProgressTone {
  if (progress >= 100) return "green";
  if (progress >= 70) return "blue";
  if (progress > 0) return "orange";
  return "amber";
}

/**
 * Ambil detail perintah produksi untuk dialog ubah dari daftar.
 *
 * Endpoint halaman yang sama merespons JSON bila diminta tanpa header
 * Inertia; dipakai agar dialog dapat dibuka tanpa berpindah halaman.
 */
export async function fetchProductionOrderDetail(
  id: string,
): Promise<ProductionOrderDetail> {
  const response = await fetch(`/perintah-produksi/${id}`, {
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
    },
    credentials: "same-origin",
  });

  const data = (await response.json().catch(() => null)) as
    | (ProductionOrderDetail & { detail?: string; message?: string })
    | null;

  if (!response.ok || data === null) {
    throw new Error(
      data?.detail ??
        data?.message ??
        "Detail perintah produksi gagal dimuat.",
    );
  }

  return data;
}

/** Ambil pesan error pertama dari objek error validasi Inertia. */
export function firstFormError(errors: Record<string, string>): string | null {
  const first = Object.values(errors).find(
    (message) => typeof message === "string" && message.length > 0,
  );

  return first ?? null;
}
