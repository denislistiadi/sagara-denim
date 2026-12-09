import type { UserRole } from "@/types";

export interface SessionUser {
  id: string;
  name: string;
  email: string;
  role: UserRole;
  is_active: boolean;
}

export function sessionUser(
  props: Record<string, unknown>,
): SessionUser | null {
  const auth = props.auth as { user?: SessionUser | null } | undefined;

  return auth?.user ?? null;
}
