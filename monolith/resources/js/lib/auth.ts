import type { UserRole } from "@/types";

export interface SessionUser {
  id?: string | number;
  name: string;
  email: string;
  role: UserRole;
}

/**
 * Pengguna contoh agar halaman design system tetap bisa dirender sebelum
 * modul autentikasi (Tahap 4) tersedia.
 */
export const DEMO_USER: SessionUser = {
  id: "demo",
  name: "Pengguna Demo",
  email: "demo@sagara.local",
  role: "admin",
};

export function sessionUser(
  props: Record<string, unknown>,
): SessionUser | null {
  const auth = props.auth as { user?: SessionUser | null } | undefined;

  return auth?.user ?? null;
}
