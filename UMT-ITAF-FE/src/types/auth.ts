export type RoleCode =
  | "ADMIN"
  | "DEAN"
  | "PROGRAMME_HEAD"
  | "DEPARTMENT_HEAD"
  | "PPPA"
  | "FACILITY_CUSTODIAN"
  | "REGISTRAR"
  | "LECTURER";

export type UnitType = "FACULTY" | "CENTRE" | "ADMIN" | "DEPT";

export type PermissionCode =
  | "dashboard.view"
  | "offerings.view"
  | "offerings.create"
  | "offerings.approve"
  | "timetable.view"
  | "timetable.generate"
  | "rooms.view"
  | "rooms.request"
  | "rooms.approve"
  | "forecasting.view"
  | "forecasting.manage"
  | "lecturer.portal"
  | "kpi.view"
  | "master_data.manage"
  | "reports.view"
  | "admin.settings"
  | "audit_logs.view"
  | "integrations.manage"
  | "ai_insights.view";

export interface AcademicUnit {
  id: number;
  code: string;
  nameMs: string;
  nameEn?: string;
  unitType: UnitType;
  parentUnitId?: number | null;
}

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  staffNum?: string;
  role: RoleCode;
  roleLabelMs: string;
  unit?: AcademicUnit | null;
  extraPermissions: PermissionCode[];
  sessionExpiresAt?: string;
}
