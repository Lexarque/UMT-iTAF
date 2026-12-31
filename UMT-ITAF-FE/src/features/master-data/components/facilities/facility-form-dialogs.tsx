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
import type { BuildingRecord, RoomRecord } from "../../types";

interface RoomFormDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initial?: RoomRecord | null;
}

export function RoomFormDialog({
  open,
  onOpenChange,
  initial,
}: RoomFormDialogProps) {
  const { rooms, buildings, saveRoom } = useMasterData();
  const [roomCode, setRoomCode] = useState(initial?.roomCode ?? "");
  const [roomName, setRoomName] = useState(initial?.roomName ?? "");
  const [buildingCode, setBuildingCode] = useState(
    initial?.buildingCode ?? buildings[0]?.code ?? "BLOK-FSKM"
  );
  const [ownerUnitCode, setOwnerUnitCode] = useState<"PPH" | "PPPL">(
    initial?.ownerUnitCode ?? "PPH"
  );
  const [roomType, setRoomType] = useState<RoomRecord["roomType"]>(
    initial?.roomType ?? "LECTURE_HALL"
  );
  const [capacity, setCapacity] = useState(String(initial?.capacity ?? 40));
  const [isActive, setIsActive] = useState(initial?.isActive ?? true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    const code = roomCode.trim().toUpperCase();
    const cap = Number(capacity);

    if (!code || !roomName.trim()) {
      setError("Sila lengkapkan Kod Bilik dan Nama Bilik.");
      return;
    }

    const duplicate = rooms.some(
      (item) => item.roomCode.toUpperCase() === code && item.id !== initial?.id
    );
    if (duplicate) {
      setError(`Kod bilik ${code} telah wujud dalam rekod aktif.`);
      return;
    }

    if (!Number.isInteger(cap) || cap <= 0) {
      setError("Kapasiti tempat duduk mesti integer positif (> 0) (FR-MD-03).");
      return;
    }

    try {
      await saveRoom(
        {
          roomCode: code,
          roomName: roomName.trim(),
          buildingCode,
          ownerUnitCode,
          roomType,
          capacity: cap,
          isActive,
        },
        initial?.id
      );
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal menyimpan bilik.");
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="rounded-lg border border-border sm:max-w-lg">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            {initial ? "Sunting Bilik" : "Tambah Bilik"}
          </DialogTitle>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="room-code" className="text-xs font-medium">
                Kod Bilik
              </Label>
              <Input
                id="room-code"
                placeholder="Contoh: DKG-2"
                value={roomCode}
                onChange={(e) => setRoomCode(e.target.value)}
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="room-capacity" className="text-xs font-medium">
                Kapasiti Tempat Duduk
              </Label>
              <Input
                id="room-capacity"
                type="number"
                min="1"
                step="1"
                value={capacity}
                onChange={(e) => setCapacity(e.target.value)}
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="room-name" className="text-xs font-medium">
              Nama Bilik / Makmal
            </Label>
            <Input
              id="room-name"
              placeholder="Contoh: Dewan Kuliah Gunasama 2"
              value={roomName}
              onChange={(e) => setRoomName(e.target.value)}
            />
          </div>

          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Bangunan</Label>
              <Select
                value={buildingCode}
                onValueChange={(value) => setBuildingCode(value ?? "BLOK-FSKM")}
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {buildings.map((b) => (
                    <SelectItem key={b.id} value={b.code}>
                      {b.code}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Jenis Bilik</Label>
              <Select
                value={roomType}
                onValueChange={(value) =>
                  setRoomType((value as RoomRecord["roomType"]) ?? "LECTURE_HALL")
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="LECTURE_HALL">Dewan Kuliah</SelectItem>
                  <SelectItem value="LAB">Makmal</SelectItem>
                  <SelectItem value="TUTORIAL">Bilik Tutorial</SelectItem>
                  <SelectItem value="SEMINAR">Bilik Seminar</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-1.5">
              <Label className="text-xs font-medium">Unit Penjaga</Label>
              <Select
                value={ownerUnitCode}
                onValueChange={(value) =>
                  setOwnerUnitCode((value as "PPH" | "PPPL") ?? "PPH")
                }
              >
                <SelectTrigger className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="PPH">PPH</SelectItem>
                  <SelectItem value="PPPL">PPPL</SelectItem>
                </SelectContent>
              </Select>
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

interface BuildingFormDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initial?: BuildingRecord | null;
}

export function BuildingFormDialog({
  open,
  onOpenChange,
  initial,
}: BuildingFormDialogProps) {
  const { buildings, saveBuilding } = useMasterData();
  const [code, setCode] = useState(initial?.code ?? "");
  const [name, setName] = useState(initial?.name ?? "");
  const [ownerUnitCode, setOwnerUnitCode] = useState<"PPH" | "PPPL">(
    initial?.ownerUnitCode ?? "PPH"
  );
  const [isActive, setIsActive] = useState(initial?.isActive ?? true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    const normalized = code.trim().toUpperCase();
    if (!normalized || !name.trim()) {
      setError("Sila lengkapkan Kod Bangunan dan Nama Bangunan.");
      return;
    }

    const duplicate = buildings.some(
      (item) => item.code.toUpperCase() === normalized && item.id !== initial?.id
    );
    if (duplicate) {
      setError(`Kod bangunan ${normalized} telah wujud dalam rekod aktif.`);
      return;
    }

    try {
      await saveBuilding(
        {
          code: normalized,
          name: name.trim(),
          ownerUnitCode,
          isActive,
        },
        initial?.id
      );
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal menyimpan bangunan.");
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="rounded-lg border border-border sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            {initial ? "Sunting Bangunan" : "Tambah Bangunan"}
          </DialogTitle>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="bld-code" className="text-xs font-medium">
              Kod Bangunan
            </Label>
            <Input
              id="bld-code"
              placeholder="Contoh: BLOK-FSSM"
              value={code}
              onChange={(e) => setCode(e.target.value)}
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="bld-name" className="text-xs font-medium">
              Nama Bangunan
            </Label>
            <Input
              id="bld-name"
              placeholder="Contoh: Blok FSSM"
              value={name}
              onChange={(e) => setName(e.target.value)}
            />
          </div>

          <div className="space-y-1.5">
            <Label className="text-xs font-medium">Unit Penjaga</Label>
            <Select
              value={ownerUnitCode}
              onValueChange={(value) =>
                setOwnerUnitCode((value as "PPH" | "PPPL") ?? "PPH")
              }
            >
              <SelectTrigger className="w-full">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="PPH">PPH</SelectItem>
                <SelectItem value="PPPL">PPPL</SelectItem>
              </SelectContent>
            </Select>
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
