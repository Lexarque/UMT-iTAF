import type { PermissionCode } from "@/types";

export type NavIconKey =
  | "dashboard"
  | "course-offerings"
  | "timetable"
  | "rooms"
  | "forecasting"
  | "lecturer"
  | "master-data"
  | "reports"
  | "admin"
  | "audit-logs"
  | "integrations";

export interface NavSubItem {
  id: string;
  labelMs: string;
  href: string;
}

export interface NavItem {
  id: string;
  labelMs: string;
  href: string;
  icon: NavIconKey;
  requiredPermission: PermissionCode;
  screenRef?: string;
  children?: NavSubItem[];
}

export interface BreadcrumbItem {
  label: string;
  href?: string;
}

/**
 * Unified, role-scoped sidebar navigation (replaces duplicated legacy department menus).
 * Routes are in English; user-facing labels are in Bahasa Melayu (NFR-01).
 */
export const SIDEBAR_NAV_ITEMS: NavItem[] = [
  {
    id: "dashboard",
    labelMs: "Papan Pemuka",
    href: "/dashboard",
    icon: "dashboard",
    requiredPermission: "dashboard.view",
    screenRef: "UI-02",
  },
  {
    id: "course-offerings",
    labelMs: "Penawaran Kursus",
    href: "/course-offerings",
    icon: "course-offerings",
    requiredPermission: "offerings.view",
    screenRef: "UI-03",
  },
  {
    id: "timetable",
    labelMs: "Jadual Waktu",
    href: "/timetable",
    icon: "timetable",
    requiredPermission: "timetable.view",
    screenRef: "UI-04",
  },
  {
    id: "rooms",
    labelMs: "Bilik & Penukaran",
    href: "/rooms",
    icon: "rooms",
    requiredPermission: "rooms.view",
    screenRef: "UI-05",
  },
  {
    id: "forecasting",
    labelMs: "Ramalan Program",
    href: "/forecasting",
    icon: "forecasting",
    requiredPermission: "forecasting.view",
    screenRef: "UI-06",
  },
  {
    id: "lecturer",
    labelMs: "Portal Pensyarah",
    href: "/lecturer",
    icon: "lecturer",
    requiredPermission: "lecturer.portal",
    screenRef: "UI-08",
  },
  {
    id: "master-data",
    labelMs: "Data Induk",
    href: "/master-data",
    icon: "master-data",
    requiredPermission: "master_data.manage",
    children: [
      {
        id: "master-data-staff",
        labelMs: "Staf & Organisasi",
        href: "/master-data/staff",
      },
      {
        id: "master-data-academics",
        labelMs: "Program & Kursus",
        href: "/master-data/academics",
      },
      {
        id: "master-data-facilities",
        labelMs: "Bangunan & Bilik",
        href: "/master-data/facilities",
      },
    ],
  },
  {
    id: "reports",
    labelMs: "Laporan",
    href: "/reports",
    icon: "reports",
    requiredPermission: "reports.view",
  },
  {
    id: "admin",
    labelMs: "Tetapan Admin",
    href: "/admin",
    icon: "admin",
    requiredPermission: "admin.settings",
    screenRef: "UI-07",
  },
  {
    id: "audit-logs",
    labelMs: "Log Audit",
    href: "/audit-logs",
    icon: "audit-logs",
    requiredPermission: "audit_logs.view",
  },
  {
    id: "integrations",
    labelMs: "Integrasi & API",
    href: "/integrations",
    icon: "integrations",
    requiredPermission: "integrations.manage",
  },
];

export const ROUTE_TITLES_MS: Record<string, string> = {
  "/dashboard": "Papan Pemuka Eksekutif",
  "/course-offerings": "Penawaran Kursus & Kelulusan",
  "/timetable": "Jadual Waktu & Penjana Automatik",
  "/rooms": "Tempahan & Penukaran Bilik",
  "/forecasting": "Ramalan Permintaan Program",
  "/lecturer": "Portal Pensyarah & Surat Pelantikan",
  "/master-data": "Pengurusan Data Induk",
  "/master-data/staff": "Staf & Organisasi (PTJ)",
  "/master-data/academics": "Program, Kursus & MQA",
  "/master-data/facilities": "Bangunan & Bilik (PPH/PPPL)",
  "/reports": "Laporan & Eksport",
  "/admin": "Tetapan Admin & RBAC Bersepadu",
  "/audit-logs": "Log Audit (Baca Sahaja)",
  "/integrations": "Integrasi MyNemo & Klien API (PED)",
};

export function getRouteTitle(pathname: string): string {
  if (ROUTE_TITLES_MS[pathname]) {
    return ROUTE_TITLES_MS[pathname];
  }
  const match = Object.keys(ROUTE_TITLES_MS)
    .sort((a, b) => b.length - a.length)
    .find((key) => pathname.startsWith(`${key}/`));
  return match ? ROUTE_TITLES_MS[match] : "UMT-iTAF v2.0";
}

const DETAIL_CRUMB_LABELS: { pattern: RegExp; label: string }[] = [
  { pattern: /^\/master-data\/staff\/units\/[^/]+$/, label: "Detail Unit / PTJ" },
  { pattern: /^\/master-data\/staff\/[^/]+$/, label: "Detail Staf" },
  { pattern: /^\/master-data\/academics\/courses\/[^/]+$/, label: "Detail Kursus" },
  { pattern: /^\/master-data\/academics\/programmes\/[^/]+$/, label: "Detail Program" },
  { pattern: /^\/master-data\/facilities\/buildings\/[^/]+$/, label: "Detail Bangunan" },
  { pattern: /^\/master-data\/facilities\/[^/]+$/, label: "Detail Bilik" },
];

export function getBreadcrumbs(pathname: string): BreadcrumbItem[] {
  if (pathname === "/dashboard") {
    return [{ label: "Papan Pemuka" }];
  }

  const crumbs: BreadcrumbItem[] = [
    { label: "Papan Pemuka", href: "/dashboard" },
  ];

  for (const item of SIDEBAR_NAV_ITEMS) {
    if (item.children) {
      const matchedChild = item.children.find(
        (child) => pathname === child.href || pathname.startsWith(`${child.href}/`)
      );
      if (matchedChild) {
        crumbs.push({ label: item.labelMs, href: item.children[0].href });
        const detailMatch = DETAIL_CRUMB_LABELS.find((entry) =>
          entry.pattern.test(pathname)
        );
        if (detailMatch) {
          crumbs.push({ label: matchedChild.labelMs, href: matchedChild.href });
          crumbs.push({ label: detailMatch.label });
        } else {
          crumbs.push({ label: matchedChild.labelMs });
        }
        return crumbs;
      }
    }
    if (pathname === item.href || pathname.startsWith(`${item.href}/`)) {
      crumbs.push({ label: getRouteTitle(pathname) });
      return crumbs;
    }
  }

  crumbs.push({ label: getRouteTitle(pathname) });
  return crumbs;
}
