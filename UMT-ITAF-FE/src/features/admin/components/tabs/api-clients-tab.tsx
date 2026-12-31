"use client";

import { useEffect, useState } from "react";
import { Check, Copy, KeyRound, Plus, RefreshCw } from "lucide-react";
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
  createApiClient,
  fetchApiClients,
  rotateApiClient,
  updateApiClientStatus,
} from "../../services/admin-api";
import type { ApiClientRow, PaginationMeta } from "../../types";

export function ApiClientsTab() {
  const [rows, setRows] = useState<ApiClientRow[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>({
    currentPage: 1,
    lastPage: 1,
    perPage: 10,
    total: 0,
    from: null,
    to: null,
  });
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);
  const [reloadTick, setReloadTick] = useState(0);
  const [error, setError] = useState<string | null>(null);
  const [revealedToken, setRevealedToken] = useState<string | null>(null);
  const [copied, setCopied] = useState(false);

  const [dialogOpen, setDialogOpen] = useState(false);
  const [name, setName] = useState("");
  const [ownerName, setOwnerName] = useState("");
  const [ownerEmail, setOwnerEmail] = useState("");
  const [scopesText, setScopesText] = useState(
    "offerings:read, schedules:read"
  );

  useEffect(() => {
    let active = true;

    fetchApiClients({ page, perPage: pageSize })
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
            : "Gagal memuatkan senarai klien API."
        );
      });

    return () => {
      active = false;
    };
  }, [page, pageSize, reloadTick]);

  const refresh = () => setReloadTick((prev) => prev + 1);

  const handleCreate = async () => {
    const scopes = scopesText
      .split(",")
      .map((s) => s.trim())
      .filter(Boolean);
    if (!name.trim() || !ownerName.trim() || !ownerEmail.trim() || scopes.length === 0) {
      return;
    }
    try {
      const res = await createApiClient({
        name,
        ownerName,
        ownerEmail,
        scopeUnitId: null,
        scopes,
        expiresDays: 90,
      });
      setRevealedToken(res.plainToken);
      setCopied(false);
      setDialogOpen(false);
      setName("");
      setOwnerName("");
      setOwnerEmail("");
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal mendaftar klien API."
      );
    }
  };

  const handleRotate = async (client: ApiClientRow) => {
    try {
      const res = await rotateApiClient(client.id);
      setRevealedToken(res.plainToken);
      setCopied(false);
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal memutar token API."
      );
    }
  };

  const handleToggle = async (client: ApiClientRow) => {
    try {
      await updateApiClientStatus(client.id, !client.isActive);
      refresh();
    } catch (err) {
      setError(
        err instanceof ApiError ? err.message : "Gagal mengemas kini status."
      );
    }
  };

  const handleCopy = async () => {
    if (!revealedToken) return;
    await navigator.clipboard.writeText(revealedToken);
    setCopied(true);
  };

  return (
    <div className="space-y-3">
      {revealedToken ? (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-md border border-status-warn-fg/30 bg-status-warn-bg px-4 py-3 text-xs text-status-warn-fg">
          <div className="space-y-1">
            <p className="flex items-center gap-1.5 font-semibold">
              <KeyRound className="size-3.5" />
              <span>Salin token baharu sekarang (dipaparkan sekali sahaja):</span>
            </p>
            <code className="block rounded bg-background/80 px-2.5 py-1 text-[11.5px] font-semibold text-foreground tabular">
              {revealedToken}
            </code>
          </div>
          <div className="flex gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              className="h-8 bg-background text-xs"
              onClick={() => void handleCopy()}
            >
              {copied ? <Check className="size-3.5" /> : <Copy className="size-3.5" />}
              <span>{copied ? "Disalin" : "Salin"}</span>
            </Button>
            <Button
              type="button"
              variant="outline"
              size="sm"
              className="h-8 bg-background text-xs"
              onClick={() => setRevealedToken(null)}
            >
              Tutup
            </Button>
          </div>
        </div>
      ) : null}

      {error ? (
        <div className="rounded-md border border-status-err-fg/20 bg-status-err-bg px-3.5 py-2 text-xs text-status-err-fg">
          {error}
        </div>
      ) : null}

      <div className="rounded-md border border-border bg-background">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-4">
          <span className="text-[12px] text-muted-foreground">
            Klien integrasi Pusat Digital (PED) dengan token berhash & tempoh bertindih putaran.
          </span>
          <Button
            type="button"
            size="sm"
            onClick={() => setDialogOpen(true)}
            className="h-8 bg-primary text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
          >
            <Plus className="size-3.5" />
            <span>Daftar Klien API</span>
          </Button>
        </div>

        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow className="bg-secondary/70 hover:bg-secondary/70">
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Klien & Pemilik
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Skop
                </TableHead>
                <TableHead className="px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                  Tamat Tempoh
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
                    Tiada klien API didaftarkan.
                  </TableCell>
                </TableRow>
              ) : (
                rows.map((client) => (
                  <TableRow key={client.id} className="hover:bg-primary-tint/40">
                    <TableCell className="px-4 py-3 text-[12.5px]">
                      <span className="font-semibold text-foreground">
                        {client.name}
                      </span>
                      <span className="block text-[11px] text-muted-foreground">
                        {client.ownerName} · {client.ownerEmail}
                      </span>
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      <div className="flex flex-wrap gap-1">
                        {client.scopes.map((scope) => (
                          <span
                            key={scope}
                            className="rounded-md bg-secondary px-2 py-0.5 text-[10.5px] font-medium text-foreground"
                          >
                            {scope}
                          </span>
                        ))}
                      </div>
                    </TableCell>
                    <TableCell className="px-4 py-3 text-[12px] tabular">
                      <span className="font-medium text-foreground">
                        {client.expiresAt}
                      </span>
                      {client.overlapUntil ? (
                        <span className="block text-[10.5px] text-muted-foreground">
                          Pertindihan: {client.overlapUntil}
                        </span>
                      ) : null}
                    </TableCell>
                    <TableCell className="px-4 py-3">
                      <Switch
                        size="sm"
                        checked={client.isActive}
                        onCheckedChange={() => void handleToggle(client)}
                      />
                    </TableCell>
                    <TableCell className="px-4 py-3 text-right">
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="h-7 text-[11px]"
                        onClick={() => void handleRotate(client)}
                      >
                        <RefreshCw className="size-3" />
                        <span>Putar Token</span>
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
              Daftar Klien API (PED)
            </DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div className="space-y-1.5">
              <Label className="text-xs">Nama Klien</Label>
              <Input
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="cth. MyNemo Prod Sync"
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Nama Pemilik (PED)</Label>
              <Input
                value={ownerName}
                onChange={(e) => setOwnerName(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">E-mel Pemilik</Label>
              <Input
                type="email"
                value={ownerEmail}
                onChange={(e) => setOwnerEmail(e.target.value)}
                className="h-8 text-xs"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs">Skop (dipisahkan koma)</Label>
              <Input
                value={scopesText}
                onChange={(e) => setScopesText(e.target.value)}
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
              disabled={!name.trim() || !ownerName.trim() || !ownerEmail.trim()}
              onClick={() => void handleCreate()}
            >
              Daftar & Jana Token
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
