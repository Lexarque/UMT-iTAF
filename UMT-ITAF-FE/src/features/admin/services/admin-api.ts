import { apiRequest } from "@/lib/api-client";
import type {
  AdminLookupOptions,
  AdminUserRow,
  ApiClientRow,
  PaginatedResult,
  PaginationMeta,
  PicContactRow,
  RbacMatrixData,
  ReferenceOptionItem,
} from "../types";

interface RawMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

function mapMeta(raw: RawMeta): PaginationMeta {
  return {
    currentPage: raw.current_page,
    lastPage: raw.last_page,
    perPage: raw.per_page,
    total: raw.total,
    from: raw.from,
    to: raw.to,
  };
}

export async function fetchAdminOptions(): Promise<AdminLookupOptions> {
  const res = await apiRequest<{
    data: {
      units: { id: number; code: string; name_ms: string; unit_type: string }[];
      staff: { id: number; staff_num: string; full_name: string; unit_id: number }[];
    };
  }>("/admin/options");

  return {
    units: res.data.units.map((u) => ({
      id: u.id,
      code: u.code,
      nameMs: u.name_ms,
      unitType: u.unit_type,
    })),
    staff: res.data.staff.map((s) => ({
      id: s.id,
      staffNum: s.staff_num,
      fullName: s.full_name,
      unitId: s.unit_id,
    })),
  };
}

export async function fetchRbacMatrix(): Promise<RbacMatrixData> {
  const res = await apiRequest<{
    data: {
      roles: { id: number; code: string; name: string }[];
      permissions: {
        id: number;
        code: string;
        module_group: string;
        description: string;
      }[];
      matrix: { role_id: number; permission_ids: number[] }[];
    };
  }>("/admin/rbac/matrix");

  const matrixMap: Record<number, number[]> = {};
  for (const row of res.data.matrix) {
    matrixMap[row.role_id] = row.permission_ids;
  }

  return {
    roles: res.data.roles,
    permissions: res.data.permissions.map((p) => ({
      id: p.id,
      code: p.code,
      moduleGroup: p.module_group,
      description: p.description,
    })),
    matrix: matrixMap,
  };
}

export async function updateRolePermissions(
  roleId: number,
  permissionIds: number[]
): Promise<void> {
  await apiRequest(`/admin/rbac/roles/${roleId}/permissions`, {
    method: "PUT",
    body: { permission_ids: permissionIds },
  });
}

export async function fetchAdminUsers(params: {
  page: number;
  perPage: number;
  search?: string;
}): Promise<PaginatedResult<AdminUserRow>> {
  const qs = new URLSearchParams({
    page: String(params.page),
    per_page: String(params.perPage),
  });
  if (params.search?.trim()) {
    qs.set("search", params.search.trim());
  }

  const res = await apiRequest<{
    data: {
      id: number;
      name: string;
      email: string;
      is_active: boolean;
      staff_profile_id: number | null;
      staff_num: string | null;
      created_at: string;
      roles: {
        id: number;
        role_id: number;
        role_code: string;
        role_name: string;
        unit_id: number | null;
        unit_code: string | null;
      }[];
      extra_permissions: {
        id: number;
        permission_id: number;
        permission_code: string;
        unit_id: number | null;
        unit_code: string | null;
        granted_by_name: string;
        expires_at: string | null;
        created_at: string;
      }[];
    }[];
    meta: RawMeta;
  }>(`/admin/users?${qs.toString()}`);

  return {
    data: res.data.map((u) => ({
      id: u.id,
      name: u.name,
      email: u.email,
      isActive: u.is_active,
      staffProfileId: u.staff_profile_id,
      staffNum: u.staff_num,
      createdAt: u.created_at,
      roles: u.roles.map((r) => ({
        id: r.id,
        roleId: r.role_id,
        roleCode: r.role_code,
        roleName: r.role_name,
        unitId: r.unit_id,
        unitCode: r.unit_code,
      })),
      extraPermissions: u.extra_permissions.map((ep) => ({
        id: ep.id,
        permissionId: ep.permission_id,
        permissionCode: ep.permission_code,
        unitId: ep.unit_id,
        unitCode: ep.unit_code,
        grantedByName: ep.granted_by_name,
        expiresAt: ep.expires_at,
        createdAt: ep.created_at,
      })),
    })),
    meta: mapMeta(res.meta),
  };
}

export async function updateUserActiveStatus(
  userId: number,
  isActive: boolean
): Promise<void> {
  await apiRequest(`/admin/users/${userId}/status`, {
    method: "PATCH",
    body: { is_active: isActive },
  });
}

export async function assignUserRole(payload: {
  userId: number;
  roleId: number;
  unitId: number | null;
}): Promise<void> {
  await apiRequest(`/admin/users/${payload.userId}/roles`, {
    method: "POST",
    body: { role_id: payload.roleId, unit_id: payload.unitId },
  });
}

export async function removeUserRoleAssignment(assignmentId: number): Promise<void> {
  await apiRequest(`/admin/role-assignments/${assignmentId}`, {
    method: "DELETE",
  });
}

export async function grantUserExtraPermission(payload: {
  userId: number;
  permissionId: number;
  unitId: number | null;
  expiresAt: string | null;
}): Promise<void> {
  await apiRequest(`/admin/users/${payload.userId}/extra-permissions`, {
    method: "POST",
    body: {
      permission_id: payload.permissionId,
      unit_id: payload.unitId,
      expires_at: payload.expiresAt || null,
    },
  });
}

export async function revokeUserExtraPermission(grantId: number): Promise<void> {
  await apiRequest(`/admin/extra-permissions/${grantId}`, {
    method: "DELETE",
  });
}

export async function fetchReferenceOptions(params: {
  page: number;
  perPage: number;
  categoryCode?: string;
  search?: string;
}): Promise<PaginatedResult<ReferenceOptionItem>> {
  const qs = new URLSearchParams({
    page: String(params.page),
    per_page: String(params.perPage),
  });
  if (params.categoryCode && params.categoryCode !== "ALL") {
    qs.set("category_code", params.categoryCode);
  }
  if (params.search?.trim()) {
    qs.set("search", params.search.trim());
  }

  const res = await apiRequest<{
    data: {
      id: number;
      category_code: string;
      code: string;
      label_bm: string;
      sort_order: number;
      is_active: boolean;
    }[];
    meta: RawMeta;
  }>(`/admin/reference-options?${qs.toString()}`);

  return {
    data: res.data.map((r) => ({
      id: r.id,
      categoryCode: r.category_code,
      code: r.code,
      labelBm: r.label_bm,
      sortOrder: r.sort_order,
      isActive: r.is_active,
    })),
    meta: mapMeta(res.meta),
  };
}

export async function saveReferenceOption(
  payload: Omit<ReferenceOptionItem, "id">,
  id?: number
): Promise<void> {
  const body = {
    category_code: payload.categoryCode,
    code: payload.code,
    label_bm: payload.labelBm,
    sort_order: payload.sortOrder,
    is_active: payload.isActive,
  };
  await apiRequest(
    id !== undefined
      ? `/admin/reference-options/${id}`
      : "/admin/reference-options",
    {
      method: id !== undefined ? "PUT" : "POST",
      body,
    }
  );
}

export async function deleteReferenceOption(id: number): Promise<void> {
  await apiRequest(`/admin/reference-options/${id}`, { method: "DELETE" });
}

export async function fetchPicContacts(params: {
  page: number;
  perPage: number;
  search?: string;
}): Promise<PaginatedResult<PicContactRow>> {
  const qs = new URLSearchParams({
    page: String(params.page),
    per_page: String(params.perPage),
  });
  if (params.search?.trim()) {
    qs.set("search", params.search.trim());
  }

  const res = await apiRequest<{
    data: {
      id: number;
      unit_id: number;
      unit_code: string;
      unit_name_ms: string;
      staff_profile_id: number | null;
      staff_num: string | null;
      staff_name: string | null;
      user_id: number | null;
      letter_signatory_name: string | null;
      letter_signatory_position: string | null;
      is_active: boolean;
      updated_at: string;
    }[];
    meta: RawMeta;
  }>(`/admin/pic-contacts?${qs.toString()}`);

  return {
    data: res.data.map((r) => ({
      id: r.id,
      unitId: r.unit_id,
      unitCode: r.unit_code,
      unitNameMs: r.unit_name_ms,
      staffProfileId: r.staff_profile_id,
      staffNum: r.staff_num,
      staffName: r.staff_name,
      userId: r.user_id,
      letterSignatoryName: r.letter_signatory_name,
      letterSignatoryPosition: r.letter_signatory_position,
      isActive: r.is_active,
      updatedAt: r.updated_at,
    })),
    meta: mapMeta(res.meta),
  };
}

export async function savePicContact(payload: {
  unitId: number;
  staffProfileId: number | null;
  letterSignatoryName: string;
  letterSignatoryPosition: string;
  isActive: boolean;
}): Promise<void> {
  await apiRequest("/admin/pic-contacts", {
    method: "POST",
    body: {
      unit_id: payload.unitId,
      staff_profile_id: payload.staffProfileId,
      letter_signatory_name: payload.letterSignatoryName || null,
      letter_signatory_position: payload.letterSignatoryPosition || null,
      is_active: payload.isActive,
    },
  });
}

export async function fetchApiClients(params: {
  page: number;
  perPage: number;
}): Promise<PaginatedResult<ApiClientRow>> {
  const qs = new URLSearchParams({
    page: String(params.page),
    per_page: String(params.perPage),
  });

  const res = await apiRequest<{
    data: {
      id: number;
      name: string;
      owner_name: string;
      owner_email: string;
      scope_unit_id: number | null;
      scope_unit_code: string | null;
      scopes: string[];
      expires_at: string;
      overlap_until: string | null;
      is_active: boolean;
      last_used_at: string | null;
      updated_at: string;
    }[];
    meta: RawMeta;
  }>(`/admin/api-clients?${qs.toString()}`);

  return {
    data: res.data.map((r) => ({
      id: r.id,
      name: r.name,
      ownerName: r.owner_name,
      ownerEmail: r.owner_email,
      scopeUnitId: r.scope_unit_id,
      scopeUnitCode: r.scope_unit_code,
      scopes: r.scopes,
      expiresAt: r.expires_at,
      overlapUntil: r.overlap_until,
      isActive: r.is_active,
      lastUsedAt: r.last_used_at,
      updatedAt: r.updated_at,
    })),
    meta: mapMeta(res.meta),
  };
}

export async function createApiClient(payload: {
  name: string;
  ownerName: string;
  ownerEmail: string;
  scopeUnitId: number | null;
  scopes: string[];
  expiresDays: number;
}): Promise<{ id: number; plainToken: string; expiresAt: string }> {
  const res = await apiRequest<{
    data: { id: number; plain_token: string; expires_at: string };
  }>("/admin/api-clients", {
    method: "POST",
    body: {
      name: payload.name,
      owner_name: payload.ownerName,
      owner_email: payload.ownerEmail,
      scope_unit_id: payload.scopeUnitId,
      scopes: payload.scopes,
      expires_days: payload.expiresDays,
    },
  });

  return {
    id: res.data.id,
    plainToken: res.data.plain_token,
    expiresAt: res.data.expires_at,
  };
}

export async function rotateApiClient(
  id: number
): Promise<{ plainToken: string; expiresAt: string; overlapUntil: string }> {
  const res = await apiRequest<{
    data: {
      id: number;
      plain_token: string;
      expires_at: string;
      overlap_until: string;
    };
  }>(`/admin/api-clients/${id}/rotate`, {
    method: "POST",
    body: { overlap_days: 7 },
  });

  return {
    plainToken: res.data.plain_token,
    expiresAt: res.data.expires_at,
    overlapUntil: res.data.overlap_until,
  };
}

export async function updateApiClientStatus(
  id: number,
  isActive: boolean
): Promise<void> {
  await apiRequest(`/admin/api-clients/${id}/status`, {
    method: "PATCH",
    body: { is_active: isActive },
  });
}
