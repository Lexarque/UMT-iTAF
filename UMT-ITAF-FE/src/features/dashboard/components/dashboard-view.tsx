"use client";

import { RefreshCw } from "lucide-react";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { useDashboardData } from "../hooks/use-dashboard-data";
import { AiSummaryPanel } from "./ai-summary-panel";
import { OfferingStatusChart, RoomUtilizationChart } from "./charts";
import { FacultyWorkloadTable } from "./faculty-workload-table";
import { KpiStrip } from "./kpi-strip";
import { RiskAlertsRail } from "./risk-alerts-rail";

export function DashboardView() {
  const {
    snapshot,
    selectedSessionId,
    selectedUnitId,
    setSelectedSessionId,
    setSelectedUnitId,
    isLoading,
    error,
    reload,
    isGenerating,
    aiError,
    lastMeta,
    lastWasCached,
    cooldownSec,
    simulateFallback,
    toggleSimulateFallback,
    handleGenerateInsight,
  } = useDashboardData();

  if (isLoading && !snapshot) {
    return (
      <div className="space-y-5">
        <div className="h-9 w-80 animate-pulse rounded-md bg-secondary" />
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          {[1, 2, 3, 4].map((item) => (
            <div
              key={item}
              className="h-24 animate-pulse rounded-lg border border-border bg-secondary/60"
            />
          ))}
        </div>
        <div className="grid gap-5 xl:grid-cols-2">
          <div className="h-72 animate-pulse rounded-lg border border-border bg-secondary/60" />
          <div className="h-72 animate-pulse rounded-lg border border-border bg-secondary/60" />
        </div>
      </div>
    );
  }

  if (error || !snapshot) {
    return (
      <div className="rounded-lg border border-status-err-fg/20 bg-status-err-bg p-5 text-sm text-status-err-fg">
        <p className="font-semibold">Gagal memuatkan papan pemuka</p>
        <p className="mt-1 text-xs">{error ?? "Tiada data tersedia."}</p>
        <Button
          type="button"
          variant="outline"
          size="sm"
          className="mt-3 h-8 text-xs"
          onClick={reload}
        >
          <RefreshCw className="size-3.5" />
          <span>Cuba Semula</span>
        </Button>
      </div>
    );
  }

  const { kpis } = snapshot;
  const selectedUnit = snapshot.units.find((u) => u.id === selectedUnitId);

  return (
    <div className="space-y-5">
      {/* Compact Filter Bar */}
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap items-center gap-2">
          <Select
            value={String(selectedSessionId ?? snapshot.session.id)}
            onValueChange={(value) => {
              if (value) {
                setSelectedSessionId(Number(value));
              }
            }}
          >
            <SelectTrigger size="sm" className="w-60 bg-background text-xs">
              <SelectValue>
                {snapshot.session.name} ({snapshot.session.sessionCode})
              </SelectValue>
            </SelectTrigger>
            <SelectContent>
              {snapshot.sessions.map((s) => (
                <SelectItem key={s.id} value={String(s.id)}>
                  {s.name} ({s.sessionCode})
                </SelectItem>
              ))}
            </SelectContent>
          </Select>

          <Select
            value={selectedUnitId !== null ? String(selectedUnitId) : "ALL"}
            onValueChange={(value) => {
              setSelectedUnitId(
                !value || value === "ALL" ? null : Number(value)
              );
            }}
          >
            <SelectTrigger size="sm" className="w-48 bg-background text-xs">
              <SelectValue>
                {selectedUnit ? selectedUnit.code : "Semua Unit"}
              </SelectValue>
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="ALL">Semua Unit</SelectItem>
              {snapshot.units.map((unit) => (
                <SelectItem key={unit.id} value={String(unit.id)}>
                  {unit.code} — {unit.nameMs}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>

        <Button
          type="button"
          variant="outline"
          size="sm"
          className="h-8 text-xs"
          onClick={reload}
        >
          <RefreshCw className="size-3.5" />
          <span>Segar Semula</span>
        </Button>
      </div>

      {/* 4-Metric KPI Strip */}
      <KpiStrip
        items={[
          {
            label: "Penawaran Diluluskan",
            value: `${kpis.approvedOfferings} / ${kpis.totalOfferings}`,
            badgeText: `${kpis.approvalPct}%`,
            badgeClassName: "bg-status-ok-bg text-status-ok-fg",
            sublabel: "selesai semakan",
          },
          {
            label: "Kadar Bebas Konflik",
            value: `${kpis.clashFreePct.toFixed(1)}%`,
            badgeText: `${kpis.clashCount} isu`,
            badgeClassName:
              kpis.clashCount > 0
                ? "bg-status-warn-bg text-status-warn-fg"
                : "bg-status-ok-bg text-status-ok-fg",
            sublabel: kpis.clashCount > 0 ? "perlu semakan" : "tiada konflik",
          },
          {
            label: "Staf Lebihan Beban",
            value: String(kpis.overloadedStaffCount),
            valueClassName:
              kpis.overloadedStaffCount > 0
                ? "text-status-err-fg"
                : "text-foreground",
            badgeText: "> 18 jam",
            badgeClassName:
              kpis.overloadedStaffCount > 0
                ? "bg-status-err-bg text-status-err-fg"
                : "bg-status-ok-bg text-status-ok-fg",
            sublabel:
              kpis.overloadedStaffCount > 0
                ? "tindakan perlu"
                : "beban seimbang",
          },
          {
            label: "Penggunaan Bilik",
            value: `${kpis.avgRoomUtilizationPct}%`,
            sublabel: "bilik PPH & PPPL",
          },
        ]}
      />

      {/* Charts Row */}
      <div className="grid gap-5 xl:grid-cols-2">
        <OfferingStatusChart data={snapshot.faculties} />
        <RoomUtilizationChart data={snapshot.dailyUtilization} />
      </div>

      {/* AI Executive Summary Panel */}
      <AiSummaryPanel
        insight={snapshot.insight}
        quota={snapshot.aiQuota}
        lastMeta={lastMeta}
        lastWasCached={lastWasCached}
        isGenerating={isGenerating}
        cooldownSec={cooldownSec}
        aiError={aiError}
        simulateFallback={simulateFallback}
        onToggleFallback={toggleSimulateFallback}
        onGenerate={() => void handleGenerateInsight()}
      />

      {/* Full-Width Risk Alerts & Activity */}
      <RiskAlertsRail alerts={snapshot.alerts} />

      {/* Faculty Workload & Approval Table */}
      <FacultyWorkloadTable rows={snapshot.faculties} />
    </div>
  );
}
