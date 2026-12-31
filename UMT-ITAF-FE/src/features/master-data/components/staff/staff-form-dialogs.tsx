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
import { Textarea } from "@/components/ui/textarea";
import { useMasterData } from "../../hooks/master-data-provider";
import type { AcademicUnitRecord, StaffProfileRecord } from "../../types";

interface StaffFormDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initial?: StaffProfileRecord | null;
}

export function StaffFormDialog({
  open,
  onOpenChange,
  initial,
}: StaffFormDialogProps) {
  const { staff, units, programmes, saveStaff } = useMasterData();
  const [staffNum, setStaffNum] = useState(initial?.staffNum ?? "");
  const [icNum, setIcNum] = useState(initial?.icNum ?? "");
  const [fullName, setFullName] = useState(initial?.fullName ?? "");
  const [email, setEmail] = useState(initial?.email ?? "");
  const [phoneNum, setPhoneNum] = useState(initial?.phoneNum ?? "");
  const [unitCode, setUnitCode] = useState(initial?.unitCode ?? units[0]?.code ?? "FSKM");
  const [programmeCode, setProgrammeCode] = useState(initial?.programmeCode ?? "NONE");
  const [employmentType, setEmploymentType] = useState<"FULL_TIME" | "PART_TIME">(
    initial?.employmentType ?? "FULL_TIME"
  );
  const [academicPosition, setAcademicPosition] = useState(
    initial?.academicPosition ?? "Pensyarah"
  );
  const [adminPosition, setAdminPosition] = useState(initial?.adminPosition ?? "Tiada");
  const [expertiseArea, setExpertiseArea] = useState(initial?.expertiseArea ?? "");
  const [serviceStartDate, setServiceStartDate] = useState(initial?.serviceStartDate ?? "");
  const [retirementDate, setRetirementDate] = useState(initial?.retirementDate ?? "");
  const [baselineHours, setBaselineHours] = useState(
    String(initial?.baselineTeachingHours ?? 12)
  );
  const [isActive, setIsActive] = useState(initial?.isActive ?? true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    const code = staffNum.trim().toUpperCase();
    const normalizedIc = icNum.trim();
    const hours = Number(baselineHours);

    if (!code || !fullName.trim() || !email.trim()) {
      setError("Sila lengkapkan No. Staf, Nama Penuh, dan E-mel.");
      return;
    }

    const dupStaff = staff.some(
      (item) => item.staffNum.toUpperCase() === code && item.id !== initial?.id
    );
    if (dupStaff) {
      setError(`No. Staf ${code} telah wujud dalam rekod aktif.`);
      return;
    }

    if (normalizedIc) {
      const dupIc = staff.some(
        (item) => item.icNum === normalizedIc && item.id !== initial?.id
      );
      if (dupIc) {
        setError(`No. KP ${normalizedIc} telah didaftarkan bagi staf lain.`);
        return;
      }
    }

    if (Number.isNaN(hours) || hours < 0) {
      setError("Jam asas mengajar tidak boleh negatif.");
      return;
    }

    try {
      await saveStaff(
        {
          staffNum: code,
          icNum: normalizedIc,
          fullName: fullName.trim(),
          email: email.trim(),
          phoneNum: phoneNum.trim(),
          unitCode,
          programmeCode: programmeCode === "NONE" ? null : programmeCode,
          employmentType,
          academicPosition: academicPosition.trim() || "Pensyarah",
          adminPosition: adminPosition.trim() || "Tiada",
          expertiseArea: expertiseArea.trim(),
          serviceStartDate,
          retirementDate,
          baselineTeachingHours: hours,
          isActive,
        },
        initial?.id
      );
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal menyimpan profil staf.");
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[90vh] overflow-y-auto rounded-lg border border-border sm:max-w-xl">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            {initial ? "Sunting Profil Staf" : "Tambah Profil Staf"}
          </DialogTitle>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="staff-no" className="text-xs font-medium">
                No. Staf
              </Label>
              <Input
                id="staff-no"
                placeholder="Contoh: STF-1401"
                value={staffNum}
                onChange={(e) => setStaffNum(e.target.value)}
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="staff-ic" className="text-xs font-medium">
                No. KP (Kunci Segerak MyNemo)
              </Label>
              <Input
                id="staff-ic"
                placeholder="Contoh: 000000-11-0009"
                value={icNum}
                onChange={(e) => setIcNum(e.target.value)}
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="staff-name" className="text-xs font-medium">
              Nama Penuh
            </Label>
            <Input
              id="staff-name"
              placeholder="Contoh: Dr. Farah Liyana"
              value={fullName}
              onChange={(e) => setFullName(e.target.value)}
            />
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="staff-email" className="text-xs font-medium">
                E-mel Rasmi
              </Label>
              <Input
                id="staff-email"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="staff-phone" className="text-xs font-medium">
                No. Telefon
              </Label>
              <Input
                id="staff-phone"
                placeholder="010-0000000"
                value={phoneNum}
                onChange={(e) => setPhoneNum(e.target.value)}
              />
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Unit / PTJ</Label>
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
                      {u.code} — {u.nameMs}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Program Utama</Label>
              <Select
                value={programmeCode}
                onValueChange={(value) => setProgrammeCode(value ?? "NONE")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Tiada</SelectItem>
                  {programmes.map((p) => (
                    <SelectItem key={p.id} value={p.programCode}>
                      {p.programCode}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Jenis Lantikan</Label>
              <Select
                value={employmentType}
                onValueChange={(value) =>
                  setEmploymentType((value as "FULL_TIME" | "PART_TIME") ?? "FULL_TIME")
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="FULL_TIME">Sepenuh Masa</SelectItem>
                  <SelectItem value="PART_TIME">Sambilan</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="staff-pos" className="text-xs font-medium">
                Jawatan Akademik
              </Label>
              <Input
                id="staff-pos"
                value={academicPosition}
                onChange={(e) => setAcademicPosition(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="staff-admin" className="text-xs font-medium">
                Jawatan Pentadbiran
              </Label>
              <Input
                id="staff-admin"
                value={adminPosition}
                onChange={(e) => setAdminPosition(e.target.value)}
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="staff-expertise" className="text-xs font-medium">
              Bidang Kepakaran
            </Label>
            <Input
              id="staff-expertise"
              placeholder="Contoh: Kejuruteraan Perisian & Sistem Maklumat"
              value={expertiseArea}
              onChange={(e) => setExpertiseArea(e.target.value)}
            />
          </div>

          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1.5">
              <Label htmlFor="staff-start" className="text-xs font-medium">
                Mula Berkhidmat
              </Label>
              <Input
                id="staff-start"
                type="date"
                value={serviceStartDate}
                onChange={(e) => setServiceStartDate(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="staff-retire" className="text-xs font-medium">
                Tarikh Bersara
              </Label>
              <Input
                id="staff-retire"
                type="date"
                value={retirementDate}
                onChange={(e) => setRetirementDate(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="staff-hours" className="text-xs font-medium">
                Jam Asas / Minggu
              </Label>
              <Input
                id="staff-hours"
                type="number"
                min="0"
                step="0.5"
                value={baselineHours}
                onChange={(e) => setBaselineHours(e.target.value)}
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

interface UnitFormDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initial?: AcademicUnitRecord | null;
}

export function UnitFormDialog({
  open,
  onOpenChange,
  initial,
}: UnitFormDialogProps) {
  const { units, saveUnit } = useMasterData();
  const [code, setCode] = useState(initial?.code ?? "");
  const [nameMs, setNameMs] = useState(initial?.nameMs ?? "");
  const [nameEn, setNameEn] = useState(initial?.nameEn ?? "");
  const [description, setDescription] = useState(initial?.description ?? "");
  const [unitType, setUnitType] = useState<"FACULTY" | "CENTRE" | "ADMIN" | "DEPT">(
    initial?.unitType ?? "FACULTY"
  );
  const [parentUnitCode, setParentUnitCode] = useState(initial?.parentUnitCode ?? "NONE");
  const [isActive, setIsActive] = useState(initial?.isActive ?? true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    const normalizedCode = code.trim().toUpperCase();
    if (!normalizedCode || !nameMs.trim()) {
      setError("Sila lengkapkan Kod Unit dan Nama (BM).");
      return;
    }

    const duplicate = units.some(
      (item) => item.code.toUpperCase() === normalizedCode && item.id !== initial?.id
    );
    if (duplicate) {
      setError(`Kod unit ${normalizedCode} telah wujud dalam rekod aktif.`);
      return;
    }

    try {
      await saveUnit(
        {
          code: normalizedCode,
          nameMs: nameMs.trim(),
          nameEn: nameEn.trim(),
          description: description.trim(),
          unitType,
          parentUnitCode: parentUnitCode === "NONE" ? null : parentUnitCode,
          isActive,
        },
        initial?.id
      );
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal menyimpan unit.");
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="rounded-lg border border-border sm:max-w-lg">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            {initial ? "Sunting Unit / PTJ" : "Tambah Unit / PTJ"}
          </DialogTitle>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="unit-code" className="text-xs font-medium">
                Kod Unit
              </Label>
              <Input
                id="unit-code"
                placeholder="Contoh: FTKK"
                value={code}
                onChange={(e) => setCode(e.target.value)}
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Jenis Unit</Label>
              <Select
                value={unitType}
                onValueChange={(value) =>
                  setUnitType(
                    (value as "FACULTY" | "CENTRE" | "ADMIN" | "DEPT") ?? "FACULTY"
                  )
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="FACULTY">Fakulti</SelectItem>
                  <SelectItem value="CENTRE">Pusat Akademik</SelectItem>
                  <SelectItem value="ADMIN">Pejabat Pentadbiran</SelectItem>
                  <SelectItem value="DEPT">Jabatan</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="unit-name-ms" className="text-xs font-medium">
              Nama Rasmi (Bahasa Melayu)
            </Label>
            <Input
              id="unit-name-ms"
              value={nameMs}
              onChange={(e) => setNameMs(e.target.value)}
            />
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="unit-name-en" className="text-xs font-medium">
                Nama (Bahasa Inggeris)
              </Label>
              <Input
                id="unit-name-en"
                value={nameEn}
                onChange={(e) => setNameEn(e.target.value)}
              />
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Unit Induk (Jika Jabatan)</Label>
              <Select
                value={parentUnitCode}
                onValueChange={(value) => setParentUnitCode(value ?? "NONE")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Tiada</SelectItem>
                  {units
                    .filter((u) => u.unitType !== "DEPT" && u.id !== initial?.id)
                    .map((u) => (
                      <SelectItem key={u.id} value={u.code}>
                        {u.code}
                      </SelectItem>
                    ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="unit-desc" className="text-xs font-medium">
              Penerangan
            </Label>
            <Textarea
              id="unit-desc"
              rows={2}
              value={description}
              onChange={(e) => setDescription(e.target.value)}
            />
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
