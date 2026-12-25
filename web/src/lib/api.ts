import type { ApiErrorPayload } from "@/types/api";

const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://localhost:8000";

export class ApiError extends Error {
  code: string;
  status: number;
  details: Record<string, string[]>;

  constructor(
    message: string,
    code = "UNKNOWN_ERROR",
    status = 500,
    details: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = "ApiError";
    this.code = code;
    this.status = status;
    this.details = details;
  }
}

function getCookie(name: string): string | null {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(new RegExp(`(^|;\\s*)(${name})=([^;]*)`));
  return match ? decodeURIComponent(match[3]) : null;
}

export async function ensureCsrfCookie(): Promise<void> {
  await fetch(`${API_BASE_URL}/sanctum/csrf-cookie`, {
    method: "GET",
    credentials: "include",
    headers: { Accept: "application/json" },
  });
}

export interface RequestOptions extends Omit<RequestInit, "body"> {
  body?: unknown;
  locale?: string;
}

export async function apiFetch<T>(
  path: string,
  options: RequestOptions = {},
): Promise<T> {
  const { body, locale, headers: customHeaders, ...rest } = options;
  const method = (rest.method || "GET").toUpperCase();

  if (["POST", "PUT", "PATCH", "DELETE"].includes(method)) {
    await ensureCsrfCookie();
  }

  const xsrfToken = getCookie("XSRF-TOKEN");

  const headers: Record<string, string> = {
    Accept: "application/json",
    ...(body instanceof FormData ? {} : { "Content-Type": "application/json" }),
    ...(xsrfToken ? { "X-XSRF-TOKEN": xsrfToken } : {}),
    ...(locale ? { "X-Locale": locale } : {}),
    ...(customHeaders as Record<string, string> | undefined),
  };

  const response = await fetch(`${API_BASE_URL}/api/v1${path}`, {
    ...rest,
    method,
    credentials: "include",
    headers,
    body:
      body === undefined
        ? undefined
        : body instanceof FormData
          ? body
          : JSON.stringify(body),
  });

  if (!response.ok) {
    let payload: ApiErrorPayload | null = null;
    try {
      payload = (await response.json()) as ApiErrorPayload;
    } catch {
      payload = null;
    }

    throw new ApiError(
      payload?.error?.message || `HTTP ${response.status}`,
      payload?.error?.code || "HTTP_ERROR",
      response.status,
      payload?.error?.details || {},
    );
  }

  if (response.status === 204) {
    return undefined as T;
  }

  return (await response.json()) as T;
}
