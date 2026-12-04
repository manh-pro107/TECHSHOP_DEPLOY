// ========================================
// TECHSHOP - API CONFIGURATION
// ========================================
// Development: http://127.0.0.1:8000/api
// Production:  /api (same-domain reverse proxy to Laravel)

const fallbackApi = import.meta.env.DEV
  ? "http://127.0.0.1:8000/api"
  : "/api";

export const API = String(
  import.meta.env.VITE_API_BASE_URL || fallbackApi
).trim().replace(/\/+$/, "");

// API origin used for Laravel public/storage files.
// For same-domain production where API is /api, this becomes an empty string.
export const API_ROOT = API.replace(/\/api$/i, "");

/**
 * Normalize image paths returned by Laravel.
 * Repairs old localhost URLs that may have been stored during development.
 */
export function storageUrl(source) {
  if (source === null || source === undefined) return "";

  const value = String(source).trim().replace(/\\/g, "/");
  if (!value) return "";

  if (/^(data:|blob:)/i.test(value)) return value;

  // Repair old absolute localhost URLs saved while developing locally.
  try {
    const parsed = new URL(value);
    const isLocalBackend =
      ["127.0.0.1", "localhost"].includes(parsed.hostname) &&
      (!parsed.port || parsed.port === "8000");

    if (isLocalBackend && parsed.pathname.startsWith("/storage/")) {
      return `${API_ROOT}${parsed.pathname}${parsed.search}${parsed.hash}`;
    }

    // Keep legitimate external image URLs unchanged.
    return value;
  } catch (_) {
    // Relative storage paths are handled below.
  }

  if (
    value.startsWith("/images/") ||
    value.startsWith("/assets/") ||
    value.startsWith("/img_")
  ) {
    return value;
  }

  if (value.startsWith("/storage/")) {
    return `${API_ROOT}${value}`;
  }

  const path = value
    .replace(/^\/?storage\//i, "")
    .replace(/^\/+/, "");

  return `${API_ROOT}/storage/${path}`;
}
