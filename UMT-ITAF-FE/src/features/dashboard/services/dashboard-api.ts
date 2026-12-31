import { apiRequest } from "@/lib/api-client";
import type {
  AiGenerationMeta,
  AiQuotaStatus,
  DailyRoomUtilizationPoint,
  DashboardKpis,
  DashboardSessionOption,
  DashboardSnapshot,
  DashboardUnitOption,
  ExecutiveInsightItem,
  FacultyMetricRow,
  GenerateInsightResponse,
  RiskAlertItem,
} from "../types";

interface RawSession {
  id: number;
  session_code: string;
  name: string;
  session_year: string;
  semester: number;
  is_current: boolean;
  is_active: boolean;
}

interface RawUnit {
  id: number;
  code: string;
  name_ms: string;
  name_en: string | null;
  unit_type: string;
}

interface RawFacultyMetric {
  unit_id: number;
  unit_code: string;
  unit_name_ms: string;
  approved_offerings: number;
  total_offerings: number;
  pending_offerings: number;
  rejected_offerings: number;
  avg_load_hours: number;
  overloaded_count: number;
  clash_count: number;
  pending_swaps: number;
  room_utilization_pct: number;
  status: "HEALTHY" | "PENDING" | "OVERLOAD";
}

interface RawDailyUtilization {
  day_code: string;
  day: string;
  lecture_hall: number;
  lab: number;
  seminar: number;
  is_weekend: boolean;
}

interface RawRiskAlert {
  id: string;
  category: "WORKLOAD" | "CLASH" | "APPROVAL" | "SWAP";
  unit_code: string;
  title: string;
  description: string;
  time_label: string;
  href: string;
}

interface RawInsight {
  id: number;
  academic_session_id: number;
  unit_id: number | null;
  role_scope: string;
  risk_level: "LOW" | "MEDIUM" | "HIGH";
  ai_summary: string;
  recommendations: string[];
  is_fallback: boolean;
  generated_at: string | null;
}

interface RawAiQuota {
  enabled: boolean;
  driver: string;
  model: string;
  daily_used: number;
  daily_limit: number;
  daily_remaining: number;
  max_output_tokens: number;
  cache_ttl_minutes: number;
}

interface RawMeta {
  driver: string;
  model: string;
  latency_ms: number;
  prompt_tokens: number;
  completion_tokens: number;
  total_tokens: number;
  fallback_reason: string | null;
}

interface RawDashboardEnvelope {
  data: {
    session: RawSession;
    sessions: RawSession[];
    units: RawUnit[];
    unit_id: number | null;
    unit_scope: string;
    kpis: {
      approved_offerings: number;
      total_offerings: number;
      pending_offerings: number;
      rejected_offerings: number;
      approval_pct: number;
      clash_count: number;
      clash_free_pct: number;
      overloaded_staff_count: number;
      pending_room_requests: number;
      avg_room_utilization_pct: number;
    };
    faculties: RawFacultyMetric[];
    daily_utilization: RawDailyUtilization[];
    alerts: RawRiskAlert[];
    insight: RawInsight | null;
    ai_quota: RawAiQuota;
  };
}

interface RawGenerateEnvelope {
  data: {
    insight: RawInsight;
    was_cached: boolean;
    meta: RawMeta;
    ai_quota: RawAiQuota;
  };
}

function mapSession(raw: RawSession): DashboardSessionOption {
  return {
    id: raw.id,
    sessionCode: raw.session_code,
    name: raw.name,
    sessionYear: raw.session_year,
    semester: raw.semester,
    isCurrent: raw.is_current,
    isActive: raw.is_active,
  };
}

function mapUnit(raw: RawUnit): DashboardUnitOption {
  return {
    id: raw.id,
    code: raw.code,
    nameMs: raw.name_ms,
    nameEn: raw.name_en,
    unitType: raw.unit_type,
  };
}

function mapInsight(raw: RawInsight): ExecutiveInsightItem {
  return {
    id: raw.id,
    academicSessionId: raw.academic_session_id,
    unitId: raw.unit_id,
    roleScope: raw.role_scope,
    riskLevel: raw.risk_level,
    aiSummary: raw.ai_summary,
    recommendations: raw.recommendations,
    isFallback: raw.is_fallback,
    generatedAt: raw.generated_at,
  };
}

function mapQuota(raw: RawAiQuota): AiQuotaStatus {
  return {
    enabled: raw.enabled,
    driver: raw.driver,
    model: raw.model,
    dailyUsed: raw.daily_used,
    dailyLimit: raw.daily_limit,
    dailyRemaining: raw.daily_remaining,
    maxOutputTokens: raw.max_output_tokens,
    cacheTtlMinutes: raw.cache_ttl_minutes,
  };
}

function mapMeta(raw: RawMeta): AiGenerationMeta {
  return {
    driver: raw.driver,
    model: raw.model,
    latencyMs: raw.latency_ms,
    promptTokens: raw.prompt_tokens,
    completionTokens: raw.completion_tokens,
    totalTokens: raw.total_tokens,
    fallbackReason: raw.fallback_reason,
  };
}

/**
 * Loads aggregated KPIs, charts, risk alerts, and latest saved executive insight.
 * Costs 0 AI tokens on every call.
 */
export async function fetchDashboardSnapshot(params: {
  sessionId?: number | null;
  unitId?: number | null;
  roleScope?: string;
}): Promise<DashboardSnapshot> {
  const query = new URLSearchParams();
  if (params.sessionId) {
    query.set("session_id", String(params.sessionId));
  }
  if (params.unitId) {
    query.set("unit_id", String(params.unitId));
  }
  if (params.roleScope) {
    query.set("role_scope", params.roleScope);
  }

  const suffix = query.toString() ? `?${query.toString()}` : "";
  const envelope = await apiRequest<RawDashboardEnvelope>(`/dashboard${suffix}`);
  const d = envelope.data;

  const kpis: DashboardKpis = {
    approvedOfferings: d.kpis.approved_offerings,
    totalOfferings: d.kpis.total_offerings,
    pendingOfferings: d.kpis.pending_offerings,
    rejectedOfferings: d.kpis.rejected_offerings,
    approvalPct: d.kpis.approval_pct,
    clashCount: d.kpis.clash_count,
    clashFreePct: d.kpis.clash_free_pct,
    overloadedStaffCount: d.kpis.overloaded_staff_count,
    pendingRoomRequests: d.kpis.pending_room_requests,
    avgRoomUtilizationPct: d.kpis.avg_room_utilization_pct,
  };

  const faculties: FacultyMetricRow[] = d.faculties.map((row) => ({
    unitId: row.unit_id,
    unitCode: row.unit_code,
    unitNameMs: row.unit_name_ms,
    approvedOfferings: row.approved_offerings,
    totalOfferings: row.total_offerings,
    pendingOfferings: row.pending_offerings,
    rejectedOfferings: row.rejected_offerings,
    avgLoadHours: row.avg_load_hours,
    overloadedCount: row.overloaded_count,
    clashCount: row.clash_count,
    pendingSwaps: row.pending_swaps,
    roomUtilizationPct: row.room_utilization_pct,
    status: row.status,
  }));

  const dailyUtilization: DailyRoomUtilizationPoint[] = d.daily_utilization.map(
    (point) => ({
      dayCode: point.day_code,
      day: point.day,
      lectureHall: point.lecture_hall,
      lab: point.lab,
      seminar: point.seminar,
      isWeekend: point.is_weekend,
    })
  );

  const alerts: RiskAlertItem[] = d.alerts.map((alert) => ({
    id: alert.id,
    category: alert.category,
    unitCode: alert.unit_code,
    title: alert.title,
    description: alert.description,
    timeLabel: alert.time_label,
    href: alert.href,
  }));

  return {
    session: mapSession(d.session),
    sessions: d.sessions.map(mapSession),
    units: d.units.map(mapUnit),
    unitId: d.unit_id,
    unitScope: d.unit_scope,
    kpis,
    faculties,
    dailyUtilization,
    alerts,
    insight: d.insight ? mapInsight(d.insight) : null,
    aiQuota: mapQuota(d.ai_quota),
  };
}

/**
 * Triggers token-guarded AI insight generation (server enforces cache, daily cap,
 * rate limit, 300-token output cap, and 10s fail-fast fallback).
 */
export async function generateExecutiveInsight(payload: {
  sessionId?: number | null;
  unitId?: number | null;
  roleScope?: string;
}): Promise<GenerateInsightResponse> {
  const envelope = await apiRequest<RawGenerateEnvelope>(
    "/dashboard/insights/generate",
    {
      method: "POST",
      timeoutMs: 12_000,
      body: {
        session_id: payload.sessionId ?? null,
        unit_id: payload.unitId ?? null,
        role_scope: payload.roleScope ?? "DEAN",
      },
    }
  );

  return {
    insight: mapInsight(envelope.data.insight),
    wasCached: envelope.data.was_cached,
    meta: mapMeta(envelope.data.meta),
    aiQuota: mapQuota(envelope.data.ai_quota),
  };
}
