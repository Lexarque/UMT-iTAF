export interface PaginationMeta {
  currentPage: number;
  lastPage: number;
  perPage: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface RoleItem {
  id: number;
  code: string;
  name: string;
}

export interface PermissionItem {
  id: number;
  code: string;
  moduleGroup: string;
  description: string;
}

export interface RbacMatrixData {
  roles: RoleItem[];
  permissions: PermissionItem[];
  /** roleId -> array of permissionIds */
  matrix: Record<number, number[]>;
}

export interface UserRoleAssignment {
  id: number;
  roleId: number;
  roleCode: string;
  roleName: string;
  unitId: number | null;
  unitCode: string | null;
}

export interface ExtraPermissionGrant {
  id: number;
  permissionId: number;
  permissionCode: string;
  unitId: number | null;
  unitCode: string | null;
  grantedByName: string;
  expiresAt: string | null;
  createdAt: string;
}

export interface AdminUserRow {
  id: number;
  name: string;
  email: string;
  isActive: boolean;
  staffProfileId: number | null;
  staffNum: string | null;
  roles: UserRoleAssignment[];
  extraPermissions: ExtraPermissionGrant[];
  createdAt: string;
}

export interface ReferenceOptionItem {
  id: number;
  categoryCode: string;
  code: string;
  labelBm: string;
  sortOrder: number;
  isActive: boolean;
}

export interface PicContactRow {
  id: number;
  unitId: number;
  unitCode: string;
  unitNameMs: string;
  staffProfileId: number | null;
  staffNum: string | null;
  staffName: string | null;
  userId: number | null;
  letterSignatoryName: string | null;
  letterSignatoryPosition: string | null;
  isActive: boolean;
  updatedAt: string;
}

export interface ApiClientRow {
  id: number;
  name: string;
  ownerName: string;
  ownerEmail: string;
  scopeUnitId: number | null;
  scopeUnitCode: string | null;
  scopes: string[];
  expiresAt: string;
  overlapUntil: string | null;
  isActive: boolean;
  lastUsedAt: string | null;
  updatedAt: string;
}

export interface UnitOption {
  id: number;
  code: string;
  nameMs: string;
  unitType: string;
}

export interface StaffOption {
  id: number;
  staffNum: string;
  fullName: string;
  unitId: number;
}

export interface AdminLookupOptions {
  units: UnitOption[];
  staff: StaffOption[];
}

export interface PaginatedResult<T> {
  data: T[];
  meta: PaginationMeta;
}
