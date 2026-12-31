import type { AuthUser, PermissionCode, RoleCode } from "@/types";

export interface RoleMeta {
  code: RoleCode;
  labelMs: string;
  shortLabelMs: string;
  defaultRoute: string;
  permissions: PermissionCode[];
}

export const ROLE_DEFINITIONS: Record<RoleCode, RoleMeta> = {
  ADMIN: {
    code: "ADMIN",
    labelMs: "Pentadbir Sistem",
    shortLabelMs: "Admin",
    defaultRoute: "/dashboard",
    permissions: [
      "dashboard.view",
      "offerings.view",
      "offerings.create",
      "offerings.approve",
      "timetable.view",
      "timetable.generate",
      "rooms.view",
      "rooms.request",
      "rooms.approve",
      "forecasting.view",
      "forecasting.manage",
      "kpi.view",
      "master_data.manage",
      "reports.view",
      "admin.settings",
      "audit_logs.view",
      "integrations.manage",
      "ai_insights.view",
    ],
  },
  DEAN: {
    code: "DEAN",
    labelMs: "Dekan Fakulti / Pengurusan Tertinggi",
    shortLabelMs: "Dekan / PT",
    defaultRoute: "/dashboard",
    permissions: [
      "dashboard.view",
      "offerings.view",
      "timetable.view",
      "rooms.view",
      "forecasting.view",
      "kpi.view",
      "reports.view",
      "ai_insights.view",
    ],
  },
  PROGRAMME_HEAD: {
    code: "PROGRAMME_HEAD",
    labelMs: "Ketua Program / Pusat Akademik",
    shortLabelMs: "Ketua Program",
    defaultRoute: "/course-offerings",
    permissions: [
      "dashboard.view",
      "offerings.view",
      "offerings.create",
      "timetable.view",
      "rooms.view",
      "rooms.request",
      "forecasting.view",
      "forecasting.manage",
      "kpi.view",
      "master_data.manage",
      "reports.view",
      "ai_insights.view",
    ],
  },
  DEPARTMENT_HEAD: {
    code: "DEPARTMENT_HEAD",
    labelMs: "Ketua Jabatan / Bidang",
    shortLabelMs: "Ketua Jabatan",
    defaultRoute: "/dashboard",
    permissions: [
      "dashboard.view",
      "offerings.view",
      "timetable.view",
      "rooms.view",
      "kpi.view",
      "reports.view",
      "admin.settings",
      "ai_insights.view",
    ],
  },
  PPPA: {
    code: "PPPA",
    labelMs: "Pusat Pengurusan Pengajaran dan Akademik (PPPA)",
    shortLabelMs: "PPPA",
    defaultRoute: "/timetable",
    permissions: [
      "dashboard.view",
      "offerings.view",
      "offerings.approve",
      "timetable.view",
      "timetable.generate",
      "master_data.manage",
      "kpi.view",
      "reports.view",
      "ai_insights.view",
    ],
  },
  FACILITY_CUSTODIAN: {
    code: "FACILITY_CUSTODIAN",
    labelMs: "Pejabat Harta & Kemudahan (PPH / PPPL)",
    shortLabelMs: "PPH / PPPL",
    defaultRoute: "/rooms",
    permissions: [
      "dashboard.view",
      "rooms.view",
      "rooms.request",
      "rooms.approve",
      "master_data.manage",
      "reports.view",
    ],
  },
  REGISTRAR: {
    code: "REGISTRAR",
    labelMs: "Pejabat Pendaftar",
    shortLabelMs: "Pendaftar",
    defaultRoute: "/dashboard",
    permissions: [
      "dashboard.view",
      "kpi.view",
      "master_data.manage",
      "reports.view",
      "ai_insights.view",
    ],
  },
  LECTURER: {
    code: "LECTURER",
    labelMs: "Pensyarah Akademik",
    shortLabelMs: "Pensyarah",
    defaultRoute: "/lecturer",
    permissions: [
      "dashboard.view",
      "lecturer.portal",
      "timetable.view",
      "rooms.view",
      "rooms.request",
    ],
  },
};

export const ROLE_LIST = Object.values(ROLE_DEFINITIONS);

/**
 * Synthetic (anonymized) demo profiles for the 30% prototype role switcher (NFR-10 / PDPA).
 */
export const MOCK_USERS_BY_ROLE: Record<RoleCode, AuthUser> = {
  ADMIN: {
    id: 1,
    name: "En. Kamal Arif",
    email: "kamal.arif@umt.edu.my",
    staffNum: "ADM-0001",
    role: "ADMIN",
    roleLabelMs: "Pentadbir Sistem",
    unit: null,
    extraPermissions: [],
  },
  DEAN: {
    id: 2,
    name: "Prof. Dr. Norazila",
    email: "norazila@umt.edu.my",
    staffNum: "STF-0102",
    role: "DEAN",
    roleLabelMs: "Dekan Fakulti · FSKM",
    unit: {
      id: 4,
      code: "FSKM",
      nameMs: "Fakulti Sains Komputer dan Matematik",
      unitType: "FACULTY",
    },
    extraPermissions: [],
  },
  PROGRAMME_HEAD: {
    id: 3,
    name: "Dr. Ahmad Razak",
    email: "ahmad.razak@umt.edu.my",
    staffNum: "STF-1042",
    role: "PROGRAMME_HEAD",
    roleLabelMs: "Ketua Program · FSKM",
    unit: {
      id: 4,
      code: "FSKM",
      nameMs: "Fakulti Sains Komputer dan Matematik",
      unitType: "FACULTY",
    },
    extraPermissions: [],
  },
  DEPARTMENT_HEAD: {
    id: 4,
    name: "Dr. Salma Ibrahim",
    email: "salma.ibrahim@umt.edu.my",
    staffNum: "STF-1088",
    role: "DEPARTMENT_HEAD",
    roleLabelMs: "Ketua Jabatan · FSKM",
    unit: {
      id: 4,
      code: "FSKM",
      nameMs: "Fakulti Sains Komputer dan Matematik",
      unitType: "FACULTY",
    },
    extraPermissions: [],
  },
  PPPA: {
    id: 5,
    name: "Pn. Siti Hajar",
    email: "siti.hajar@umt.edu.my",
    staffNum: "STF-2011",
    role: "PPPA",
    roleLabelMs: "Pegawai Akademik · PPPA",
    unit: {
      id: 7,
      code: "PPPA",
      nameMs: "Pusat Pengurusan Pengajaran dan Akademik",
      unitType: "ADMIN",
    },
    extraPermissions: [],
  },
  FACILITY_CUSTODIAN: {
    id: 6,
    name: "En. Faizal Ismail",
    email: "faizal.ismail@umt.edu.my",
    staffNum: "STF-3015",
    role: "FACILITY_CUSTODIAN",
    roleLabelMs: "Penjaga Kemudahan · PPH",
    unit: {
      id: 8,
      code: "PPH",
      nameMs: "Pejabat Pembangunan dan Harta",
      unitType: "ADMIN",
    },
    extraPermissions: [],
  },
  REGISTRAR: {
    id: 7,
    name: "Pn. Faridah Yusof",
    email: "faridah.yusof@umt.edu.my",
    staffNum: "STF-4002",
    role: "REGISTRAR",
    roleLabelMs: "Pegawai Pendaftar · HR",
    unit: {
      id: 9,
      code: "PENDAFTAR",
      nameMs: "Pejabat Pendaftar",
      unitType: "ADMIN",
    },
    extraPermissions: [],
  },
  LECTURER: {
    id: 8,
    name: "Dr. Aina Yusof",
    email: "aina.yusof@umt.edu.my",
    staffNum: "STF-1108",
    role: "LECTURER",
    roleLabelMs: "Pensyarah · FSKM",
    unit: {
      id: 4,
      code: "FSKM",
      nameMs: "Fakulti Sains Komputer dan Matematik",
      unitType: "FACULTY",
    },
    extraPermissions: [],
  },
};

export function hasPermission(
  role: RoleCode,
  permission: PermissionCode,
  extraPermissions: PermissionCode[] = []
): boolean {
  if (role === "ADMIN") return true;
  if (extraPermissions.includes(permission)) return true;
  return ROLE_DEFINITIONS[role].permissions.includes(permission);
}
