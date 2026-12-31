"use client";

import { useEffect, useState } from "react";
import { Pencil, Plus, Search, Trash2 } from "lucide-react";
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
import { Switch } from "@/components/ui/switch";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { ApiError } from "@/lib/api-client";
import {
  deleteReferenceOption,
  fetchReferenceOptions,
  saveReferenceOption,
} from "../../services/admin-api";
import type { PaginationMeta, ReferenceOptionItem } from "../../types";

const CATEGORIES = [
  "ALL",
  "ROOM_TYPE",
  "ACCREDITATION_BODY",
  "ACCREDITATION_LEVEL",
  "COURSE_CLASSIFICATION",
  "ACADEMIC_LEVEL",
];

export function ReferenceDataTab() {
  const [rows, setRows] = useState<ReferenceOptionItem[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>({
    currentPage: 1,
    lastPage: 1,
    perPage: 10,
    total: 0,
    from: null,
    to: null,
  });
  const [category, setCategory] = useState("ALL");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);
  const [reloadTick, setReloadTick] = useState(0);
  const [error, setError] = useState<string | null>(null);

  const [dialogOpen, setDialogOpen] = useState(false);
  const [editing, setEditing] = useState<ReferenceOptionItem | null>(null);
  const [formCategory, setFormCategory] = useState("ROOM_TYPE");
  const [formCode, setFormCode] = useState("");
  const [formLabel, setFormLabel] = useState("");
  const [formOrder, setFormOrder] = useState("0");

  useEffect(() => {
    let active = true;

    fetchReferenceOptions({
      page,
      perPage: pageSize,
      categoryCode: category,
      search,
    })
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
            : "Gagal memuatkan data rujukan."
        );
      });

    return () => {
      active = false;
    };
  }, [page, pageSize, category, search, reloadTick]);

  const refresh = () => setReloadTick((prev) => prev + 1);

  const openCreate = () => {
    setEditing(null);
    setFormCategory(category === "ALL" ? "ROOM_TYPE" : category);
    setFormCode("");
    setFormLabel("");
    setFormOrder("0");
    setDialogOpen(true);
  };

  const openEdit = (item: ReferenceOptionItem) => {
    setEditing(item);
    setFormCategory(item.categoryCode);
    setFormCode(item.code);
    setFormLabel(item.labelBm);
    setFormOrder(String(item.sortOrder));
    setDialogOpen(true);
  };

  const handleSave = async () => {
    try {
      await saveReferenceOption(
        {
          categoryCode: formCategory,
          code: formCode,
          labelBm: formLabel,
          sortOrder: Number(formOrder) || 0,
          isActive: editing ? editing.isActive : true,
        },
        editing?.id
      );
      setDialogOpen(false);
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal menyimpan data rujukan."
      );
    }
  };

  const handleToggle = async (item: ReferenceOptionItem) => {
    try {
      await saveReferenceOption(
        {
          categoryCode: item.categoryCode,
          code: item.code,
          labelBm: item.labelBm,
          sortOrder: item.sortOrder,
          isActive: !item.isActive,
        },
        item.id
      );
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal mengemas kini status."
      );
    }
  };

  const handleDelete = async (item: ReferenceOptionItem) => {
    try {
      await deleteReferenceOption(item.id);
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal memadam pilihan."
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
                placeholder="Cari kod atau label..."
                className="h-8 pl-8 text-xs"
              />
            </div>

            <Select
              value={category}
              onValueChange={(value) => {
                setCategory(value ?? "ALL");
                setPage(1);
              }}
            >
              <SelectTrigger size="sm" className="w-52 bg-background text-xs">
                <SelectValue>
                  {category === "ALL" ? "Semua Kategori" : category}
                </SelectValue>
              </SelectTrigger>
              <SelectContent>
                {CATEGORIES.map((cat) => (
                  <SelectItem key={cat} value={cat}>
                    {cat === "ALL" ? "Semua Kategori" : cat}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <Button
            type="button"
            size="sm"
            onClick={openCreate}
            className="h-8 bg-primary text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
          >
            <Plus className="size-3.5" />
            <span>Tambah Pilihan</span>
          </Button>
        </div>

        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Kategori
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Kod
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Label Paparan (BM)
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Susunan
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Aktif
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
                    colSpan={6}
                    className="py-10 text-center text-sm text-muted-foreground"
                  >
                    Tiada data rujukan ditemui.
                  </TableCell>
                </TableRow>
              ) : (
                rows.map((item) => (
                  <TableRow key={item.id} className="hover:bg-primary-tint/40">
                    <TableCell className="px-4 py-3 text-[12px] text-muted-foreground">
                      {item.categoryCode}
                    </TableCell>
                    <TableCell className="px-4 py-3 text-[12.5px] font-semibold text-primary tabular">
                      {item.code}
                    </TableCell>
                    <TableCell className="px-4 py-3 text-[12.5px] text-foreground">
                      {item.labelBm}
                    </TableCell>
                    <TableCell className="px-4 py-3 text-[12.5px] tabular">
                      {item.sortOrder}
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      <Switch
                        size="sm"
                        checked={item.isActive}
                        onCheckedChange={() => void handleToggle(item)}
                      />
                    </TableCell>
                    <TableCell className="px-4 py-3 text-right">
                      <div className="flex justify-end gap-1">
                        <Button
                          type="button"
                          variant="outline"
                          size="sm"
                          className="h-7 w-7 p-0"
                          onClick={() => openEdit(item)}
                          aria-label={`Sunting ${item.code}`}
                        >
                          <Pencil className="size-3.5" />
                        </Button>
                        <Button
                          type="button"
                          variant="outline"
                          size="sm"
                          className="h-7 w-7 p-0 text-destructive hover:bg-status-err-bg"
                          onClick={() => void handleDelete(item)}
                          aria-label={`Padam ${item.code}`}
                        >
                          <Trash2 className="size-3.5" />
                        </Button>
                      </div>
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
              {editing ? "Sunting Pilihan Rujukan" : "Tambah Pilihan Rujukan"}
            </DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div className="space-y-1.5">
              <Label className="text-xs">Kategori</Label>
              <Input
                value={formCategory}
                onChange={(e) => setFormCategory(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Kod</Label>
              <Input
                value={formCode}
                onChange={(e) => setFormCode(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Label Paparan (BM)</Label>
              <Input
                value={formLabel}
                onChange={(e) => setFormLabel(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Susunan</Label>
              <Input
                type="number"
                min={0}
                value={formOrder}
                onChange={(e) => setFormOrder(e.target.value)}
                className="h-8 text-xs tabular"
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
              disabled={!formCategory.trim() || !formCode.trim() || !formLabel.trim()}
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
