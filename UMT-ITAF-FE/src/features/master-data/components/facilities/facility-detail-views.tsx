"use client";

import { useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { Button } from "@/components/ui/button";
import { useMasterData } from "../../hooks/master-data-provider";
import { ConfirmDeleteDialog } from "../confirm-delete-dialog";
import { BuildingFormDialog, RoomFormDialog } from "./facility-form-dialogs";
import { MasterDataDetailLayout } from "../master-data-detail-layout";

const ROOM_TYPE_LABEL = {
  LECTURE_HALL: "Dewan Kuliah",
  LAB: "Makmal",
  TUTORIAL: "Bilik Tutorial",
  SEMINAR: "Bilik Seminar",
};

export function RoomDetailView() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { rooms, buildings, getLogs, deleteRoom } = useMasterData();
  const [editOpen, setEditOpen] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const recordId = Number(params.id);
  const record = rooms.find((item) => item.id === recordId);

  if (!record) {
    return (
      <div className="rounded-lg border border-border bg-background p-8 text-center space-y-3">
        <p className="text-sm font-medium text-foreground">
          Rekod bilik tidak ditemui atau telah dipadam.
        </p>
        <Button
          variant="outline"
          size="sm"
          nativeButton={false}
          render={<Link href="/master-data/facilities" />}
        >
          Kembali ke Bangunan & Bilik
        </Button>
      </div>
    );
  }

  const building = buildings.find((b) => b.code === record.buildingCode);

  return (
    <>
      <MasterDataDetailLayout
        statusLabel={record.isActive ? "Aktif" : "Tidak Aktif"}
        statusVariant={record.isActive ? "active" : "inactive"}
        fields={[
          { label: "Kod Bilik", value: record.roomCode, tabular: true },
          { label: "Nama Bilik", value: record.roomName },
          {
            label: "Bangunan",
            value: building ? (
              <Link
                href={`/master-data/facilities/buildings/${building.id}`}
                className="font-medium text-teal hover:text-[#0F766E] hover:underline"
              >
                {building.code} — {building.name}
              </Link>
            ) : (
              record.buildingCode
            ),
          },
          { label: "Jenis Bilik", value: ROOM_TYPE_LABEL[record.roomType] },
          {
            label: "Kapasiti Tempat Duduk",
            value: `${record.capacity} kerusi`,
            tabular: true,
          },
          { label: "Unit Penjaga", value: record.ownerUnitCode },
          { label: "Kemas Kini Terakhir", value: record.updatedAt, tabular: true },
        ]}
        logs={getLogs("room", record.id)}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
      />

      {editOpen ? (
        <RoomFormDialog
          open={editOpen}
          onOpenChange={setEditOpen}
          initial={record}
        />
      ) : null}

      <ConfirmDeleteDialog
        open={deleteOpen}
        onOpenChange={setDeleteOpen}
        recordLabel={`${record.roomCode} (${record.roomName})`}
        onConfirm={async () => {
          await deleteRoom(record.id);
          router.push("/master-data/facilities");
        }}
      />
    </>
  );
}

export function BuildingDetailView() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { buildings, rooms, getLogs, deleteBuilding } = useMasterData();
  const [editOpen, setEditOpen] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const recordId = Number(params.id);
  const record = buildings.find((item) => item.id === recordId);

  if (!record) {
    return (
      <div className="rounded-lg border border-border bg-background p-8 text-center space-y-3">
        <p className="text-sm font-medium text-foreground">
          Rekod bangunan tidak ditemui atau telah dipadam.
        </p>
        <Button
          variant="outline"
          size="sm"
          nativeButton={false}
          render={<Link href="/master-data/facilities" />}
        >
          Kembali ke Bangunan & Bilik
        </Button>
      </div>
    );
  }

  const childRooms = rooms.filter((r) => r.buildingCode === record.code);

  return (
    <>
      <MasterDataDetailLayout
        statusLabel={record.isActive ? "Aktif" : "Tidak Aktif"}
        statusVariant={record.isActive ? "active" : "inactive"}
        fields={[
          { label: "Kod Bangunan", value: record.code, tabular: true },
          { label: "Nama Bangunan", value: record.name },
          { label: "Unit Penjaga", value: record.ownerUnitCode },
          {
            label: "Bilangan Bilik",
            value: `${childRooms.length} bilik`,
            tabular: true,
          },
          { label: "Kemas Kini Terakhir", value: record.updatedAt, tabular: true },
        ]}
        logs={getLogs("building", record.id)}
        relatedHeading="Bilik Dalam Bangunan"
        relatedItems={childRooms.map((r) => ({
          label: `${r.roomCode} — ${r.roomName}`,
          meta: `Kapasiti: ${r.capacity} kerusi`,
          href: `/master-data/facilities/${r.id}`,
        }))}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
      />

      {editOpen ? (
        <BuildingFormDialog
          open={editOpen}
          onOpenChange={setEditOpen}
          initial={record}
        />
      ) : null}

      <ConfirmDeleteDialog
        open={deleteOpen}
        onOpenChange={setDeleteOpen}
        recordLabel={`${record.code} (${record.name})`}
        onConfirm={async () => {
          await deleteBuilding(record.id);
          router.push("/master-data/facilities");
        }}
      />
    </>
  );
}
