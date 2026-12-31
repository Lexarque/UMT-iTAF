"use client";

import { useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { Button } from "@/components/ui/button";
import { useMasterData } from "../../hooks/master-data-provider";
import { ConfirmDeleteDialog } from "../confirm-delete-dialog";
import { MasterDataDetailLayout } from "../master-data-detail-layout";
import { StaffFormDialog, UnitFormDialog } from "./staff-form-dialogs";

export function StaffDetailView() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { staff, units, programmes, getLogs, deleteStaff } = useMasterData();
  const [editOpen, setEditOpen] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const recordId = Number(params.id);
  const record = staff.find((item) => item.id === recordId);

  if (!record) {
    return (
      <div className="rounded-lg border border-border bg-background p-8 text-center space-y-3">
        <p className="text-sm font-medium text-foreground">
          Rekod staf tidak ditemui atau telah dipadam.
        </p>
        <Button
          variant="outline"
          size="sm"
          nativeButton={false}
          render={<Link href="/master-data/staff" />}
        >
          Kembali ke Staf & Organisasi
        </Button>
      </div>
    );
  }

  const unit = units.find((u) => u.code === record.unitCode);
  const programme = programmes.find((p) => p.programCode === record.programmeCode);

  return (
    <>
      <MasterDataDetailLayout
        statusLabel={record.isActive ? "Aktif" : "Tidak Aktif"}
        statusVariant={record.isActive ? "active" : "inactive"}
        fields={[
          { label: "No. Staf", value: record.staffNum, tabular: true },
          { label: "No. KP (MyNemo)", value: record.icNum || "—", tabular: true },
          { label: "Nama Penuh", value: record.fullName },
          { label: "E-mel Rasmi", value: record.email },
          { label: "No. Telefon", value: record.phoneNum || "—", tabular: true },
          {
            label: "Unit / PTJ",
            value: unit ? (
              <Link
                href={`/master-data/staff/units/${unit.id}`}
                className="font-medium text-teal hover:text-[#0F766E] hover:underline"
              >
                {unit.code} — {unit.nameMs}
              </Link>
            ) : (
              record.unitCode
            ),
          },
          {
            label: "Program Utama",
            value: programme ? (
              <Link
                href={`/master-data/academics/programmes/${programme.id}`}
                className="font-medium text-teal hover:text-[#0F766E] hover:underline"
              >
                {programme.programCode} — {programme.nameMs}
              </Link>
            ) : (
              "—"
            ),
          },
          {
            label: "Jenis Lantikan",
            value:
              record.employmentType === "FULL_TIME"
                ? "Sepenuh Masa (FULL_TIME)"
                : "Sambilan (PART_TIME)",
          },
          { label: "Jawatan Akademik", value: record.academicPosition },
          { label: "Jawatan Pentadbiran", value: record.adminPosition },
          { label: "Bidang Kepakaran", value: record.expertiseArea || "—" },
          {
            label: "Tempoh Perkhidmatan",
            value: `${record.serviceStartDate || "—"} hingga ${record.retirementDate || "—"}`,
            tabular: true,
          },
          {
            label: "Jam Asas Mengajar",
            value: `${record.baselineTeachingHours.toFixed(2)} jam / minggu`,
            tabular: true,
          },
          { label: "Kemas Kini Terakhir", value: record.updatedAt, tabular: true },
        ]}
        logs={getLogs("staff", record.id)}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
      />

      {editOpen ? (
        <StaffFormDialog
          open={editOpen}
          onOpenChange={setEditOpen}
          initial={record}
        />
      ) : null}

      <ConfirmDeleteDialog
        open={deleteOpen}
        onOpenChange={setDeleteOpen}
        recordLabel={`${record.staffNum} (${record.fullName})`}
        onConfirm={async () => {
          await deleteStaff(record.id);
          router.push("/master-data/staff");
        }}
      />
    </>
  );
}

export function UnitDetailView() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { units, staff, getLogs, deleteUnit } = useMasterData();
  const [editOpen, setEditOpen] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const recordId = Number(params.id);
  const record = units.find((item) => item.id === recordId);

  if (!record) {
    return (
      <div className="rounded-lg border border-border bg-background p-8 text-center space-y-3">
        <p className="text-sm font-medium text-foreground">
          Rekod unit / PTJ tidak ditemui atau telah dipadam.
        </p>
        <Button
          variant="outline"
          size="sm"
          nativeButton={false}
          render={<Link href="/master-data/staff" />}
        >
          Kembali ke Staf & Organisasi
        </Button>
      </div>
    );
  }

  const assignedStaff = staff.filter((s) => s.unitCode === record.code);

  return (
    <>
      <MasterDataDetailLayout
        statusLabel={record.isActive ? "Aktif" : "Tidak Aktif"}
        statusVariant={record.isActive ? "active" : "inactive"}
        fields={[
          { label: "Kod Unit", value: record.code, tabular: true },
          { label: "Nama Rasmi (BM)", value: record.nameMs },
          { label: "Nama (EN)", value: record.nameEn || "—" },
          { label: "Penerangan", value: record.description || "—" },
          { label: "Kategori Unit", value: record.unitType },
          { label: "Unit Induk", value: record.parentUnitCode || "—", tabular: true },
          {
            label: "Bilangan Staf Berdaftar",
            value: `${assignedStaff.length} orang`,
            tabular: true,
          },
          { label: "Kemas Kini Terakhir", value: record.updatedAt, tabular: true },
        ]}
        logs={getLogs("unit", record.id)}
        relatedHeading="Staf Dalam Unit"
        relatedItems={assignedStaff.map((s) => ({
          label: s.fullName,
          meta: `${s.staffNum} · ${s.academicPosition}`,
          href: `/master-data/staff/${s.id}`,
        }))}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
      />

      {editOpen ? (
        <UnitFormDialog
          open={editOpen}
          onOpenChange={setEditOpen}
          initial={record}
        />
      ) : null}

      <ConfirmDeleteDialog
        open={deleteOpen}
        onOpenChange={setDeleteOpen}
        recordLabel={`${record.code} (${record.nameMs})`}
        onConfirm={async () => {
          await deleteUnit(record.id);
          router.push("/master-data/staff");
        }}
      />
    </>
  );
}
