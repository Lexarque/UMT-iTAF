"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { useMasterData } from "../../hooks/master-data-provider";
import type { AcademicUnitRecord, StaffProfileRecord } from "../../types";
import { MasterDataTable, type ColumnDef } from "../master-data-table";
import { StaffFormDialog, UnitFormDialog } from "./staff-form-dialogs";

const UNIT_TYPE_LABELS: Record<AcademicUnitRecord["unitType"], string> = {
  FACULTY: "Fakulti",
  CENTRE: "Pusat Akademik",
  ADMIN: "Pentadbiran",
  DEPT: "Jabatan",
};

export function StaffOrgView() {
  const router = useRouter();
  const { staff, units } = useMasterData();
  const [staffSearch, setStaffSearch] = useState("");
  const [unitSearch, setUnitSearch] = useState("");
  const [addStaffOpen, setAddStaffOpen] = useState(false);
  const [addUnitOpen, setAddUnitOpen] = useState(false);

  const filteredStaff = staff.filter((row) => {
    const q = staffSearch.toLowerCase();
    return (
      row.staffNum.toLowerCase().includes(q) ||
      row.fullName.toLowerCase().includes(q) ||
      row.unitCode.toLowerCase().includes(q) ||
      row.email.toLowerCase().includes(q)
    );
  });

  const filteredUnits = units.filter((row) => {
    const q = unitSearch.toLowerCase();
    return (
      row.code.toLowerCase().includes(q) ||
      row.nameMs.toLowerCase().includes(q) ||
      row.unitType.toLowerCase().includes(q)
    );
  });

  const staffColumns: ColumnDef<StaffProfileRecord>[] = [
    {
      key: "staffNum",
      header: "No. Staf",
      className: "font-semibold text-primary tabular whitespace-nowrap",
      render: (row) => row.staffNum,
    },
    {
      key: "fullName",
      header: "Nama Penuh",
      className: "font-medium text-foreground",
      render: (row) => row.fullName,
    },
    {
      key: "unitCode",
      header: "Unit / PTJ",
      className: "tabular",
      render: (row) => row.unitCode,
    },
    {
      key: "employmentType",
      header: "Lantikan",
      render: (row) =>
        row.employmentType === "FULL_TIME" ? "Full Time" : "Part Time",
    },
    {
      key: "academicPosition",
      header: "Jawatan",
      render: (row) => row.academicPosition,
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
          {row.isActive ? "Aktif" : "Tidak Aktif"}
        </span>
      ),
    },
  ];

  const unitColumns: ColumnDef<AcademicUnitRecord>[] = [
    {
      key: "code",
      header: "Kod Unit",
      className: "font-semibold text-primary tabular whitespace-nowrap",
      render: (row) => row.code,
    },
    {
      key: "nameMs",
      header: "Nama Rasmi (BM)",
      className: "font-medium text-foreground",
      render: (row) => row.nameMs,
    },
    {
      key: "unitType",
      header: "Kategori",
      render: (row) => UNIT_TYPE_LABELS[row.unitType],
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
          {row.isActive ? "Aktif" : "Tidak Aktif"}
        </span>
      ),
    },
  ];

  return (
    <div className="space-y-4">
      <Tabs defaultValue="staff" className="space-y-4">
        <TabsList className="rounded-md border border-border bg-background p-1">
          <TabsTrigger value="staff" className="text-xs font-medium">
            Profil Staf ({staff.length})
          </TabsTrigger>
          <TabsTrigger value="units" className="text-xs font-medium">
            Unit & PTJ ({units.length})
          </TabsTrigger>
        </TabsList>

        <TabsContent value="staff" className="mt-0">
          <MasterDataTable
            rows={filteredStaff}
            columns={staffColumns}
            searchValue={staffSearch}
            onSearchChange={setStaffSearch}
            searchPlaceholder="Cari no. staf, nama, e-mel, atau unit..."
            addLabel="Tambah Staf"
            onAdd={() => setAddStaffOpen(true)}
            onRowClick={(row) => router.push(`/master-data/staff/${row.id}`)}
          />
        </TabsContent>

        <TabsContent value="units" className="mt-0">
          <MasterDataTable
            rows={filteredUnits}
            columns={unitColumns}
            searchValue={unitSearch}
            onSearchChange={setUnitSearch}
            searchPlaceholder="Cari kod atau nama unit / PTJ..."
            addLabel="Tambah Unit"
            onAdd={() => setAddUnitOpen(true)}
            onRowClick={(row) =>
              router.push(`/master-data/staff/units/${row.id}`)
            }
          />
        </TabsContent>
      </Tabs>

      {addStaffOpen ? (
        <StaffFormDialog open={addStaffOpen} onOpenChange={setAddStaffOpen} />
      ) : null}
      {addUnitOpen ? (
        <UnitFormDialog open={addUnitOpen} onOpenChange={setAddUnitOpen} />
      ) : null}
    </div>
  );
}
