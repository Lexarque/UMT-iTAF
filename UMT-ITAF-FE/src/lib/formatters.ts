/**
 * Formatting helpers for tabular metrics, teaching hours, and Bahasa Melayu dates.
 */

export function formatHours(hours: number): string {
  return `${hours.toFixed(2)} jam`;
}

export function formatPercent(value: number, decimals = 1): string {
  return `${value.toFixed(decimals)}%`;
}

export function formatInitials(fullName: string): string {
  const cleaned = fullName
    .replace(/\b(Prof\.|Dr\.|Ts\.|En\.|Pn\.|Cik|Ir\.)\s*/gi, "")
    .trim();
  const parts = cleaned.split(/\s+/).filter(Boolean);
  if (parts.length === 0) return "U";
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
}

export function formatDateMs(isoDate: string): string {
  const date = new Date(isoDate);
  if (Number.isNaN(date.getTime())) return isoDate;
  return new Intl.DateTimeFormat("ms-MY", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}
