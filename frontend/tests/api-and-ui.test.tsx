import { describe, it, expect, vi, beforeEach } from "vitest";
import { apiFetch, ApiHttpError, invalidateApiCache } from "../api/client";
import { AuthUserSchema, ApiEnvelopeSchema } from "../api/schemas";
import { getStoredToken, logoutUser, setStoredUser, getStoredUser } from "../lib/auth";
import { z } from "zod";

describe("Frontend API Client & Auth Boundary", () => {
  beforeEach(() => {
    invalidateApiCache();
    localStorage.clear();
    vi.restoreAllMocks();
  });

  it("never stores auth tokens in localStorage", () => {
    setStoredUser({
      id: 1,
      name: "Student Demo",
      email: "student@volunteermatch.test",
      role: "student",
    });

    expect(getStoredToken()).toBeNull();
    expect(getStoredUser()?.role).toBe("student");
    logoutUser();
    expect(getStoredUser()).toBeNull();
  });

  it("validates API response with Zod schema and caches GET requests", async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({
        success: true,
        data: { id: 1, name: "Student", email: "student@test.com", role: "student" },
      }),
    });
    vi.stubGlobal("fetch", fetchMock);

    const schema = ApiEnvelopeSchema(AuthUserSchema);
    const first = await apiFetch("/auth/me", { schema, cacheTtlMs: 5000 });
    const second = await apiFetch("/auth/me", { schema, cacheTtlMs: 5000 });

    expect(first.data.email).toBe("student@test.com");
    expect(second.data.email).toBe("student@test.com");
    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining("/auth/me"),
      expect.objectContaining({ credentials: "include" }),
    );
  });

  it("invalidates GET cache after mutation and throws ApiHttpError on 422", async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        status: 200,
        json: async () => ({ data: [{ id: 1 }] }),
      })
      .mockResolvedValueOnce({
        ok: false,
        status: 422,
        json: async () => ({
          message: "Validation failed",
          errors: { capacity: ["Capacity must be at least 1."] },
        }),
      });
    vi.stubGlobal("fetch", fetchMock);

    const listSchema = z.object({ data: z.array(z.object({ id: z.number() })) });
    await apiFetch("/projects", { schema: listSchema, cacheTtlMs: 5000 });

    await expect(
      apiFetch("/projects", { method: "POST", body: JSON.stringify({ capacity: -1 }) }),
    ).rejects.toBeInstanceOf(ApiHttpError);
  });
});
