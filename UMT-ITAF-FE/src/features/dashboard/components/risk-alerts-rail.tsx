"use client";

import { useState } from "react";
import Link from "next/link";
import { AlertCircle, ChevronRight } from "lucide-react";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { RiskAlertItem } from "../types";

interface RiskAlertsRailProps {
  alerts: RiskAlertItem[];
}

const CATEGORY_LABELS: Record<string, string> = {
  ALL: "Semua Amaran",
  WORKLOAD: "Beban Mengajar",
  CLASH: "Pertembungan",
  APPROVAL: "Kelulusan",
  SWAP: "Tukar Bilik",
};

/**
 * Full-width operational risk alerts section displayed below the AI summary (FR-DB-01).
 */
export function RiskAlertsRail({ alerts }: RiskAlertsRailProps) {
  const [filter, setFilter] = useState("ALL");

  const visible =
    filter === "ALL"
      ? alerts
      : alerts.filter((alert) => alert.category === filter);

  return (
    <section className="rounded-lg border border-border bg-background p-5 space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-2">
          <AlertCircle className="size-4 text-primary" />
          <div>
            <h2 className="text-[13.5px] font-semibold text-foreground">
              Amaran Risiko & Aktiviti
            </h2>
            <p className="text-[11.5px] text-muted-foreground">
              {visible.length} amaran aktif dipaparkan berdasarkan data semasa
            </p>
          </div>
        </div>

        <Select
          value={filter}
          onValueChange={(value) => setFilter(value ?? "ALL")}
        >
          <SelectTrigger size="sm" className="w-40 bg-background text-xs">
            <SelectValue>{CATEGORY_LABELS[filter] ?? "Semua Amaran"}</SelectValue>
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="ALL">Semua Amaran</SelectItem>
            <SelectItem value="WORKLOAD">Beban Mengajar</SelectItem>
            <SelectItem value="CLASH">Pertembungan</SelectItem>
            <SelectItem value="APPROVAL">Kelulusan</SelectItem>
            <SelectItem value="SWAP">Tukar Bilik</SelectItem>
          </SelectContent>
        </Select>
      </div>

      {visible.length === 0 ? (
        <div className="rounded-md border border-status-ok-fg/20 bg-status-ok-bg/60 px-3.5 py-2.5 text-xs text-status-ok-fg">
          Tiada amaran risiko aktif bagi penapis ini.
        </div>
      ) : (
        <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          {visible.map((alert) => (
            <Link
              key={alert.id}
              href={alert.href}
              className="group flex flex-col justify-between rounded-md border border-border bg-background p-3.5 transition-colors hover:border-primary/40 hover:bg-primary-tint/40"
            >
              <div>
                <div className="flex items-baseline justify-between gap-2">
                  <span className="text-[12.5px] font-semibold text-primary">
                    {alert.title}
                  </span>
                  <span className="shrink-0 text-[10.5px] text-muted-foreground tabular">
                    {alert.timeLabel}
                  </span>
                </div>
                <p className="mt-1 text-[12px] leading-snug text-muted-foreground">
                  {alert.description}
                </p>
              </div>
              <div className="mt-2.5 flex items-center justify-between text-[11px] font-medium text-teal">
                <span>{alert.unitCode}</span>
                <ChevronRight className="size-3.5 transition-transform group-hover:translate-x-0.5" />
              </div>
            </Link>
          ))}
        </div>
      )}
    </section>
  );
}
