import { siteConfig } from "@/config/site";

export class ApiError extends Error {
  status: number;
  details?: unknown;

  constructor(message: string, status: number, details?: unknown) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.details = details;
  }
}

interface RequestOptions extends Omit<RequestInit, "body"> {
  body?: unknown;
  timeoutMs?: number;
}

/**
 * Typed HTTP client targeting the Laravel 13 REST API (`/api/v1`).
 * Enforces the 10-second fail-fast timeout aligned with NFR-08.
 */
export async function apiRequest<T>(
  endpoint: string,
  options: RequestOptions = {}
): Promise<T> {
  const { body, timeoutMs = 10_000, headers, ...rest } = options;
  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), timeoutMs);

  const url = `${siteConfig.apiUrl.replace(/\/$/, "")}/${endpoint.replace(/^\//, "")}`;

  try {
    const response = await fetch(url, {
      ...rest,
      signal: controller.signal,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        ...headers,
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
      credentials: "include",
    });

    if (!response.ok) {
      const payload = await response.json().catch(() => null);
      throw new ApiError(
        payload?.message ?? `Ralat permintaan (HTTP ${response.status})`,
        response.status,
        payload
      );
    }

    if (response.status === 204) {
      return undefined as T;
    }

    return (await response.json()) as T;
  } catch (error) {
    if (error instanceof DOMException && error.name === "AbortError") {
      throw new ApiError(
        `Permintaan tamat masa selepas ${Math.round(timeoutMs / 1000)} saat. Sila pastikan pelayan API berjalan dan cuba semula.`,
        408
      );
    }
    throw error;
  } finally {
    clearTimeout(timeoutId);
  }
}
