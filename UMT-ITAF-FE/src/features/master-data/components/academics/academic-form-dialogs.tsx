"use client";

import { useState, type FormEvent } from "react";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Switch } from "@/components/ui/switch";
import { useMasterData } from "../../hooks/master-data-provider";
import type { AccreditationLevel, CourseRecord, ProgrammeRecord } from "../../types";

interface CourseFormDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initial?: CourseRecord | null;
}

export function CourseFormDialog({
  open,
  onOpenChange,
  initial,
}: CourseFormDialogProps) {
  const { courses, units, programmes, sessions, saveCourse } = useMasterData();
  const [courseCode, setCourseCode] = useState(initial?.courseCode ?? "");
  const [titleMs, setTitleMs] = useState(initial?.titleMs ?? "");
  const [titleEn, setTitleEn] = useState(initial?.titleEn ?? "");
  const [unitCode, setUnitCode] = useState(initial?.unitCode ?? units[0]?.code ?? "FSKM");
  const [programmeCode, setProgrammeCode] = useState(initial?.programmeCode ?? "NONE");
  const [firstOfferedSessionCode, setFirstOfferedSessionCode] = useState(
    initial?.firstOfferedSessionCode ?? "NONE"
  );
  const [creditHours, setCreditHours] = useState(String(initial?.creditHours ?? 3));
  const [theoryCredits, setTheoryCredits] = useState(String(initial?.theoryCredits ?? 2));
  const [practicalCredits, setPracticalCredits] = useState(
    String(initial?.practicalCredits ?? 1)
  );
  const [examHours, setExamHours] = useState(String(initial?.examHours ?? 2));
  const [courseClassification, setCourseClassification] = useState(
    initial?.courseClassification ?? "Wajib Program"
  );
  const [senateReference, setSenateReference] = useState(initial?.senateReference ?? "");
  const [isUniversityCourse, setIsUniversityCourse] = useState(
    initial?.isUniversityCourse ?? false
  );
  const [status, setStatus] = useState<"ACTIVE" | "ARCHIVED">(initial?.status ?? "ACTIVE");
  const [isActive, setIsActive] = useState(initial?.isActive ?? true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    const code = courseCode.trim().toUpperCase();
    const credit = Number(creditHours);
    const theory = Number(theoryCredits);
    const practical = Number(practicalCredits);
    const exam = examHours.trim() ? Number(examHours) : null;

    if (!code || !titleMs.trim()) {
      setError("Sila lengkapkan Kod Kursus dan Tajuk Kursus (BM).");
      return;
    }

    const duplicate = courses.some(
      (item) => item.courseCode.toUpperCase() === code && item.id !== initial?.id
    );
    if (duplicate) {
      setError(`Kod kursus ${code} telah wujud dalam rekod aktif.`);
      return;
    }

    if (Number.isNaN(credit) || credit <= 0) {
      setError("Jam kredit mesti lebih besar daripada 0.");
      return;
    }

    if (Number.isNaN(theory) || theory < 0 || Number.isNaN(practical) || practical < 0) {
      setError("Kredit teori dan praktikal tidak boleh negatif.");
      return;
    }

    try {
      await saveCourse(
        {
          courseCode: code,
          titleMs: titleMs.trim(),
          titleEn: titleEn.trim(),
          unitCode,
          programmeCode: programmeCode === "NONE" ? null : programmeCode,
          firstOfferedSessionCode:
            firstOfferedSessionCode === "NONE" ? null : firstOfferedSessionCode,
          creditHours: credit,
          theoryCredits: theory,
          practicalCredits: practical,
          courseClassification: courseClassification.trim(),
          examHours: exam,
          isUniversityCourse,
          senateReference: senateReference.trim(),
          status,
          isActive,
        },
        initial?.id
      );
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal menyimpan kursus.");
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[90vh] overflow-y-auto rounded-lg border border-border sm:max-w-xl">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            {initial ? "Sunting Kursus" : "Tambah Kursus"}
          </DialogTitle>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="course-code" className="text-xs font-medium">
                Kod Kursus
              </Label>
              <Input
                id="course-code"
                value={courseCode}
                onChange={(e) => setCourseCode(e.target.value)}
              />
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Unit Pemilik</Label>
              <Select
                value={unitCode}
                onValueChange={(value) => setUnitCode(value ?? "FSKM")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {units.map((u) => (
                    <SelectItem key={u.id} value={u.code}>
                      {u.code}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="course-title-ms" className="text-xs font-medium">
              Tajuk Kursus (BM)
            </Label>
            <Input
              id="course-title-ms"
              value={titleMs}
              onChange={(e) => setTitleMs(e.target.value)}
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="course-title-en" className="text-xs font-medium">
              Tajuk Kursus (EN)
            </Label>
            <Input
              id="course-title-en"
              value={titleEn}
              onChange={(e) => setTitleEn(e.target.value)}
            />
          </div>

          <div className="grid gap-3 sm:grid-cols-4">
            <div className="space-y-1.5">
              <Label htmlFor="course-credit" className="text-xs font-medium">
                Kredit
              </Label>
              <Input
                id="course-credit"
                type="number"
                min="0.5"
                step="0.5"
                value={creditHours}
                onChange={(e) => setCreditHours(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="course-theory" className="text-xs font-medium">
                Teori
              </Label>
              <Input
                id="course-theory"
                type="number"
                min="0"
                step="1"
                value={theoryCredits}
                onChange={(e) => setTheoryCredits(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="course-practical" className="text-xs font-medium">
                Praktikal
              </Label>
              <Input
                id="course-practical"
                type="number"
                min="0"
                step="1"
                value={practicalCredits}
                onChange={(e) => setPracticalCredits(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="course-exam" className="text-xs font-medium">
                Jam Peperiksaan
              </Label>
              <Input
                id="course-exam"
                type="number"
                min="0"
                step="0.5"
                value={examHours}
                onChange={(e) => setExamHours(e.target.value)}
              />
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Program Pemilik</Label>
              <Select
                value={programmeCode}
                onValueChange={(value) => setProgrammeCode(value ?? "NONE")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Umum / Universiti</SelectItem>
                  {programmes.map((p) => (
                    <SelectItem key={p.id} value={p.programCode}>
                      {p.programCode}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Sesi Mula Tawar</Label>
              <Select
                value={firstOfferedSessionCode}
                onValueChange={(value) => setFirstOfferedSessionCode(value ?? "NONE")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">—</SelectItem>
                  {sessions.map((s) => (
                    <SelectItem key={s.id} value={s.sessionCode}>
                      {s.sessionCode}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1.5">
              <Label htmlFor="course-class" className="text-xs font-medium">
                Taraf Kursus
              </Label>
              <Input
                id="course-class"
                value={courseClassification}
                onChange={(e) => setCourseClassification(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="course-senate" className="text-xs font-medium">
                Rujukan Senat
              </Label>
              <Input
                id="course-senate"
                placeholder="SENAT/2025/04-12"
                value={senateReference}
                onChange={(e) => setSenateReference(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Status Katalog</Label>
              <Select
                value={status}
                onValueChange={(value) =>
                  setStatus((value as "ACTIVE" | "ARCHIVED") ?? "ACTIVE")
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="ACTIVE">Aktif</SelectItem>
                  <SelectItem value="ARCHIVED">Arkib</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="grid gap-2 sm:grid-cols-2">
            <label className="flex items-center justify-between rounded-md border border-border bg-secondary/40 px-3 py-2 text-xs">
              <span className="font-medium text-foreground">Kursus Universiti</span>
              <Switch
                checked={isUniversityCourse}
                onCheckedChange={setIsUniversityCourse}
              />
            </label>
            <label className="flex items-center justify-between rounded-md border border-border bg-secondary/40 px-3 py-2 text-xs">
              <span className="font-medium text-foreground">Aktif Ditawarkan</span>
              <Switch checked={isActive} onCheckedChange={setIsActive} />
            </label>
          </div>

          {error ? (
            <Alert className="border-status-err-fg/30 bg-status-err-bg py-2">
              <AlertDescription className="text-xs text-status-err-fg">
                {error}
              </AlertDescription>
            </Alert>
          ) : null}

          <DialogFooter className="gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={() => onOpenChange(false)}
            >
              Batal
            </Button>
            <Button
              type="submit"
              size="sm"
              className="bg-primary text-primary-foreground hover:bg-primary-hover"
            >
              Simpan
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

interface ProgrammeFormDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initial?: ProgrammeRecord | null;
}

export function ProgrammeFormDialog({
  open,
  onOpenChange,
  initial,
}: ProgrammeFormDialogProps) {
  const { programmes, units, saveProgramme } = useMasterData();
  const [programCode, setProgramCode] = useState(initial?.programCode ?? "");
  const [nameMs, setNameMs] = useState(initial?.nameMs ?? "");
  const [nameEn, setNameEn] = useState(initial?.nameEn ?? "");
  const [unitCode, setUnitCode] = useState(initial?.unitCode ?? units[0]?.code ?? "FSKM");
  const [departmentUnitCode, setDepartmentUnitCode] = useState(
    initial?.departmentUnitCode ?? "NONE"
  );
  const [academicLevel, setAcademicLevel] = useState<ProgrammeRecord["academicLevel"]>(
    initial?.academicLevel ?? "Degree"
  );
  const [longSem, setLongSem] = useState(String(initial?.studyDurationLongSemesters ?? 6));
  const [shortSem, setShortSem] = useState(String(initial?.studyDurationShortSemesters ?? 0));
  const [years, setYears] = useState(String(initial?.studyDurationYears ?? 3));
  const [accreditationRef, setAccreditationRef] = useState(
    initial?.accreditationRef ?? ""
  );
  const [accreditationBody, setAccreditationBody] = useState(
    initial?.accreditationBody ?? "MQA"
  );
  const [accreditationLevel, setAccreditationLevel] = useState<AccreditationLevel>(
    initial?.accreditationLevel ?? "FULL"
  );
  const [validUntil, setValidUntil] = useState(initial?.validUntil ?? "2030-08-31");
  const [estimatedReauditDate, setEstimatedReauditDate] = useState(
    initial?.estimatedReauditDate ?? ""
  );
  const [isActive, setIsActive] = useState(initial?.isActive ?? true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    const code = programCode.trim().toUpperCase();
    if (!code || !nameMs.trim() || !accreditationRef.trim()) {
      setError("Sila lengkapkan Kod Program, Nama (BM), dan Rujukan Akreditasi.");
      return;
    }

    const duplicate = programmes.some(
      (item) => item.programCode.toUpperCase() === code && item.id !== initial?.id
    );
    if (duplicate) {
      setError(`Kod program ${code} telah wujud dalam rekod aktif.`);
      return;
    }

    try {
      await saveProgramme(
        {
          programCode: code,
          nameMs: nameMs.trim(),
          nameEn: nameEn.trim(),
          unitCode,
          departmentUnitCode: departmentUnitCode === "NONE" ? null : departmentUnitCode,
          academicLevel,
          studyDurationLongSemesters: longSem ? Number(longSem) : null,
          studyDurationShortSemesters: shortSem ? Number(shortSem) : null,
          studyDurationYears: years ? Number(years) : null,
          accreditationRef: accreditationRef.trim().toUpperCase(),
          accreditationBody: accreditationBody.trim().toUpperCase() || "MQA",
          accreditationLevel,
          validUntil,
          estimatedReauditDate,
          isActive,
        },
        initial?.id
      );
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal menyimpan program.");
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[90vh] overflow-y-auto rounded-lg border border-border sm:max-w-xl">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            {initial ? "Sunting Program & Akreditasi" : "Tambah Program & Akreditasi"}
          </DialogTitle>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="prog-code" className="text-xs font-medium">
                Kod Program
              </Label>
              <Input
                id="prog-code"
                value={programCode}
                onChange={(e) => setProgramCode(e.target.value)}
              />
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Tahap Pengajian</Label>
              <Select
                value={academicLevel}
                onValueChange={(value) =>
                  setAcademicLevel(
                    (value as ProgrammeRecord["academicLevel"]) ?? "Degree"
                  )
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Foundation">Asasi</SelectItem>
                  <SelectItem value="Degree">Sarjana Muda</SelectItem>
                  <SelectItem value="Master">Sarjana</SelectItem>
                  <SelectItem value="PhD">Doktor Falsafah</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="prog-name-ms" className="text-xs font-medium">
              Nama Program (BM)
            </Label>
            <Input
              id="prog-name-ms"
              value={nameMs}
              onChange={(e) => setNameMs(e.target.value)}
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="prog-name-en" className="text-xs font-medium">
              Nama Program (EN)
            </Label>
            <Input
              id="prog-name-en"
              value={nameEn}
              onChange={(e) => setNameEn(e.target.value)}
            />
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Fakulti / Pusat</Label>
              <Select
                value={unitCode}
                onValueChange={(value) => setUnitCode(value ?? "FSKM")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {units
                    .filter((u) => u.unitType !== "DEPT")
                    .map((u) => (
                      <SelectItem key={u.id} value={u.code}>
                        {u.code}
                      </SelectItem>
                    ))}
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Jabatan</Label>
              <Select
                value={departmentUnitCode}
                onValueChange={(value) => setDepartmentUnitCode(value ?? "NONE")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Tiada</SelectItem>
                  {units
                    .filter((u) => u.unitType === "DEPT")
                    .map((u) => (
                      <SelectItem key={u.id} value={u.code}>
                        {u.code} — {u.nameMs}
                      </SelectItem>
                    ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1.5">
              <Label htmlFor="prog-long" className="text-xs font-medium">
                Sem Panjang
              </Label>
              <Input
                id="prog-long"
                type="number"
                min="0"
                value={longSem}
                onChange={(e) => setLongSem(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="prog-short" className="text-xs font-medium">
                Sem Pendek
              </Label>
              <Input
                id="prog-short"
                type="number"
                min="0"
                value={shortSem}
                onChange={(e) => setShortSem(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="prog-years" className="text-xs font-medium">
                Tempoh (Tahun)
              </Label>
              <Input
                id="prog-years"
                type="number"
                min="0.5"
                step="0.5"
                value={years}
                onChange={(e) => setYears(e.target.value)}
              />
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1.5">
              <Label htmlFor="prog-body" className="text-xs font-medium">
                Badan Akreditasi
              </Label>
              <Input
                id="prog-body"
                value={accreditationBody}
                onChange={(e) => setAccreditationBody(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="prog-mqa-ref" className="text-xs font-medium">
                No. Rujukan
              </Label>
              <Input
                id="prog-mqa-ref"
                value={accreditationRef}
                onChange={(e) => setAccreditationRef(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Tahap Akreditasi</Label>
              <Select
                value={accreditationLevel}
                onValueChange={(value) =>
                  setAccreditationLevel((value as AccreditationLevel) ?? "FULL")
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="FULL">Penuh</SelectItem>
                  <SelectItem value="PROVISIONAL">Sementara</SelectItem>
                  <SelectItem value="SCREENING">Saringan</SelectItem>
                  <SelectItem value="DEVELOPMENT">Pembangunan</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="prog-valid" className="text-xs font-medium">
                Sah Sehingga
              </Label>
              <Input
                id="prog-valid"
                type="date"
                value={validUntil}
                onChange={(e) => setValidUntil(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="prog-reaudit" className="text-xs font-medium">
                Jangkaan Audit Semula
              </Label>
              <Input
                id="prog-reaudit"
                type="date"
                value={estimatedReauditDate}
                onChange={(e) => setEstimatedReauditDate(e.target.value)}
              />
            </div>
          </div>

          <label className="flex items-center justify-between rounded-md border border-border bg-secondary/40 px-3 py-2 text-xs">
            <span className="font-medium text-foreground">Status Aktif</span>
            <Switch checked={isActive} onCheckedChange={setIsActive} />
          </label>

          {error ? (
            <Alert className="border-status-err-fg/30 bg-status-err-bg py-2">
              <AlertDescription className="text-xs text-status-err-fg">
                {error}
              </AlertDescription>
            </Alert>
          ) : null}

          <DialogFooter className="gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={() => onOpenChange(false)}
            >
              Batal
            </Button>
            <Button
              type="submit"
              size="sm"
              className="bg-primary text-primary-foreground hover:bg-primary-hover"
            >
              Simpan
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}
