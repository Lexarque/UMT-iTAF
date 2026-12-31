export interface DashboardSessionOption {
  id: number;
  sessionCode: string;
  name: string;
  sessionYear: string;
  semester: number;
  isCurrent: boolean;
  isActive: boolean;
}

export interface DashboardUnitOption {
  id: number;
  code: string;
  nameMs: string;
  nameEn: string | null;
  unitType: string;
}

export interface DashboardKpis {
  approvedOfferings: number;
  totalOfferings: number;
  pendingOfferings: number;
  rejectedOfferings: number;
  approvalPct: number;
  clashCount: number;
  clashFreePct: number;
  overloadedStaffCount: number;
  pendingRoomRequests: number;
  avgRoomUtilizationPct: number;
}

export interface FacultyMetricRow {
  unitId: number;
  unitCode: string;
  unitNameMs: string;
  approvedOfferings: number;
  totalOfferings: number;
  pendingOfferings: number;
  rejectedOfferings: number;
  avgLoadHours: number;
  overloadedCount: number;
  clashCount: number;
  pendingSwaps: number;
  roomUtilizationPct: number;
  status: "HEALTHY" | "PENDING" | "OVERLOAD";
}

export interface DailyRoomUtilizationPoint {
  dayCode: string;
  day: string;
  lectureHall: number;
  lab: number;
  seminar: number;
  isWeekend: boolean;
}

export interface RiskAlertItem {
  id: string;
  category: "WORKLOAD" | "CLASH" | "APPROVAL" | "SWAP";
  unitCode: string;
  title: string;
  description: string;
  timeLabel: string;
  href: string;
}

export interface ExecutiveInsightItem {
  id: number;
  academicSessionId: number;
  unitId: number | null;
  roleScope: string;
  riskLevel: "LOW" | "MEDIUM" | "HIGH";
  aiSummary: string;
  recommendations: string[];
  isFallback: boolean;
  generatedAt: string | null;
}

export interface AiQuotaStatus {
  enabled: boolean;
  driver: string;
  model: string;
  dailyUsed: number;
  dailyLimit: number;
  dailyRemaining: number;
  maxOutputTokens: number;
  cacheTtlMinutes: number;
}

export interface AiGenerationMeta {
  driver: string;
  model: string;
  latencyMs: number;
  promptTokens: number;
  completionTokens: number;
  totalTokens: number;
  fallbackReason: string | null;
}

export interface DashboardSnapshot {
  session: DashboardSessionOption;
  sessions: DashboardSessionOption[];
  units: DashboardUnitOption[];
  unitId: number | null;
  unitScope: string;
  kpis: DashboardKpis;
  faculties: FacultyMetricRow[];
  dailyUtilization: DailyRoomUtilizationPoint[];
  alerts: RiskAlertItem[];
  insight: ExecutiveInsightItem | null;
  aiQuota: AiQuotaStatus;
}

export interface GenerateInsightResponse {
  insight: ExecutiveInsightItem;
  wasCached: boolean;
  meta: AiGenerationMeta;
  aiQuota: AiQuotaStatus;
}
