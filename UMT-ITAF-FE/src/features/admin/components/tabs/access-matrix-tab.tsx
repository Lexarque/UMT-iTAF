"use client";

import { useState } from "react";
import { Save } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { ApiError } from "@/lib/api-client";
import { updateRolePermissions } from "../../services/admin-api";
import type { RbacMatrixData } from "../../types";

interface AccessMatrixTabProps {
  matrixData: RbacMatrixData;
  onUpdated: () => void;
}

export function AccessMatrixTab({
  matrixData,
  onUpdated,
}: AccessMatrixTabProps) {
  const [draft, setDraft] = useState<Record<number, number[]>>(
    matrixData.matrix
  );
  const [dirtyRoleIds, setDirtyRoleIds] = useState<number[]>([]);
  const [savingRoleId, setSavingRoleId] = useState<number | null>(null);
  const [feedback, setFeedback] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  const togglePermission = (roleId: number, permissionId: number) => {
    setFeedback(null);
    setError(null);
    setDraft((prev) => {
      const current = prev[roleId] ?? [];
      const exists = current.includes(permissionId);
      const next = exists
        ? current.filter((id) => id !== permissionId)
        : [...current, permissionId];
      return { ...prev, [roleId]: next };
    });
    setDirtyRoleIds((prev) =>
      prev.includes(roleId) ? prev : [...prev, roleId]
    );
  };

  const handleSaveRole = async (roleId: number) => {
    setSavingRoleId(roleId);
    setError(null);
    setFeedback(null);
    try {
      await updateRolePermissions(roleId, draft[roleId] ?? []);
      setDirtyRoleIds((prev) => prev.filter((id) => id !== roleId));
      setFeedback("Matriks akses berjaya disimpan dan direkodkan dalam log audit.");
      onUpdated();
    } catch (err) {
      setError(
        err instanceof ApiError
          ? err.message
          : "Gagal mengemas kini kebenaran peranan."
      );
    } finally {
      setSavingRoleId(null);
    }
  };

  const handleSaveAll = async () => {
    for (const roleId of dirtyRoleIds) {
      await handleSaveRole(roleId);
    }
  };

  return (
    <div className="space-y-3">
      {feedback ? (
        <div className="rounded-md border border-status-ok-fg/20 bg-status-ok-bg px-3.5 py-2 text-xs text-status-ok-fg">
          {feedback}
        </div>
      ) : null}
      {error ? (
        <div className="rounded-md border border-status-err-fg/20 bg-status-err-bg px-3.5 py-2 text-xs text-status-err-fg">
          {error}
        </div>
      ) : null}

      <div className="rounded-md border border-border bg-background">
        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                <TableHead className="min-w-[230px] px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Kod Kebenaran
                </TableHead>
                {matrixData.roles.map((role) => (
                  <TableHead
                    key={role.id}
                    className="whitespace-nowrap px-3 text-center text-[10.5px] font-semibold uppercase tracking-wide text-muted-foreground"
                  >
                    <span title={role.name}>{role.code}</span>
                  </TableHead>
                ))}
              </TableRow>
            </TableHeader>
            <TableBody>
              {matrixData.permissions.map((perm) => (
                <TableRow key={perm.id} className="hover:bg-primary-tint/40">
                  <TableCell className="px-4 py-2.5 text-[12.5px]">
                    <span className="font-semibold text-foreground">
                      {perm.code}
                    </span>
                    <span className="block text-[11px] text-muted-foreground">
                      {perm.moduleGroup} · {perm.description}
                    </span>
                  </TableCell>
                  {matrixData.roles.map((role) => {
                    const checked = (draft[role.id] ?? []).includes(perm.id);
                    return (
                      <TableCell
                        key={`${perm.id}-${role.id}`}
                        className="px-3 py-2.5 text-center"
                      >
                        <div className="flex justify-center">
                          <Checkbox
                            checked={checked}
                            onCheckedChange={() =>
                              togglePermission(role.id, perm.id)
                            }
                            aria-label={`${perm.code} untuk ${role.code}`}
                          />
                        </div>
                      </TableCell>
                    );
                  })}
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>

        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border bg-secondary/40 px-4 py-3 text-[11.5px] text-muted-foreground">
          <span>
            Kebenaran tambahan per-pengguna diurus di tab{" "}
            <strong className="text-foreground">
              Pengguna & Kebenaran Tambahan
            </strong>{" "}
            (<code className="font-medium">user_extra_permissions</code>).
          </span>
          <Button
            type="button"
            size="sm"
            disabled={dirtyRoleIds.length === 0 || savingRoleId !== null}
            onClick={() => void handleSaveAll()}
            className="h-8 bg-primary text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
          >
            <Save className="size-3.5" />
            <span>
              {savingRoleId !== null
                ? "Menyimpan..."
                : dirtyRoleIds.length > 0
                  ? `Simpan Matriks (${dirtyRoleIds.length})`
                  : "Simpan Matriks"}
            </span>
          </Button>
        </div>
      </div>
    </div>
  );
}
