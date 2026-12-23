import { z } from "zod";
import { ApiErrorPayloadSchema } from "./schemas";
import { logoutUser } from "../lib/auth";

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://localhost:8000/api";

export type ApiOptions<T = unknown> = RequestInit & {
  token?: string;
  schema?: z.ZodType<T>;
  cacheTtlMs?: number;
};

export class ApiHttpError extends Error {
  readonly status: number;
  readonly fieldErrors: Record<string, string[]>;

  constructor(status: number, message: string, fieldErrors: Record<string, string[]>) {
    super(message);
    this.name = "ApiHttpError";
    this.status = status;
    this.fieldErrors = fieldErrors;
  }
}

const getCache = new Map<string, { expiresAt: number; value: unknown }>();
const inflightControllers = new Map<string, AbortController>();

export function invalidateApiCache(prefix?: string): void {
  if (!prefix) {
    getCache.clear();
    return;
  }
  for (const key of getCache.keys()) {
    if (key.startsWith(prefix)) {
      getCache.delete(key);
    }
  }
}

export async function apiFetch<T = unknown>(
  endpoint: string,
  options: ApiOptions<T> = {},
): Promise<T> {
  const { token, headers, schema, cacheTtlMs = 0, signal, ...rest } = options;
  const method = (rest.method ?? "GET").toUpperCase();

  if (method === "GET" && cacheTtlMs > 0) {
    const cached = getCache.get(endpoint);
    if (cached && cached.expiresAt > Date.now()) {
      return schema ? schema.parse(cached.value) : (cached.value as T);
    }
  }

  let controller: AbortController | undefined;
  let effectiveSignal = signal;
  if (method === "GET" && !signal) {
    inflightControllers.get(endpoint)?.abort();
    controller = new AbortController();
    inflightControllers.set(endpoint, controller);
    effectiveSignal = controller.signal;
  }

  try {
    const response = await fetch(`${API_URL}${endpoint}`, {
      ...rest,
      method,
      credentials: "include",
      signal: effectiveSignal,
      headers: {
        Accept: "application/json",
        ...(rest.body instanceof FormData ? {} : { "Content-Type": "application/json" }),
        ...headers,
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });

    const rawData: unknown = await response.json().catch(() => null);

    if (response.status === 401 && typeof window !== "undefined") {
      logoutUser();
      if (window.location.pathname !== "/login") {
        window.location.replace("/login");
      }
    }

    if (!response.ok) {
      const parsedError = ApiErrorPayloadSchema.safeParse(rawData);
      const fieldErrors: Record<string, string[]> = {};

      if (parsedError.success && parsedError.data.errors) {
        for (const [field, messages] of Object.entries(parsedError.data.errors)) {
          fieldErrors[field] = Array.isArray(messages) ? messages : [messages];
        }
      }

      const message =
        (parsedError.success && parsedError.data.message?.trim()) ||
        Object.values(fieldErrors)[0]?.[0] ||
        `Request failed with status ${response.status}`;

      throw new ApiHttpError(response.status, message, fieldErrors);
    }

    if (method !== "GET") {
      invalidateApiCache();
    } else if (cacheTtlMs > 0) {
      getCache.set(endpoint, { expiresAt: Date.now() + cacheTtlMs, value: rawData });
    }

    if (schema) {
      return schema.parse(rawData);
    }

    return rawData as T;
  } finally {
    if (controller && inflightControllers.get(endpoint) === controller) {
      inflightControllers.delete(endpoint);
    }
  }
}
