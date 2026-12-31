"use client";

import { useEffect, useState } from "react";
import { Lock, Search } from "lucide-react";
import { Pagination } from "@/components/shared";
import { Input } from "@/components/ui/input";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { ApiError } from "@/lib/api-client";
import { fetchAuditLogs } from "../services/audit-logs-api";
import type { AuditLogMeta, AuditLogRow } from "../types";

const ACTION_BADGE: Record<string, string> = {
  CREATE: "bg-status-ok-bg text-status-ok-fg",
  UPDATE: "bg-status-info-bg text-status-info-fg",
  DELETE: "bg-status-err-bg text-status-err-fg",
  SUBMIT: "bg-status-violet-bg text-status-violet-fg",
  APPROVE: "bg-status-ok-bg text-status-ok-fg",
  REJECT: "bg-status-warn-bg text-status-warn-fg",
  DENY: "bg-status-err-bg text-status-err-fg",
  SEED: "bg-secondary text-muted-foreground",
};

export function AuditLogsView() {
  const [rows, setRows] = useState<AuditLogRow[]>([]);
  const [entityTypes, setEntityTypes] = useState<string[]>([]);
  const [meta, setMeta] = useState<AuditLogMeta>({
    currentPage: 1,
    lastPage: 1,
    perPage: 15,
    total: 0,
    from: null,
    to: null,
  });
  const [action, setAction] = useState("ALL");
  const [entityType, setEntityType] = useState("ALL");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(15);
  const [expandedId, setExpandedId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;

    fetchAuditLogs({ page, perPage: pageSize, action, entityType, search })
      .then((res) => {
        if (!active) return;
        setRows(res.data);
        setEntityTypes(res.entityTypes);
        setMeta(res.meta);
        setError(null);
      })
      .catch((err) => {
        if (!active) return;
        setError(
          err instanceof ApiError
            ? err.message
            : "Gagal memuatkan rekod log audit."
        );
      });

    return () => {
      active = false;
    };
  }, [page, pageSize, action, entityType, search]);

  return (
    <div className="space-y-4">
      <div className="flex items-center gap-2 rounded-md border border-status-info-fg/20 bg-status-info-bg/70 px-3.5 py-2.5 text-[12px] text-status-info-fg">
        <Lock className="size-3.5 shrink-0" />
        <span>
          <span className="font-semibold">Baca sahaja (NFR-07):</span> Rekod log
          audit dikunci di peringkat PostgreSQL melalui pencetus{" "}
          <span className="font-semibold">trg_audit_logs_immutable</span> — tiada
          kemas kini atau pemadaman dibenarkan.
        </span>
      </div>

      {error ? (
        <div className="rounded-md border border-status-err-fg/20 bg-status-err-bg px-3.5 py-2.5 text-xs text-status-err-fg">
          {error}
        </div>
      ) : null}

      <div className="rounded-md border border-border bg-background">
        <div className="flex flex-col gap-3 border-b border-border p-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
            <div className="relative w-full sm:max-w-xs">
              <Search className="pointer-events-none absolute top-2 left-2.5 size-4 text-muted-foreground" />
              <Input
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setPage(1);
                }}
                placeholder="Cari pelaksana, entiti, IP..."
                className="h-8 pl-8 text-xs"
              />
            </div>

            <Select
              value={action}
              onValueChange={(value) => {
                setAction(value ?? "ALL");
                setPage(1);
              }}
            >
              <SelectTrigger size="sm" className="w-36 bg-background text-xs">
                <SelectValue>
                  {action === "ALL" ? "Semua Tindakan" : action}
                </SelectValue>
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="ALL">Semua Tindakan</SelectItem>
                <SelectItem value="CREATE">CREATE</SelectItem>
                <SelectItem value="UPDATE">UPDATE</SelectItem>
                <SelectItem value="DELETE">DELETE</SelectItem>
                <SelectItem value="SUBMIT">SUBMIT</SelectItem>
                <SelectItem value="APPROVE">APPROVE</SelectItem>
                <SelectItem value="REJECT">REJECT</SelectItem>
                <SelectItem value="DENY">DENY</SelectItem>
              </SelectContent>
            </Select>

            <Select
              value={entityType}
              onValueChange={(value) => {
                setEntityType(value ?? "ALL");
                setPage(1);
              }}
            >
              <SelectTrigger size="sm" className="w-44 bg-background text-xs">
                <SelectValue>
                  {entityType === "ALL" ? "Semua Entiti" : entityType}
                </SelectValue>
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="ALL">Semua Entiti</SelectItem>
                {entityTypes.map((et) => (
                  <SelectItem key={et} value={et}>
                    {et}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
        </div>

        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Masa
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Pelaksana
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Tindakan
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Entiti
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Alamat IP
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Perubahan
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell
                    colSpan={6}
                    className="py-10 text-center text-sm text-muted-foreground"
                  >
                    Tiada rekod log audit ditemui.
                  </TableCell>
                </TableRow>
              ) : (
                rows.map((row) => {
                  const badgeClass =
                    ACTION_BADGE[row.action] ??
                    "bg-secondary text-muted-foreground";
                  const isExpanded = expandedId === row.id;

                  return (
                    <TableRow
                      key={row.id}
                      onClick={() =>
                        setExpandedId((prev) =>
                          prev === row.id ? null : row.id
                        )
                      }
                      className="cursor-pointer hover:bg-primary-tint/50"
                    >
                      <TableCell className="whitespace-nowrap px-4 py-3 text-[12px] tabular text-muted-foreground">
                        {row.createdAt}
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[12.5px]">
                        <span className="font-medium text-foreground">
                          {row.actorName}
                        </span>
                        {row.actorEmail ? (
                          <span className="block text-[11px] text-muted-foreground">
                            {row.actorEmail}
                          </span>
                        ) : null}
                      </TableCell>
                      <TableCell className="px-4 py-3">
                        <span
                          className={`inline-flex rounded-md px-2 py-0.5 text-[10.5px] font-semibold ${badgeClass}`}
                        >
                          {row.action}
                        </span>
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[12.5px] tabular">
                        <span className="font-medium text-primary">
                          {row.entityType}
                        </span>{" "}
                        <span className="text-muted-foreground">
                          #{row.entityId}
                        </span>
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[12px] tabular text-muted-foreground">
                        {row.ipAddress || "—"}
                      </TableCell>
                      <TableCell className="max-w-xs px-4 py-3 text-[11.5px] text-muted-foreground">
                        {isExpanded ? (
                          <pre className="overflow-x-auto rounded border border-border bg-secondary/50 p-2 text-[10.5px] text-foreground">
                            {JSON.stringify(
                              {
                                old: row.oldValues,
                                new: row.newValues,
                              },
                              null,
                              2
                            )}
                          </pre>
                        ) : (
                          <span className="font-medium text-teal hover:underline">
                            Lihat butiran JSON
                          </span>
                        )}
                      </TableCell>
                    </TableRow>
                  );
                })
              )}
            </TableBody>
          </Table>
        </div>

        <Pagination
          currentPage={meta.currentPage}
          totalItems={meta.total}
          pageSize={pageSize}
          onPageChange={setPage}
          onPageSizeChange={(size) => {
            setPageSize(size);
            setPage(1);
          }}
          pageSizeOptions={[15, 25, 50]}
          hint="Klik baris untuk memapar JSON"
        />
      </div>
    </div>
  );
}
