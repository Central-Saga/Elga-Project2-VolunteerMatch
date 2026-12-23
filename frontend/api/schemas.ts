import { z } from "zod";

export const UserRoleSchema = z.enum(["student", "ngo", "campus", "admin"]);

export const AuthUserSchema = z.object({
  id: z.number(),
  name: z.string(),
  email: z.string().email(),
  role: UserRoleSchema,
  status: z.string().optional(),
});

export type AuthUser = z.infer<typeof AuthUserSchema>;

export const ApiErrorPayloadSchema = z.object({
  success: z.boolean().optional(),
  message: z.string().optional(),
  errors: z.record(z.string(), z.union([z.array(z.string()), z.string()])).optional(),
});

export const AuthResponseSchema = z.object({
  message: z.string().optional(),
  user: AuthUserSchema,
  token: z.string().optional(),
});

export const NotificationItemSchema = z.object({
  id: z.number(),
  title: z.string().optional(),
  message: z.string(),
  read_at: z.string().nullable().optional(),
  created_at: z.string().optional(),
});

export const ApiEnvelopeSchema = <T extends z.ZodTypeAny>(dataSchema: T) =>
  z.object({
    success: z.boolean().optional(),
    message: z.string().optional(),
    data: dataSchema,
  });
