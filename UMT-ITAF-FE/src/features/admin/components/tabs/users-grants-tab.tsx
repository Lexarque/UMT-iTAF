"use client";

import { useEffect, useState } from "react";
import { Plus, Search, ShieldPlus, X } from "lucide-react";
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
  assignUserRole,
  fetchAdminUsers,
  grantUserExtraPermission,
  removeUserRoleAssignment,
  revokeUserExtraPermission,
  updateUserActiveStatus,
} from "../../services/admin-api";
import type {
  AdminLookupOptions,
  AdminUserRow,
  PaginationMeta,
  RbacMatrixData,
} from "../../types";

interface UsersGrantsTabProps {
  matrixData: RbacMatrixData;
  lookupOptions: AdminLookupOptions;
}

export function UsersGrantsTab({
  matrixData,
  lookupOptions,
}: UsersGrantsTabProps) {
  const [rows, setRows] = useState<AdminUserRow[]>([]);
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

  const [roleDialogUser, setRoleDialogUser] = useState<AdminUserRow | null>(
    null
  );
  const [selectedRoleId, setSelectedRoleId] = useState<string>("");
  const [selectedRoleUnitId, setSelectedRoleUnitId] = useState<string>("NONE");

  const [grantDialogUser, setGrantDialogUser] = useState<AdminUserRow | null>(
    null
  );
  const [selectedPermissionId, setSelectedPermissionId] = useState<string>("");
  const [selectedGrantUnitId, setSelectedGrantUnitId] =
    useState<string>("NONE");
  const [expiresAt, setExpiresAt] = useState<string>("");

  useEffect(() => {
    let active = true;

    fetchAdminUsers({ page, perPage: pageSize, search })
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
            : "Gagal memuatkan senarai pengguna."
        );
      });

    return () => {
      active = false;
    };
  }, [page, pageSize, search, reloadTick]);

  const refresh = () => setReloadTick((prev) => prev + 1);

  const handleToggleActive = async (user: AdminUserRow) => {
    try {
      await updateUserActiveStatus(user.id, !user.isActive);
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal mengemas kini status."
      );
    }
  };

  const handleAssignRole = async () => {
    if (!roleDialogUser || !selectedRoleId) return;
    try {
      await assignUserRole({
        userId: roleDialogUser.id,
        roleId: Number(selectedRoleId),
        unitId:
          selectedRoleUnitId === "NONE" ? null : Number(selectedRoleUnitId),
      });
      setRoleDialogUser(null);
      setSelectedRoleId("");
      setSelectedRoleUnitId("NONE");
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal menetapkan peranan."
      );
    }
  };

  const handleGrantExtra = async () => {
    if (!grantDialogUser || !selectedPermissionId) return;
    try {
      await grantUserExtraPermission({
        userId: grantDialogUser.id,
        permissionId: Number(selectedPermissionId),
        unitId:
          selectedGrantUnitId === "NONE" ? null : Number(selectedGrantUnitId),
        expiresAt: expiresAt || null,
      });
      setGrantDialogUser(null);
      setSelectedPermissionId("");
      setSelectedGrantUnitId("NONE");
      setExpiresAt("");
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError
          ? err.message
          : "Gagal memberikan kebenaran tambahan."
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
              placeholder="Cari nama, e-mel, no. staf..."
              className="h-8 pl-8 text-xs"
            />
          </div>
          <span className="text-[11.5px] text-muted-foreground">
            Peranan lalai + kebenaran tambahan per-pengguna (FR-AD-01)
          </span>
        </div>

        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Pengguna
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Peranan
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Kebenaran Tambahan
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
                    colSpan={5}
                    className="py-10 text-center text-sm text-muted-foreground"
                  >
                    Tiada pengguna ditemui.
                  </TableCell>
                </TableRow>
              ) : (
                rows.map((user) => (
                  <TableRow key={user.id} className="hover:bg-primary-tint/40">
                    <TableCell className="px-4 py-3 text-[12.5px]">
                      <span className="font-semibold text-foreground">
                        {user.name}
                      </span>
                      <span className="block text-[11px] text-muted-foreground">
                        {user.email}
                        {user.staffNum ? ` · ${user.staffNum}` : ""}
                      </span>
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      <div className="flex flex-wrap gap-1.5">
                        {user.roles.map((r) => (
                          <span
                            key={r.id}
                            className="inline-flex items-center gap-1 rounded-md bg-primary-tint px-2 py-0.5 text-[11px] font-semibold text-primary"
                          >
                            <span>
                              {r.roleCode}
                              {r.unitCode ? ` (${r.unitCode})` : ""}
                            </span>
                            <button
                              type="button"
                              onClick={() =>
                                void removeUserRoleAssignment(r.id).then(
                                  refresh
                                )
                              }
                              aria-label={`Buang peranan ${r.roleCode}`}
                              className="text-primary/60 hover:text-destructive"
                            >
                              <X className="size-3" />
                            </button>
                          </span>
                        ))}
                      </div>
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      {user.extraPermissions.length === 0 ? (
                        <span className="text-[11.5px] text-muted-foreground">
                          —
                        </span>
                      ) : (
                        <div className="flex flex-wrap gap-1.5">
                          {user.extraPermissions.map((ep) => (
                            <span
                              key={ep.id}
                              className="inline-flex items-center gap-1 rounded-md bg-teal-tint px-2 py-0.5 text-[11px] font-semibold text-teal"
                            >
                              <span>
                                {ep.permissionCode}
                                {ep.unitCode ? ` · ${ep.unitCode}` : ""}
                                {ep.expiresAt ? ` (hingga ${ep.expiresAt})` : ""}
                              </span>
                              <button
                                type="button"
                                onClick={() =>
                                  void revokeUserExtraPermission(ep.id).then(
                                    refresh
                                  )
                                }
                                aria-label={`Batalkan ${ep.permissionCode}`}
                                className="text-teal/70 hover:text-destructive"
                              >
                                <X className="size-3" />
                              </button>
                            </span>
                          ))}
                        </div>
                      )}
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      <Switch
                        size="sm"
                        checked={user.isActive}
                        onCheckedChange={() => void handleToggleActive(user)}
                        aria-label={`Status aktif ${user.name}`}
                      />
                    </TableCell>
                    <TableCell className="px-4 py-3 text-right">
                      <div className="flex justify-end gap-1.5">
                        <Button
                          type="button"
                          variant="outline"
                          size="sm"
                          className="h-7 text-[11px]"
                          onClick={() => setRoleDialogUser(user)}
                        >
                          <Plus className="size-3" />
                          <span>Peranan</span>
                        </Button>
                        <Button
                          type="button"
                          variant="outline"
                          size="sm"
                          className="h-7 text-[11px]"
                          onClick={() => setGrantDialogUser(user)}
                        >
                          <ShieldPlus className="size-3" />
                          <span>Kebenaran</span>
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

      {/* Assign Role Dialog */}
      <Dialog
        open={roleDialogUser !== null}
        onOpenChange={(open) => !open && setRoleDialogUser(null)}
      >
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle className="text-base font-semibold text-primary">
              Tambah Peranan — {roleDialogUser?.name}
            </DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div className="space-y-1.5">
              <Label className="text-xs">Peranan</Label>
              <Select
                value={selectedRoleId}
                onValueChange={(v) => setSelectedRoleId(v ?? "")}
              >
                <SelectTrigger className="w-full text-xs">
                  <SelectValue placeholder="Pilih peranan" />
                </SelectTrigger>
                <SelectContent>
                  {matrixData.roles.map((r) => (
                    <SelectItem key={r.id} value={String(r.id)}>
                      {r.code} — {r.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Skop Unit (Pilihan)</Label>
              <Select
                value={selectedRoleUnitId}
                onValueChange={(v) => setSelectedRoleUnitId(v ?? "NONE")}
              >
                <SelectTrigger className="w-full text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Seluruh Universiti</SelectItem>
                  {lookupOptions.units.map((u) => (
                    <SelectItem key={u.id} value={String(u.id)}>
                      {u.code} — {u.nameMs}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>
          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={() => setRoleDialogUser(null)}
            >
              Batal
            </Button>
            <Button
              type="button"
              size="sm"
              className="bg-primary text-primary-foreground hover:bg-primary-hover"
              disabled={!selectedRoleId}
              onClick={() => void handleAssignRole()}
            >
              Simpan
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* Grant Extra Permission Dialog */}
      <Dialog
        open={grantDialogUser !== null}
        onOpenChange={(open) => !open && setGrantDialogUser(null)}
      >
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle className="text-base font-semibold text-primary">
              Beri Kebenaran Tambahan — {grantDialogUser?.name}
            </DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div className="space-y-1.5">
              <Label className="text-xs">Kebenaran</Label>
              <Select
                value={selectedPermissionId}
                onValueChange={(v) => setSelectedPermissionId(v ?? "")}
              >
                <SelectTrigger className="w-full text-xs">
                  <SelectValue placeholder="Pilih kebenaran" />
                </SelectTrigger>
                <SelectContent>
                  {matrixData.permissions.map((p) => (
                    <SelectItem key={p.id} value={String(p.id)}>
                      {p.code}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Skop Unit (Pilihan)</Label>
              <Select
                value={selectedGrantUnitId}
                onValueChange={(v) => setSelectedGrantUnitId(v ?? "NONE")}
              >
                <SelectTrigger className="w-full text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="NONE">Seluruh Universiti</SelectItem>
                  {lookupOptions.units.map((u) => (
                    <SelectItem key={u.id} value={String(u.id)}>
                      {u.code} — {u.nameMs}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Tarikh Luput (Pilihan)</Label>
              <Input
                type="date"
                value={expiresAt}
                onChange={(e) => setExpiresAt(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
          </div>
          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={() => setGrantDialogUser(null)}
            >
              Batal
            </Button>
            <Button
              type="button"
              size="sm"
              className="bg-primary text-primary-foreground hover:bg-primary-hover"
              disabled={!selectedPermissionId}
              onClick={() => void handleGrantExtra()}
            >
              Beri Kebenaran
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
