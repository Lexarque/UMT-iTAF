export interface AuditLogRow {
  id: number;
  userId: number | null;
  actorName: string;
  actorEmail: string | null;
  action: string;
  entityType: string;
  entityId: number;
  oldValues: Record<string, unknown> | null;
  newValues: Record<string, unknown> | null;
  ipAddress: string | null;
  createdAt: string;
}

export interface AuditLogMeta {
  currentPage: number;
  lastPage: number;
  perPage: number;
  total: number;
  from: number | null;
  to: number | null;
}
