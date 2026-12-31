"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { useMasterData } from "../../hooks/master-data-provider";
import type { BuildingRecord, RoomRecord } from "../../types";
import { BuildingFormDialog, RoomFormDialog } from "./facility-form-dialogs";
import { MasterDataTable, type ColumnDef } from "../master-data-table";

const ROOM_TYPE_LABEL: Record<RoomRecord["roomType"], string> = {
  LECTURE_HALL: "Dewan Kuliah",
  LAB: "Makmal",
  TUTORIAL: "Tutorial",
  SEMINAR: "Seminar",
};

export function FacilitiesView() {
  const router = useRouter();
  const { rooms, buildings } = useMasterData();
  const [roomSearch, setRoomSearch] = useState("");
  const [bldSearch, setBldSearch] = useState("");
  const [addRoomOpen, setAddRoomOpen] = useState(false);
  const [addBldOpen, setAddBldOpen] = useState(false);

  const filteredRooms = rooms.filter((row) => {
    const q = roomSearch.toLowerCase();
    return (
      row.roomCode.toLowerCase().includes(q) ||
      row.roomName.toLowerCase().includes(q) ||
      row.buildingCode.toLowerCase().includes(q) ||
      row.ownerUnitCode.toLowerCase().includes(q)
    );
  });

  const filteredBuildings = buildings.filter((row) => {
    const q = bldSearch.toLowerCase();
    return (
      row.code.toLowerCase().includes(q) ||
      row.name.toLowerCase().includes(q) ||
      row.ownerUnitCode.toLowerCase().includes(q)
    );
  });

  const roomColumns: ColumnDef<RoomRecord>[] = [
    {
      key: "roomCode",
      header: "Kod Bilik",
      className: "font-semibold text-primary tabular whitespace-nowrap",
      render: (row) => row.roomCode,
    },
    {
      key: "roomName",
      header: "Nama Bilik",
      className: "font-medium text-foreground",
      render: (row) => row.roomName,
    },
    {
      key: "buildingCode",
      header: "Bangunan",
      className: "tabular",
      render: (row) => row.buildingCode,
    },
    {
      key: "roomType",
      header: "Jenis",
      render: (row) => ROOM_TYPE_LABEL[row.roomType],
    },
    {
      key: "capacity",
      header: "Kapasiti",
      className: "tabular",
      render: (row) => `${row.capacity} kerusi`,
    },
    {
      key: "ownerUnitCode",
      header: "Penjaga",
      className: "tabular",
      render: (row) => row.ownerUnitCode,
    },
    {
      key: "status",
      header: "Status",
      render: (row) => (
        <span
          className={
            row.isActive
              ? "inline-flex rounded-md bg-status-ok-bg px-2 py-0.5 text-[11px] font-semibold text-status-ok-fg"
              : "inline-flex rounded-md bg-secondary px-2 py-0.5 text-[11px] font-semibold text-muted-foreground"
          }
        >
          {row.isActive ? "Aktif" : "Tidak Aktif"}
        </span>
      ),
    },
  ];

  const buildingColumns: ColumnDef<BuildingRecord>[] = [
    {
      key: "code",
      header: "Kod Bangunan",
      className: "font-semibold text-primary tabular whitespace-nowrap",
      render: (row) => row.code,
    },
    {
      key: "name",
      header: "Nama Bangunan",
      className: "font-medium text-foreground",
      render: (row) => row.name,
    },
    {
      key: "ownerUnitCode",
      header: "Unit Penjaga",
      className: "tabular",
      render: (row) => row.ownerUnitCode,
    },
    {
      key: "roomCount",
      header: "Bil. Bilik",
      className: "tabular",
      render: (row) =>
        rooms.filter((room) => room.buildingCode === row.code).length,
    },
    {
      key: "status",
      header: "Status",
      render: (row) => (
        <span
          className={
            row.isActive
              ? "inline-flex rounded-md bg-status-ok-bg px-2 py-0.5 text-[11px] font-semibold text-status-ok-fg"
              : "inline-flex rounded-md bg-secondary px-2 py-0.5 text-[11px] font-semibold text-muted-foreground"
          }
        >
          {row.isActive ? "Aktif" : "Tidak Aktif"}
        </span>
      ),
    },
  ];

  return (
    <div className="space-y-4">
      <Tabs defaultValue="rooms" className="space-y-4">
        <TabsList className="rounded-md border border-border bg-background p-1">
          <TabsTrigger value="rooms" className="text-xs font-medium">
            Bilik & Makmal ({rooms.length})
          </TabsTrigger>
          <TabsTrigger value="buildings" className="text-xs font-medium">
            Bangunan ({buildings.length})
          </TabsTrigger>
        </TabsList>

        <TabsContent value="rooms" className="mt-0">
          <MasterDataTable
            rows={filteredRooms}
            columns={roomColumns}
            searchValue={roomSearch}
            onSearchChange={setRoomSearch}
            searchPlaceholder="Cari kod bilik, nama, bangunan, atau PPH/PPPL..."
            addLabel="Tambah Bilik"
            onAdd={() => setAddRoomOpen(true)}
            onRowClick={(row) =>
              router.push(`/master-data/facilities/${row.id}`)
            }
          />
        </TabsContent>

        <TabsContent value="buildings" className="mt-0">
          <MasterDataTable
            rows={filteredBuildings}
            columns={buildingColumns}
            searchValue={bldSearch}
            onSearchChange={setBldSearch}
            searchPlaceholder="Cari kod atau nama bangunan..."
            addLabel="Tambah Bangunan"
            onAdd={() => setAddBldOpen(true)}
            onRowClick={(row) =>
              router.push(`/master-data/facilities/buildings/${row.id}`)
            }
          />
        </TabsContent>
      </Tabs>

      {addRoomOpen ? (
        <RoomFormDialog open={addRoomOpen} onOpenChange={setAddRoomOpen} />
      ) : null}
      {addBldOpen ? (
        <BuildingFormDialog open={addBldOpen} onOpenChange={setAddBldOpen} />
      ) : null}
    </div>
  );
}
