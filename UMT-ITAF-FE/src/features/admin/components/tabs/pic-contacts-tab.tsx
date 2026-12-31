"use client";

import { useEffect, useState } from "react";
import { Pencil, Plus, Search } from "lucide-react";
import { Pagination } from "@/components/shared";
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
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { ApiError } from "@/lib/api-client";
import { fetchPicContacts, savePicContact } from "../../services/admin-api";
import type {
  AdminLookupOptions,
  PaginationMeta,
  PicContactRow,
} from "../../types";

interface PicContactsTabProps {
  lookupOptions: AdminLookupOptions;
}

export function PicContactsTab({ lookupOptions }: PicContactsTabProps) {
  const [rows, setRows] = useState<PicContactRow[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>({
    currentPage: 1,
    lastPage: 1,
    perPage: 10,
    total: 0,
    from: null,
    to: null,
  });
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);
  const [reloadTick, setReloadTick] = useState(0);
  const [error, setError] = useState<string | null>(null);

  const [dialogOpen, setDialogOpen] = useState(false);
  const [unitId, setUnitId] = useState("");
  const [staffId, setStaffId] = useState("NONE");
  const [sigName, setSigName] = useState("");
  const [sigPos, setSigPos] = useState("");

  useEffect(() => {
    let active = true;

    fetchPicContacts({ page, perPage: pageSize, search })
      .then((res) => {
        if (!active) return;
        setRows(res.data);
        setMeta(res.meta);
        setError(null);
      })
      .catch((err) => {
        if (!active) return;
        setError(
          err instanceof ApiError
            ? err.message
            : "Gagal memuatkan senarai PIC unit."
        );
      });

    return () => {
      active = false;
    };
  }, [page, pageSize, search, reloadTick]);

  const openCreate = () => {
    setUnitId("");
    setStaffId("NONE");
    setSigName("");
    setSigPos("");
    setDialogOpen(true);
  };

  const openEdit = (row: PicContactRow) => {
    setUnitId(String(row.unitId));
    setStaffId(row.staffProfileId ? String(row.staffProfileId) : "NONE");
    setSigName(row.letterSignatoryName ?? "");
    setSigPos(row.letterSignatoryPosition ?? "");
    setDialogOpen(true);
  };

  const handleSave = async () => {
    if (!unitId) return;
    try {
      await savePicContact({
        unitId: Number(unitId),
        staffProfileId: staffId === "NONE" ? null : Number(staffId),
        letterSignatoryName: sigName,
        letterSignatoryPosition: sigPos,
        isActive: true,
      });
      setDialogOpen(false);
      setReloadTick((prev) => prev + 1);
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal menyimpan PIC unit."
      );
    }
  };

  return (
    <div className="space-y-3">
      {error ? (
        <div className="rounded-md border border-status-err-fg/20 bg-status-err-bg px-3.5 py-2 text-xs text-status-err-fg">
          {error}
        </div>
      ) : null}

      <div className="rounded-md border border-border bg-background">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-4">
          <div className="relative w-full sm:max-w-xs">
            <Search className="pointer-events-none absolute top-2 left-2.5 size-4 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
              placeholder="Cari kod unit atau penandatangan..."
              className="h-8 pl-8 text-xs"
            />
          </div>

          <Button
            type="button"
            size="sm"
            onClick={openCreate}
            className="h-8 bg-primary text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
          >
            <Plus className="size-3.5" />
            <span>Tetapkan PIC Unit</span>
          </Button>
        </div>

        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Unit / PTJ
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  PIC Unit
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Penandatangan Surat
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Status
                </TableHead>
                <TableHead className="px-4 text-right text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Tindakan
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell
                    colSpan={5}
                    className="py-10 text-center text-sm text-muted-foreground"
                  >
                    Tiada rekod PIC ditetapkan.
                  </TableCell>
                </TableRow>
              ) : (
                rows.map((row) => (
                  <TableRow key={row.id} className="hover:bg-primary-tint/40">
                    <TableCell className="px-4 py-3 text-[12.5px]">
                      <span className="font-semibold text-primary tabular">
                        {row.unitCode}
                      </span>
                      <span className="block text-[11px] text-muted-foreground">
                        {row.unitNameMs}
                      </span>
                    </TableCell>
                    <TableCell className="px-4 py-3 text-[12.5px]">
                      {row.staffName ? (
                        <>
                          <span className="font-medium text-foreground">
                            {row.staffName}
                          </span>
                          <span className="block text-[11px] text-muted-foreground tabular">
                            {row.staffNum}
                          </span>
                        </>
                      ) : (
                        <span className="text-muted-foreground">—</span>
                      )}
                    </TableCell>
                    <TableCell className="px-4 py-3 text-[12.5px]">
                      <span className="font-medium text-foreground">
                        {row.letterSignatoryName || "—"}
                      </span>
                      <span className="block text-[11px] text-muted-foreground">
                        {row.letterSignatoryPosition || ""}
                      </span>
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      <span className="inline-flex rounded-md bg-status-ok-bg px-2 py-0.5 text-[11px] font-semibold text-status-ok-fg">
                        {row.isActive ? "Aktif" : "Tidak Aktif"}
                      </span>
                    </TableCell>
                    <TableCell className="px-4 py-3 text-right">
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="h-7 w-7 p-0"
                        onClick={() => openEdit(row)}
                        aria-label={`Sunting PIC ${row.unitCode}`}
                      >
                        <Pencil className="size-3.5" />
                      </Button>
                    </TableCell>
                  </TableRow>
                ))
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
        />
      </div>

      <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle className="text-base font-semibold text-primary">
              Tetapkan PIC & Penandatangan Unit
            </DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div className="space-y-1.5">
              <Label className="text-xs">Unit / PTJ</Label>
              <Select value={unitId} onValueChange={(v) => setUnitId(v ?? "")}>
                <SelectTrigger className="w-full text-xs">
                  <SelectValue placeholder="Pilih unit" />
                </SelectTrigger>
                <SelectContent>
                  {lookupOptions.units.map((u) => (
                    <SelectItem key={u.id} value={String(u.id)}>
                      {u.code} — {u.nameMs}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Pegawai PIC</Label>
              <Select
                value={staffId}
                onValueChange={(v) => setStaffId(v ?? "NONE")}
              >
                <SelectTrigger className="w-full text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Tiada</SelectItem>
                  {lookupOptions.staff.map((s) => (
                    <SelectItem key={s.id} value={String(s.id)}>
                      {s.fullName} ({s.staffNum})
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Nama Penandatangan Surat</Label>
              <Input
                value={sigName}
                onChange={(e) => setSigName(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Jawatan Penandatangan</Label>
              <Input
                value={sigPos}
                onChange={(e) => setSigPos(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
          </div>
          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={() => setDialogOpen(false)}
            >
              Batal
            </Button>
            <Button
              type="button"
              size="sm"
              className="bg-primary text-primary-foreground hover:bg-primary-hover"
              disabled={!unitId}
              onClick={() => void handleSave()}
            >
              Simpan
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
