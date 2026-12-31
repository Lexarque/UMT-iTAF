import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import type { FacultyMetricRow } from "../types";

const STATUS_META: Record<
  FacultyMetricRow["status"],
  { label: string; className: string }
> = {
  HEALTHY: {
    label: "Seimbang",
    className: "bg-status-ok-bg text-status-ok-fg",
  },
  PENDING: {
    label: "Menunggu",
    className: "bg-status-warn-bg text-status-warn-fg",
  },
  OVERLOAD: {
    label: "Lebihan Beban",
    className: "bg-status-err-bg text-status-err-fg",
  },
};

interface FacultyWorkloadTableProps {
  rows: FacultyMetricRow[];
}

export function FacultyWorkloadTable({ rows }: FacultyWorkloadTableProps) {
  return (
    <section className="rounded-lg border border-border bg-background">
      <div className="flex items-center justify-between border-b border-border px-5 py-3.5">
        <h2 className="text-[13.5px] font-semibold text-foreground">
          Ringkasan Beban & Kelulusan Fakulti
        </h2>
        <span className="text-[11px] text-muted-foreground tabular">
          {rows.length} unit dipaparkan
        </span>
      </div>

      <div className="overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow className="bg-secondary/70 hover:bg-secondary/70">
              <TableHead className="px-5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Unit Akademik
              </TableHead>
              <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Diluluskan
              </TableHead>
              <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Purata Beban
              </TableHead>
              <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Guna Bilik
              </TableHead>
              <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Tukar Bilik
              </TableHead>
              <TableHead className="px-5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Status
              </TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {rows.map((row) => {
              const status = STATUS_META[row.status];
              return (
                <TableRow key={row.unitCode} className="hover:bg-primary-tint/50">
                  <TableCell className="px-5 py-3 text-[13px]">
                    <span className="font-semibold text-primary tabular">
                      {row.unitCode}
                    </span>
                    <span className="ml-2 text-muted-foreground">
                      — {row.unitNameMs}
                    </span>
                  </TableCell>
                  <TableCell className="px-4 py-3 text-[13px] tabular">
                    {row.approvedOfferings} / {row.totalOfferings}
                  </TableCell>
                  <TableCell className="px-4 py-3 text-[13px] tabular">
                    {row.avgLoadHours.toFixed(1)} jam
                  </TableCell>
                  <TableCell className="px-4 py-3 text-[13px] tabular">
                    {row.roomUtilizationPct}%
                  </TableCell>
                  <TableCell className="px-4 py-3 text-[13px] tabular">
                    {row.pendingSwaps}
                  </TableCell>
                  <TableCell className="px-5 py-3">
                    <span
                      className={`inline-flex rounded-md px-2 py-0.5 text-[11px] font-semibold ${status.className}`}
                    >
                      {status.label}
                    </span>
                  </TableCell>
                </TableRow>
              );
            })}
          </TableBody>
        </Table>
      </div>
    </section>
  );
}
