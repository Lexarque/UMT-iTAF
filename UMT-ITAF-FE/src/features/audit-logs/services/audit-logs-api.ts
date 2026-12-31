import { apiRequest } from "@/lib/api-client";
import type { AuditLogMeta, AuditLogRow } from "../types";

export async function fetchAuditLogs(params: {
  page: number;
  perPage: number;
  action?: string;
  entityType?: string;
  search?: string;
}): Promise<{ data: AuditLogRow[]; entityTypes: string[]; meta: AuditLogMeta }> {
  const qs = new URLSearchParams({
    page: String(params.page),
    per_page: String(params.perPage),
  });
  if (params.action && params.action !== "ALL") {
    qs.set("action", params.action);
  }
  if (params.entityType && params.entityType !== "ALL") {
    qs.set("entity_type", params.entityType);
  }
  if (params.search?.trim()) {
    qs.set("search", params.search.trim());
  }

  const res = await apiRequest<{
    data: {
      id: number;
      user_id: number | null;
      actor_name: string;
      actor_email: string | null;
      action: string;
      entity_type: string;
      entity_id: number;
      old_values: Record<string, unknown> | null;
      new_values: Record<string, unknown> | null;
      ip_address: string | null;
      created_at: string;
    }[];
    entity_types: string[];
    meta: {
      current_page: number;
      last_page: number;
      per_page: number;
      total: number;
      from: number | null;
      to: number | null;
    };
  }>(`/admin/audit-logs?${qs.toString()}`);

  return {
    data: res.data.map((row) => ({
      id: row.id,
      userId: row.user_id,
      actorName: row.actor_name,
      actorEmail: row.actor_email,
      action: row.action,
      entityType: row.entity_type,
      entityId: row.entity_id,
      oldValues: row.old_values,
      newValues: row.new_values,
      ipAddress: row.ip_address,
      createdAt: row.created_at,
    })),
    entityTypes: res.entity_types,
    meta: {
      currentPage: res.meta.current_page,
      lastPage: res.meta.last_page,
      perPage: res.meta.per_page,
      total: res.meta.total,
      from: res.meta.from,
      to: res.meta.to,
    },
  };
}
