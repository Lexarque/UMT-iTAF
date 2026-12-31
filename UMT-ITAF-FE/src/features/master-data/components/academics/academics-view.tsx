"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { useMasterData } from "../../hooks/master-data-provider";
import type {
  AccreditationLevel,
  CourseRecord,
  ProgrammeRecord,
} from "../../types";
import { MasterDataTable, type ColumnDef } from "../master-data-table";
import { CourseFormDialog, ProgrammeFormDialog } from "./academic-form-dialogs";

const ACCREDITATION_META: Record<
  AccreditationLevel,
  { label: string; className: string }
> = {
  FULL: {
    label: "Penuh",
    className: "bg-status-ok-bg text-status-ok-fg",
  },
  PROVISIONAL: {
    label: "Sementara",
    className: "bg-status-info-bg text-status-info-fg",
  },
  SCREENING: {
    label: "Saringan",
    className: "bg-status-warn-bg text-status-warn-fg",
  },
  DEVELOPMENT: {
    label: "Pembangunan",
    className: "bg-secondary text-muted-foreground",
  },
};

export function AcademicsView() {
  const router = useRouter();
  const { courses, programmes, sessions } = useMasterData();
  const [courseSearch, setCourseSearch] = useState("");
  const [progSearch, setProgSearch] = useState("");
  const [addCourseOpen, setAddCourseOpen] = useState(false);
  const [addProgOpen, setAddProgOpen] = useState(false);

  const filteredCourses = courses.filter((row) => {
    const q = courseSearch.toLowerCase();
    return (
      row.courseCode.toLowerCase().includes(q) ||
      row.titleMs.toLowerCase().includes(q) ||
      row.titleEn.toLowerCase().includes(q) ||
      row.unitCode.toLowerCase().includes(q)
    );
  });

  const filteredProgrammes = programmes.filter((row) => {
    const q = progSearch.toLowerCase();
    return (
      row.programCode.toLowerCase().includes(q) ||
      row.nameMs.toLowerCase().includes(q) ||
      row.accreditationRef.toLowerCase().includes(q) ||
      row.unitCode.toLowerCase().includes(q)
    );
  });

  const courseColumns: ColumnDef<CourseRecord>[] = [
    {
      key: "courseCode",
      header: "Kod Kursus",
      className: "font-semibold text-primary tabular whitespace-nowrap",
      render: (row) => row.courseCode,
    },
    {
      key: "titleMs",
      header: "Tajuk Kursus (BM)",
      className: "font-medium text-foreground",
      render: (row) => row.titleMs,
    },
    {
      key: "unitCode",
      header: "Unit",
      className: "tabular",
      render: (row) => row.unitCode,
    },
    {
      key: "creditHours",
      header: "Kredit (T/P)",
      className: "tabular whitespace-nowrap",
      render: (row) =>
        `${row.creditHours.toFixed(1)} (${row.theoryCredits}/${row.practicalCredits})`,
    },
    {
      key: "status",
      header: "Status",
      render: (row) => (
        <span
          className={
            row.isActive
              ? "inline-flex rounded-md bg-status-ok-bg px-2 py-0.5 text-[11px] font-semibold text-status-ok-fg"
              : "inline-flex rounded-md bg-secondary px-2 py-0.5 text-[11px] font-semibold text-muted-foreground"
          }
        >
          {row.isActive ? "Aktif" : "Arkib"}
        </span>
      ),
    },
  ];

  const programmeColumns: ColumnDef<ProgrammeRecord>[] = [
    {
      key: "programCode",
      header: "Kod Program",
      className: "font-semibold text-primary tabular whitespace-nowrap",
      render: (row) => row.programCode,
    },
    {
      key: "nameMs",
      header: "Nama Program (BM)",
      className: "font-medium text-foreground",
      render: (row) => row.nameMs,
    },
    {
      key: "unitCode",
      header: "Unit",
      className: "tabular",
      render: (row) =>
        row.departmentUnitCode
          ? `${row.unitCode} / ${row.departmentUnitCode}`
          : row.unitCode,
    },
    {
      key: "accreditationRef",
      header: "Rujukan",
      className: "tabular",
      render: (row) => row.accreditationRef,
    },
    {
      key: "accreditationLevel",
      header: "Tahap Akreditasi",
      render: (row) => {
        const meta = ACCREDITATION_META[row.accreditationLevel];
        return (
          <span
            className={`inline-flex rounded-md px-2 py-0.5 text-[11px] font-semibold ${meta.className}`}
          >
            {meta.label}
          </span>
        );
      },
    },
  ];

  return (
    <div className="space-y-4">
      <Tabs defaultValue="courses" className="space-y-4">
        <TabsList className="rounded-md border border-border bg-background p-1">
          <TabsTrigger value="courses" className="text-xs font-medium">
            Kursus ({courses.length})
          </TabsTrigger>
          <TabsTrigger value="programmes" className="text-xs font-medium">
            Program & Akreditasi ({programmes.length})
          </TabsTrigger>
          <TabsTrigger value="sessions" className="text-xs font-medium">
            Sesi Akademik ({sessions.length})
          </TabsTrigger>
        </TabsList>

        <TabsContent value="courses" className="mt-0">
          <MasterDataTable
            rows={filteredCourses}
            columns={courseColumns}
            searchValue={courseSearch}
            onSearchChange={setCourseSearch}
            searchPlaceholder="Cari kod atau tajuk kursus..."
            addLabel="Tambah Kursus"
            onAdd={() => setAddCourseOpen(true)}
            onRowClick={(row) =>
              router.push(`/master-data/academics/courses/${row.id}`)
            }
          />
        </TabsContent>

        <TabsContent value="programmes" className="mt-0">
          <MasterDataTable
            rows={filteredProgrammes}
            columns={programmeColumns}
            searchValue={progSearch}
            onSearchChange={setProgSearch}
            searchPlaceholder="Cari kod program atau rujukan akreditasi..."
            addLabel="Tambah Program"
            onAdd={() => setAddProgOpen(true)}
            onRowClick={(row) =>
              router.push(`/master-data/academics/programmes/${row.id}`)
            }
          />
        </TabsContent>

        <TabsContent value="sessions" className="mt-0">
          <div className="overflow-hidden rounded-lg border border-border bg-background">
            <div className="border-b border-border px-5 py-3 text-xs text-muted-foreground">
              Sesi disegerakkan daripada MyNemo (<span className="font-medium text-foreground">kodsesi → session_code</span>).
            </div>
            <div className="overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                    <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                      Kod Sesi
                    </TableHead>
                    <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                      Nama Sesi
                    </TableHead>
                    <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                      Kohort
                    </TableHead>
                    <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                      Tahap
                    </TableHead>
                    <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                      Sumber
                    </TableHead>
                    <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                      Status
                    </TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {sessions.map((s) => (
                    <TableRow key={s.id}>
                      <TableCell className="px-4 py-3 text-[13px] font-semibold text-primary tabular">
                        {s.sessionCode}
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[13px]">
                        {s.name}
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[13px] tabular">
                        {s.sessionYear}
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[13px]">
                        {s.academicLevel}
                      </TableCell>
                      <TableCell className="px-4 py-3 text-[13px] tabular">
                        {s.source}
                      </TableCell>
                      <TableCell className="px-4 py-3">
                        <div className="flex items-center gap-1.5">
                          {s.isCurrent ? (
                            <span className="inline-flex rounded-md bg-teal-tint px-2 py-0.5 text-[11px] font-semibold text-teal">
                              Semasa
                            </span>
                          ) : null}
                          <span
                            className={
                              s.isActive
                                ? "inline-flex rounded-md bg-status-ok-bg px-2 py-0.5 text-[11px] font-semibold text-status-ok-fg"
                                : "inline-flex rounded-md bg-secondary px-2 py-0.5 text-[11px] font-semibold text-muted-foreground"
                            }
                          >
                            {s.isActive ? "Aktif" : "Arkib"}
                          </span>
                        </div>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          </div>
        </TabsContent>
      </Tabs>

      {addCourseOpen ? (
        <CourseFormDialog open={addCourseOpen} onOpenChange={setAddCourseOpen} />
      ) : null}
      {addProgOpen ? (
        <ProgrammeFormDialog open={addProgOpen} onOpenChange={setAddProgOpen} />
      ) : null}
    </div>
  );
}
