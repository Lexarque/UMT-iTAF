"use client";

import { useEffect, useState } from "react";
import { RefreshCw } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { ApiError } from "@/lib/api-client";
import { fetchAdminOptions, fetchRbacMatrix } from "../services/admin-api";
import type { AdminLookupOptions, RbacMatrixData } from "../types";
import { AccessMatrixTab } from "./tabs/access-matrix-tab";
import { ApiClientsTab } from "./tabs/api-clients-tab";
import { PicContactsTab } from "./tabs/pic-contacts-tab";
import { ReferenceDataTab } from "./tabs/reference-data-tab";
import { UsersGrantsTab } from "./tabs/users-grants-tab";

export function AdminSettingsView() {
  const [matrixData, setMatrixData] = useState<RbacMatrixData | null>(null);
  const [lookupOptions, setLookupOptions] = useState<AdminLookupOptions>({
    units: [],
    staff: [],
  });
  const [error, setError] = useState<string | null>(null);
  const [reloadTick, setReloadTick] = useState(0);

  useEffect(() => {
    let active = true;

    Promise.all([fetchRbacMatrix(), fetchAdminOptions()])
      .then(([matrix, options]) => {
        if (!active) return;
        setMatrixData(matrix);
        setLookupOptions(options);
        setError(null);
      })
      .catch((err) => {
        if (!active) return;
        setError(
          err instanceof ApiError
            ? err.message
            : "Gagal memuatkan konfigurasi tetapan admin daripada pelayan API."
        );
      });

    return () => {
      active = false;
    };
  }, [reloadTick]);

  const reload = () => setReloadTick((prev) => prev + 1);

  if (error && !matrixData) {
    return (
      <div className="rounded-md border border-status-err-fg/20 bg-status-err-bg p-5 text-sm text-status-err-fg">
        <p className="font-semibold">Gagal memuatkan Tetapan Admin</p>
        <p className="mt-1 text-xs">{error}</p>
        <Button
          type="button"
          variant="outline"
          size="sm"
          className="mt-3 h-8 bg-background text-xs"
          onClick={reload}
        >
          <RefreshCw className="size-3.5" />
          <span>Cuba Semula</span>
        </Button>
      </div>
    );
  }

  return (
    <Tabs defaultValue="matrix" className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-0">
        <TabsList
          variant="line"
          className="h-auto gap-5 rounded-none bg-transparent p-0"
        >
          <TabsTrigger
            value="users"
            className="rounded-none px-0 pb-2.5 text-[12.5px] font-medium data-active:font-semibold data-active:text-primary"
          >
            Pengguna & Kebenaran Tambahan
          </TabsTrigger>
          <TabsTrigger
            value="matrix"
            className="rounded-none px-0 pb-2.5 text-[12.5px] font-medium data-active:font-semibold data-active:text-primary"
          >
            Matriks Akses
          </TabsTrigger>
          <TabsTrigger
            value="reference"
            className="rounded-none px-0 pb-2.5 text-[12.5px] font-medium data-active:font-semibold data-active:text-primary"
          >
            Data Rujukan
          </TabsTrigger>
          <TabsTrigger
            value="pic"
            className="rounded-none px-0 pb-2.5 text-[12.5px] font-medium data-active:font-semibold data-active:text-primary"
          >
            PIC & Penandatangan
          </TabsTrigger>
          <TabsTrigger
            value="api"
            className="rounded-none px-0 pb-2.5 text-[12.5px] font-medium data-active:font-semibold data-active:text-primary"
          >
            Klien API (PED)
          </TabsTrigger>
        </TabsList>
      </div>

      <TabsContent value="users" className="mt-0">
        {matrixData ? (
          <UsersGrantsTab
            matrixData={matrixData}
            lookupOptions={lookupOptions}
          />
        ) : (
          <div className="h-48 animate-pulse rounded-md border border-border bg-secondary/50" />
        )}
      </TabsContent>

      <TabsContent value="matrix" className="mt-0">
        {matrixData ? (
          <AccessMatrixTab matrixData={matrixData} onUpdated={reload} />
        ) : (
          <div className="h-48 animate-pulse rounded-md border border-border bg-secondary/50" />
        )}
      </TabsContent>

      <TabsContent value="reference" className="mt-0">
        <ReferenceDataTab />
      </TabsContent>

      <TabsContent value="pic" className="mt-0">
        <PicContactsTab lookupOptions={lookupOptions} />
      </TabsContent>

      <TabsContent value="api" className="mt-0">
        <ApiClientsTab />
      </TabsContent>
    </Tabs>
  );
}
