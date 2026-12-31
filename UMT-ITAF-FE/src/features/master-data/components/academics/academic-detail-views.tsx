"use client";

import { useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { Button } from "@/components/ui/button";
import { useMasterData } from "../../hooks/master-data-provider";
import { ConfirmDeleteDialog } from "../confirm-delete-dialog";
import { MasterDataDetailLayout } from "../master-data-detail-layout";
import { CourseFormDialog, ProgrammeFormDialog } from "./academic-form-dialogs";

export function CourseDetailView() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { courses, units, programmes, getLogs, deleteCourse } = useMasterData();
  const [editOpen, setEditOpen] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const recordId = Number(params.id);
  const record = courses.find((item) => item.id === recordId);

  if (!record) {
    return (
      <div className="rounded-lg border border-border bg-background p-8 text-center space-y-3">
        <p className="text-sm font-medium text-foreground">
          Rekod kursus tidak ditemui atau telah dipadam.
        </p>
        <Button
          variant="outline"
          size="sm"
          nativeButton={false}
          render={<Link href="/master-data/academics" />}
        >
          Kembali ke Program & Kursus
        </Button>
      </div>
    );
  }

  const unit = units.find((u) => u.code === record.unitCode);
  const programme = programmes.find((p) => p.programCode === record.programmeCode);

  return (
    <>
      <MasterDataDetailLayout
        statusLabel={record.isActive ? "Aktif" : "Arkib"}
        statusVariant={record.isActive ? "active" : "inactive"}
        fields={[
          { label: "Kod Kursus", value: record.courseCode, tabular: true },
          { label: "Tajuk Kursus (BM)", value: record.titleMs },
          { label: "Tajuk Kursus (EN)", value: record.titleEn || "—" },
          {
            label: "Unit Pemilik",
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
            label: "Program Pemilik",
            value: programme ? (
              <Link
                href={`/master-data/academics/programmes/${programme.id}`}
                className="font-medium text-teal hover:text-[#0F766E] hover:underline"
              >
                {programme.programCode} — {programme.nameMs}
              </Link>
            ) : (
              "Umum / Universiti"
            ),
          },
          {
            label: "Jam Kredit",
            value: `${record.creditHours.toFixed(2)} kredit (Teori ${record.theoryCredits} / Praktikal ${record.practicalCredits})`,
            tabular: true,
          },
          {
            label: "Jam Peperiksaan",
            value: record.examHours !== null ? `${record.examHours.toFixed(1)} jam` : "—",
            tabular: true,
          },
          {
            label: "Taraf Kursus",
            value: record.courseClassification || "—",
          },
          {
            label: "Kursus Universiti",
            value: record.isUniversityCourse ? "Ya" : "Tidak",
          },
          {
            label: "Sesi Mula Tawar",
            value: record.firstOfferedSessionCode || "—",
            tabular: true,
          },
          {
            label: "Rujukan Senat",
            value: record.senateReference || "—",
            tabular: true,
          },
          { label: "Kemas Kini Terakhir", value: record.updatedAt, tabular: true },
        ]}
        logs={getLogs("course", record.id)}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
      />

      {editOpen ? (
        <CourseFormDialog
          open={editOpen}
          onOpenChange={setEditOpen}
          initial={record}
        />
      ) : null}

      <ConfirmDeleteDialog
        open={deleteOpen}
        onOpenChange={setDeleteOpen}
        recordLabel={`${record.courseCode} (${record.titleMs})`}
        onConfirm={async () => {
          await deleteCourse(record.id);
          router.push("/master-data/academics");
        }}
      />
    </>
  );
}

const ACCREDITATION_LABEL = {
  FULL: "Akreditasi Penuh",
  PROVISIONAL: "Sementara",
  SCREENING: "Saringan",
  DEVELOPMENT: "Pembangunan",
};

export function ProgrammeDetailView() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { programmes, units, getLogs, deleteProgramme } = useMasterData();
  const [editOpen, setEditOpen] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const recordId = Number(params.id);
  const record = programmes.find((item) => item.id === recordId);

  if (!record) {
    return (
      <div className="rounded-lg border border-border bg-background p-8 text-center space-y-3">
        <p className="text-sm font-medium text-foreground">
          Rekod program tidak ditemui atau telah dipadam.
        </p>
        <Button
          variant="outline"
          size="sm"
          nativeButton={false}
          render={<Link href="/master-data/academics" />}
        >
          Kembali ke Program & Kursus
        </Button>
      </div>
    );
  }

  const unit = units.find((u) => u.code === record.unitCode);
  const dept = units.find((u) => u.code === record.departmentUnitCode);

  return (
    <>
      <MasterDataDetailLayout
        statusLabel={ACCREDITATION_LABEL[record.accreditationLevel]}
        statusVariant={record.accreditationLevel === "FULL" ? "active" : "warn"}
        fields={[
          { label: "Kod Program", value: record.programCode, tabular: true },
          { label: "Nama Program (BM)", value: record.nameMs },
          { label: "Nama Program (EN)", value: record.nameEn || "—" },
          {
            label: "Fakulti / Pusat",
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
            label: "Jabatan",
            value: dept ? (
              <Link
                href={`/master-data/staff/units/${dept.id}`}
                className="font-medium text-teal hover:text-[#0F766E] hover:underline"
              >
                {dept.code} — {dept.nameMs}
              </Link>
            ) : (
              "—"
            ),
          },
          { label: "Tahap Pengajian", value: record.academicLevel },
          {
            label: "Tempoh Pengajian",
            value: `${record.studyDurationYears ?? "—"} tahun (${record.studyDurationLongSemesters ?? 0} sem panjang / ${record.studyDurationShortSemesters ?? 0} sem pendek)`,
            tabular: true,
          },
          { label: "Badan Akreditasi", value: record.accreditationBody },
          {
            label: "No. Rujukan Akreditasi",
            value: record.accreditationRef,
            tabular: true,
          },
          { label: "Sah Sehingga", value: record.validUntil, tabular: true },
          {
            label: "Jangkaan Audit Semula",
            value: record.estimatedReauditDate || "—",
            tabular: true,
          },
          { label: "Kemas Kini Terakhir", value: record.updatedAt, tabular: true },
        ]}
        logs={getLogs("programme", record.id)}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
      />

      {editOpen ? (
        <ProgrammeFormDialog
          open={editOpen}
          onOpenChange={setEditOpen}
          initial={record}
        />
      ) : null}

      <ConfirmDeleteDialog
        open={deleteOpen}
        onOpenChange={setDeleteOpen}
        recordLabel={`${record.programCode} (${record.nameMs})`}
        onConfirm={async () => {
          await deleteProgramme(record.id);
          router.push("/master-data/academics");
        }}
      />
    </>
  );
}
