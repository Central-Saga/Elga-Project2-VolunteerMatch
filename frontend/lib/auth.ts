import { AuthUserSchema, type AuthUser } from "../api/schemas";

export type { AuthUser };

const AUTH_USER_KEY = "auth_user";

export function getStoredUser(): AuthUser | null {
  if (typeof window === "undefined") {
    return null;
  }

  const storedUser = localStorage.getItem(AUTH_USER_KEY);
  if (!storedUser) {
    return null;
  }

  try {
    const parsed = AuthUserSchema.safeParse(JSON.parse(storedUser));
    return parsed.success ? parsed.data : null;
  } catch {
    return null;
  }
}

export function setStoredUser(user: AuthUser): void {
  if (typeof window === "undefined") {
    return;
  }
  localStorage.setItem(AUTH_USER_KEY, JSON.stringify(user));
}

export function getStoredToken(): string | null {
  // Authentication uses httpOnly cookies managed by the backend; never store tokens in localStorage.
  return null;
}

export function logoutUser(): void {
  if (typeof window === "undefined") {
    return;
  }
  localStorage.removeItem(AUTH_USER_KEY);
}
