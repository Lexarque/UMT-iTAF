import type { DayOfWeek, SchemeStatus, WorkflowStatus } from "@/types";

/**
 * Shared workflow status display config (Bahasa Melayu labels + soft semantic colors).
 */
export const WORKFLOW_STATUS_META: Record<
  WorkflowStatus,
  { labelMs: string; className: string }
> = {
  DRAFT: {
    labelMs: "Draf",
    className: "bg-secondary text-muted-foreground border-border",
  },
  SUBMITTED: {
    labelMs: "Dihantar",
    className: "bg-status-info-bg text-status-info-fg border-transparent",
  },
  APPROVED: {
    labelMs: "Diluluskan",
    className: "bg-status-ok-bg text-status-ok-fg border-transparent",
  },
  REJECTED: {
    labelMs: "Ditolak",
    className: "bg-status-err-bg text-status-err-fg border-transparent",
  },
};

export const SCHEME_STATUS_META: Record<
  SchemeStatus,
  { labelMs: string; className: string }
> = {
  ACTIVE: {
    labelMs: "Aktif",
    className: "bg-status-ok-bg text-status-ok-fg border-transparent",
  },
  PENDING_APPROVAL: {
    labelMs: "Menunggu Kelulusan",
    className: "bg-status-warn-bg text-status-warn-fg border-transparent",
  },
  FOR_FORECAST: {
    labelMs: "Untuk Ramalan",
    className: "bg-teal-tint text-teal border-transparent",
  },
  ARCHIVED: {
    labelMs: "Diarkibkan",
    className: "bg-secondary text-muted-foreground border-border",
  },
};

/**
 * UMT academic working week: primarily Sunday–Thursday.
 * Friday and Saturday are supported mainly for online classes (SRS Section 1.5).
 */
export const UMT_DAYS: { code: DayOfWeek; labelMs: string; isWeekend: boolean }[] = [
  { code: "SUN", labelMs: "Ahad", isWeekend: false },
  { code: "MON", labelMs: "Isnin", isWeekend: false },
  { code: "TUE", labelMs: "Selasa", isWeekend: false },
  { code: "WED", labelMs: "Rabu", isWeekend: false },
  { code: "THU", labelMs: "Khamis", isWeekend: false },
  { code: "FRI", labelMs: "Jumaat", isWeekend: true },
  { code: "SAT", labelMs: "Sabtu", isWeekend: true },
];

export const UMT_FACULTY_CODES = [
  "FTKK",
  "FPM",
  "FSPA",
  "FSKM",
  "FSSM",
  "FPEPS",
  "FSMA",
] as const;

export const UMT_CENTRE_CODES = ["PPS", "PPAL", "PKCP", "PASTEM"] as const;
export const UMT_ADMIN_UNIT_CODES = ["PPPA", "PPH", "PPPL", "PENDAFTAR"] as const;
