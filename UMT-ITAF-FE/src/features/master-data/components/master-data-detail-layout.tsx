"use client";

import { useState, type ReactNode } from "react";
import Link from "next/link";
import { ChevronRight } from "lucide-react";
import { cn } from "cn";
import { RightRailPortal } from "@/components/layout/right-rail-context";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { MasterActivityLog, MasterAuditAction } from "../types";

export interface DetailField {
  label: string;
  value: ReactNode;
  tabular?: boolean;
}

export interface RelatedRecordItem {
  label: string;
  meta: string;
  href: string;
}

interface MasterDataDetailLayoutProps {
  statusLabel: string;
  statusVariant?: "active" | "inactive" | "warn";
  fields: DetailField[];
  logs: MasterActivityLog[];
  logHeading?: string;
  relatedItems?: RelatedRecordItem[];
  relatedHeading?: string;
  onEdit: () => void;
  onDelete: () => void;
}

const STATUS_STYLES = {
  active: "bg-status-ok-bg text-status-ok-fg",
  inactive: "bg-secondary text-muted-foreground",
  warn: "bg-status-warn-bg text-status-warn-fg",
};

const ACTION_LABELS: Record<MasterAuditAction, string> = {
  CREATE: "Daftar",
  UPDATE: "Sunting",
  DELETE: "Padam",
};

const FILTER_LABELS: Record<string, string> = {
  ALL: "Semua",
  CREATE: "Daftar",
  UPDATE: "Sunting",
  DELETE: "Padam",
};

/**
 * Reusable Detail screen layout matching the high-fidelity enterprise wireframe:
 * pure white workspace, clean key-value card, and a full-height Activity/Audit Log
 * rail docked flush against the topbar, right edge, and bottom of the screen.
 */
export function MasterDataDetailLayout({
  statusLabel,
  statusVariant = "active",
  fields,
  logs,
  logHeading = "Log Aktiviti & Audit",
  relatedItems = [],
  relatedHeading = "Rekod Berkaitan",
  onEdit,
  onDelete,
}: MasterDataDetailLayoutProps) {
  const [logFilter, setLogFilter] = useState<string>("ALL");
  const [relatedOpen, setRelatedOpen] = useState(true);

  const filteredLogs =
    logFilter === "ALL"
      ? logs
      : logs.filter((log) => log.action === logFilter);

  const railContent = (
    <>
      {/* Top Section: Log Aktiviti */}
      <div className="flex h-12 shrink-0 items-center justify-between border-b border-border px-[18px]">
        <h3 className="text-[12.5px] font-semibold leading-tight text-foreground">
          {logHeading}
        </h3>
        <ChevronRight className="size-4 text-muted-foreground" />
      </div>

      <div className="flex-1 space-y-3.5 overflow-y-auto px-[18px] py-3.5">
        <Select
          value={logFilter}
          onValueChange={(value) => setLogFilter(value ?? "ALL")}
        >
          <SelectTrigger size="sm" className="w-32 bg-secondary text-[11.5px]">
            <SelectValue>{FILTER_LABELS[logFilter] ?? "Semua"}</SelectValue>
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="ALL">Semua</SelectItem>
            <SelectItem value="CREATE">Daftar</SelectItem>
            <SelectItem value="UPDATE">Sunting</SelectItem>
            <SelectItem value="DELETE">Padam</SelectItem>
          </SelectContent>
        </Select>

        {filteredLogs.length === 0 ? (
          <p className="py-4 text-xs text-muted-foreground">
            Tiada rekod aktiviti bagi penapis ini.
          </p>
        ) : (
          <ul className="divide-y divide-border/60">
            {filteredLogs.map((log) => (
              <li key={log.id} className="space-y-0.5 py-3 first:pt-0 text-[11.5px]">
                <div className="flex items-baseline justify-between gap-2">
                  <span className="font-semibold text-primary">
                    {log.actorName}
                  </span>
                  <span className="shrink-0 text-[10.5px] text-muted-foreground tabular">
                    {log.createdAt}
                  </span>
                </div>
                <p className="leading-snug text-slate-600">
                  <span className="font-medium text-foreground">
                    [{ACTION_LABELS[log.action]}]
                  </span>{" "}
                  {log.summary}
                </p>
              </li>
            ))}
          </ul>
        )}
      </div>

      {/* Bottom Section: Related Records (only shown when child records exist) */}
      {relatedItems.length > 0 ? (
        <div className="mt-auto shrink-0 border-t border-border">
          <button
            type="button"
            onClick={() => setRelatedOpen((prev) => !prev)}
            className="flex h-12 w-full items-center justify-between px-[18px] text-left transition-colors hover:bg-secondary/60"
          >
            <span className="text-[12.5px] font-semibold text-foreground">
              {relatedHeading} ({relatedItems.length})
            </span>
            <ChevronRight
              className={cn(
                "size-4 text-muted-foreground transition-transform duration-150",
                relatedOpen && "rotate-90"
              )}
            />
          </button>

          {relatedOpen ? (
            <div className="max-h-56 overflow-y-auto border-t border-border px-[18px] py-3">
              <ul className="space-y-2">
                {relatedItems.map((item) => (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      className="flex flex-col rounded-md px-2 py-1.5 transition-colors hover:bg-teal-tint"
                    >
                      <span className="text-xs font-medium text-teal hover:underline">
                        {item.label}
                      </span>
                      <span className="text-[11px] text-muted-foreground tabular">
                        {item.meta}
                      </span>
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ) : null}
        </div>
      ) : null}
    </>
  );

  return (
    <div className="flex flex-col gap-5">
      {/* Main Detail Column (pure white canvas) */}
      <div className="min-w-0 space-y-4">
        {/* Status + Actions Header Row */}
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2.5 text-[12.5px]">
            <span className="text-muted-foreground">Status :</span>
            <span
              className={cn(
                "inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold",
                STATUS_STYLES[statusVariant]
              )}
            >
              {statusLabel}
            </span>
          </div>

          <div className="flex items-center gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              className="h-8 rounded-md border-border-strong bg-background px-4 text-xs font-semibold text-foreground hover:bg-secondary"
              onClick={onEdit}
            >
              Sunting
            </Button>
            <Button
              type="button"
              size="sm"
              className="h-8 rounded-md bg-destructive px-4 text-xs font-semibold text-white hover:bg-destructive/90"
              onClick={onDelete}
            >
              Padam
            </Button>
          </div>
        </div>

        {/* Clean Key–Value Detail Card */}
        <section className="rounded-md border border-border bg-background px-6 py-5">
          <dl className="grid grid-cols-1 gap-y-3.5 sm:grid-cols-[200px_1fr] sm:gap-x-6">
            {fields.map((field) => (
              <div key={field.label} className="contents">
                <dt className="text-[12.5px] font-medium text-muted-foreground">
                  {field.label}
                </dt>
                <dd
                  className={cn(
                    "text-[12.5px] text-foreground break-words",
                    field.tabular && "tabular"
                  )}
                >
                  {field.value}
                </dd>
              </div>
            ))}
          </dl>
        </section>
      </div>

      {/* Desktop: docked flush top/right/bottom inside AppShell */}
      <RightRailPortal>
        <aside className="flex h-full w-[262px] flex-col border-l border-border bg-background">
          {railContent}
        </aside>
      </RightRailPortal>

      {/* Mobile/Tablet fallback: stacked cleanly below the detail card */}
      <aside className="flex flex-col overflow-hidden rounded-md border border-border bg-background lg:hidden">
        {railContent}
      </aside>
    </div>
  );
}
