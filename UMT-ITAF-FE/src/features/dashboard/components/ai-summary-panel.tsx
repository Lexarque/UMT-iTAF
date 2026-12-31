"use client";

import { AlertTriangle, Database, Loader2, RefreshCw, Sparkles } from "lucide-react";
import { Button } from "@/components/ui/button";
import type {
  AiGenerationMeta,
  AiQuotaStatus,
  ExecutiveInsightItem,
} from "../types";

interface AiSummaryPanelProps {
  insight: ExecutiveInsightItem | null;
  quota: AiQuotaStatus;
  lastMeta: AiGenerationMeta | null;
  lastWasCached: boolean;
  isGenerating: boolean;
  cooldownSec: number;
  aiError: string | null;
  simulateFallback: boolean;
  onToggleFallback: () => void;
  onGenerate: () => void;
}

const RISK_BADGE: Record<
  ExecutiveInsightItem["riskLevel"],
  { label: string; className: string }
> = {
  LOW: {
    label: "Risiko Rendah",
    className: "bg-status-ok-bg text-status-ok-fg",
  },
  MEDIUM: {
    label: "Risiko Sederhana",
    className: "bg-status-warn-bg text-status-warn-fg",
  },
  HIGH: {
    label: "Risiko Tinggi",
    className: "bg-status-err-bg text-status-err-fg",
  },
};

/**
 * AI Executive Intelligence Summary panel with NFR-08 10-second fallback,
 * daily quota visibility, metrics-hash cache notice, and button cooldown.
 */
export function AiSummaryPanel({
  insight,
  quota,
  lastMeta,
  lastWasCached,
  isGenerating,
  cooldownSec,
  aiError,
  simulateFallback,
  onToggleFallback,
  onGenerate,
}: AiSummaryPanelProps) {
  const effectiveFallback = simulateFallback || Boolean(insight?.isFallback);
  const riskMeta = insight ? RISK_BADGE[insight.riskLevel] : null;
  const buttonDisabled = isGenerating || cooldownSec > 0;

  return (
    <section className="space-y-3.5 rounded-lg border border-border bg-background p-5">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex flex-wrap items-center gap-2">
          <Sparkles className="size-4 text-teal" />
          <h2 className="text-[13.5px] font-semibold text-foreground">
            Rumusan Eksekutif AI
          </h2>
          {riskMeta && !simulateFallback && (
            <span
              className={`inline-flex items-center rounded-md px-2 py-0.5 text-[10.5px] font-semibold ${riskMeta.className}`}
            >
              {riskMeta.label}
            </span>
          )}
        </div>

        <div className="flex flex-wrap items-center gap-1.5">
          <span className="inline-flex items-center rounded-md bg-secondary px-2 py-0.5 text-[10.5px] font-medium text-muted-foreground tabular">
            Kuota: {quota.dailyUsed}/{quota.dailyLimit}
          </span>

          {lastWasCached ? (
            <span className="inline-flex items-center gap-1 rounded-md bg-status-info-bg px-2 py-0.5 text-[10.5px] font-semibold text-status-info-fg">
              <Database className="size-3" />
              <span>Cache (0 token)</span>
            </span>
          ) : effectiveFallback ? (
            <span className="inline-flex items-center gap-1 rounded-md bg-status-warn-bg px-2 py-0.5 text-[10.5px] font-semibold text-status-warn-fg">
              <AlertTriangle className="size-3" />
              <span>Sandaran Peraturan</span>
            </span>
          ) : (
            <span className="inline-flex items-center gap-1 rounded-md bg-teal-tint px-2 py-0.5 text-[10.5px] font-semibold text-teal tabular">
              <span>
                {quota.enabled ? quota.model : "Mod Sandaran"}
                {lastMeta && lastMeta.latencyMs > 0
                  ? ` · ${(lastMeta.latencyMs / 1000).toFixed(1)}s`
                  : ""}
              </span>
            </span>
          )}
        </div>
      </div>

      {aiError && (
        <div className="rounded-md border border-status-err-fg/20 bg-status-err-bg px-3 py-2 text-[12px] text-status-err-fg">
          {aiError}
        </div>
      )}

      {simulateFallback ? (
        <p className="text-[13px] leading-relaxed text-foreground">
          Simulasi tamat masa 10 saat (0 token digunakan). Sistem mengekalkan
          amaran peraturan tempatan tanpa menjejaskan data pangkalan data: semak
          pensyarah lebihan beban dan selesaikan permohonan bilik tertunggak.
        </p>
      ) : insight ? (
        <div className="space-y-2.5">
          <p className="text-[13px] leading-relaxed text-foreground">
            {insight.aiSummary}
          </p>
          {insight.recommendations.length > 0 && (
            <ul className="space-y-1 pl-4 text-[12.5px] text-muted-foreground list-disc">
              {insight.recommendations.map((rec, index) => (
                <li key={`${insight.id}-rec-${index}`}>{rec}</li>
              ))}
            </ul>
          )}
        </div>
      ) : (
        <p className="text-[13px] leading-relaxed text-muted-foreground">
          Belum ada rumusan AI disimpan bagi sesi dan unit ini. Klik{" "}
          <span className="font-semibold text-foreground">
            Jana Rumusan AI
          </span>{" "}
          untuk menghasilkan ringkasan berasaskan metrik terkumpul (tiada token
          digunakan semasa memuat halaman).
        </p>
      )}

      <div className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-status-info-fg/20 bg-status-info-bg/70 px-3 py-2 text-[11.5px] text-status-info-fg">
        <span>
          <span className="font-semibold">Kawalan token (NFR-08):</span> Had
          output {quota.maxOutputTokens} token · timeout 10s · cache{" "}
          {quota.cacheTtlMinutes} minit bila metrik tidak berubah.
        </span>
        {lastMeta && lastMeta.totalTokens > 0 && (
          <span className="font-semibold tabular">
            Panggilan terakhir: {lastMeta.totalTokens} token ({lastMeta.promptTokens}{" "}
            masuk / {lastMeta.completionTokens} keluar)
          </span>
        )}
      </div>

      <div className="flex flex-wrap items-center justify-end gap-2 pt-0.5">
        <Button
          type="button"
          variant="outline"
          size="sm"
          className="h-8 text-xs font-medium"
          onClick={onToggleFallback}
        >
          {simulateFallback ? "Kembali ke Rumusan" : "Uji Sandaran 10s"}
        </Button>
        <Button
          type="button"
          size="sm"
          disabled={buttonDisabled}
          className="h-8 bg-primary text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
          onClick={onGenerate}
        >
          {isGenerating ? (
            <Loader2 className="size-3.5 animate-spin" />
          ) : (
            <RefreshCw className="size-3.5" />
          )}
          <span>
            {isGenerating
              ? "Menjana..."
              : cooldownSec > 0
                ? `Tunggu ${cooldownSec}s`
                : insight
                  ? "Jana Semula Rumusan"
                  : "Jana Rumusan AI"}
          </span>
        </Button>
      </div>
    </section>
  );
}
