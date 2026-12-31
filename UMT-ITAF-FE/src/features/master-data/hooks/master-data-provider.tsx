"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useState,
  type ReactNode,
} from "react";
import { siteConfig } from "@/config/site";
import { useActiveRole } from "@/hooks/use-active-role";
import {
  deleteBuildingApi,
  deleteCourseApi,
  deleteProgrammeApi,
  deleteRoomApi,
  deleteStaffApi,
  deleteUnitApi,
  fetchAllMasterData,
  fetchMasterAuditLogs,
  saveBuildingApi,
  saveCourseApi,
  saveProgrammeApi,
  saveRoomApi,
  saveStaffApi,
  saveUnitApi,
} from "../services/master-data-api";
import {
  SEED_ACTIVITY_LOGS,
  SEED_BUILDINGS,
  SEED_COURSES,
  SEED_PROGRAMMES,
  SEED_ROOMS,
  SEED_SESSIONS,
  SEED_STAFF,
  SEED_UNITS,
} from "../services/mock-master-data";
import type {
  AcademicSessionRecord,
  AcademicUnitRecord,
  BuildingRecord,
  CourseRecord,
  MasterActivityLog,
  MasterAuditAction,
  MasterEntityType,
  ProgrammeRecord,
  RoomRecord,
  StaffProfileRecord,
} from "../types";

function todayStamp(): string {
  return new Date().toISOString().slice(0, 10);
}

function nowLogStamp(): string {
  const d = new Date();
  return `${d.toISOString().slice(0, 10)} ${d.toTimeString().slice(0, 5)}`;
}

function nextId(items: { id: number }[]): number {
  return items.length === 0 ? 1 : Math.max(...items.map((i) => i.id)) + 1;
}

interface MasterDataContextValue {
  isLoading: boolean;
  apiError: string | null;
  units: AcademicUnitRecord[];
  staff: StaffProfileRecord[];
  sessions: AcademicSessionRecord[];
  programmes: ProgrammeRecord[];
  courses: CourseRecord[];
  buildings: BuildingRecord[];
  rooms: RoomRecord[];
  activityLogs: MasterActivityLog[];
  refresh: () => Promise<void>;
  getLogs: (entityType: MasterEntityType, entityId: number) => MasterActivityLog[];
  saveStaff: (payload: Omit<StaffProfileRecord, "id" | "updatedAt">, id?: number) => Promise<StaffProfileRecord>;
  deleteStaff: (id: number) => Promise<void>;
  saveUnit: (payload: Omit<AcademicUnitRecord, "id" | "updatedAt">, id?: number) => Promise<AcademicUnitRecord>;
  deleteUnit: (id: number) => Promise<void>;
  saveProgramme: (payload: Omit<ProgrammeRecord, "id" | "updatedAt">, id?: number) => Promise<ProgrammeRecord>;
  deleteProgramme: (id: number) => Promise<void>;
  saveCourse: (payload: Omit<CourseRecord, "id" | "updatedAt">, id?: number) => Promise<CourseRecord>;
  deleteCourse: (id: number) => Promise<void>;
  saveBuilding: (payload: Omit<BuildingRecord, "id" | "updatedAt">, id?: number) => Promise<BuildingRecord>;
  deleteBuilding: (id: number) => Promise<void>;
  saveRoom: (payload: Omit<RoomRecord, "id" | "updatedAt">, id?: number) => Promise<RoomRecord>;
  deleteRoom: (id: number) => Promise<void>;
}

const MasterDataContext = createContext<MasterDataContextValue | null>(null);

export function MasterDataProvider({ children }: { children: ReactNode }) {
  const { user } = useActiveRole();
  const useMock = siteConfig.useMockApi;

  const [isLoading, setIsLoading] = useState(!useMock);
  const [apiError, setApiError] = useState<string | null>(null);
  const [units, setUnits] = useState<AcademicUnitRecord[]>(useMock ? SEED_UNITS : []);
  const [staff, setStaff] = useState<StaffProfileRecord[]>(useMock ? SEED_STAFF : []);
  const [sessions, setSessions] = useState<AcademicSessionRecord[]>(useMock ? SEED_SESSIONS : []);
  const [programmes, setProgrammes] = useState<ProgrammeRecord[]>(useMock ? SEED_PROGRAMMES : []);
  const [courses, setCourses] = useState<CourseRecord[]>(useMock ? SEED_COURSES : []);
  const [buildings, setBuildings] = useState<BuildingRecord[]>(useMock ? SEED_BUILDINGS : []);
  const [rooms, setRooms] = useState<RoomRecord[]>(useMock ? SEED_ROOMS : []);
  const [activityLogs, setActivityLogs] = useState<MasterActivityLog[]>(
    useMock ? SEED_ACTIVITY_LOGS : []
  );

  const refresh = useCallback(async () => {
    if (useMock) return;
    setIsLoading(true);
    setApiError(null);
    try {
      const data = await fetchAllMasterData();
      setUnits(data.units);
      setStaff(data.staff);
      setSessions(data.sessions);
      setProgrammes(data.programmes);
      setCourses(data.courses);
      setBuildings(data.buildings);
      setRooms(data.rooms);
      setActivityLogs(data.activityLogs);
    } catch (err) {
      setApiError(
        err instanceof Error
          ? err.message
          : "Gagal memuatkan data induk daripada pelayan API."
      );
    } finally {
      setIsLoading(false);
    }
  }, [useMock]);

  useEffect(() => {
    if (useMock) return;
    let cancelled = false;
    fetchAllMasterData()
      .then((data) => {
        if (cancelled) return;
        setUnits(data.units);
        setStaff(data.staff);
        setSessions(data.sessions);
        setProgrammes(data.programmes);
        setCourses(data.courses);
        setBuildings(data.buildings);
        setRooms(data.rooms);
        setActivityLogs(data.activityLogs);
        setApiError(null);
      })
      .catch((err: unknown) => {
        if (cancelled) return;
        setApiError(
          err instanceof Error
            ? err.message
            : "Gagal memuatkan data induk daripada pelayan API."
        );
      })
      .finally(() => {
        if (!cancelled) setIsLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [useMock]);

  const refreshLogs = useCallback(async () => {
    if (useMock) return;
    try {
      setActivityLogs(await fetchMasterAuditLogs());
    } catch {
      // Non-blocking audit log refresh
    }
  }, [useMock]);

  const appendMockLog = useCallback(
    (
      entityType: MasterEntityType,
      entityId: number,
      action: MasterAuditAction,
      summary: string
    ) => {
      setActivityLogs((prev) => [
        {
          id: nextId(prev),
          entityType,
          entityId,
          action,
          actorName: user.name,
          summary,
          createdAt: nowLogStamp(),
        },
        ...prev,
      ]);
    },
    [user.name]
  );

  const getLogs = useCallback(
    (entityType: MasterEntityType, entityId: number) =>
      activityLogs.filter(
        (log) => log.entityType === entityType && log.entityId === entityId
      ),
    [activityLogs]
  );

  const saveStaff = useCallback(
    async (payload: Omit<StaffProfileRecord, "id" | "updatedAt">, id?: number) => {
      if (!useMock) {
        const saved = await saveStaffApi(payload, id);
        setStaff((prev) =>
          id !== undefined
            ? prev.map((item) => (item.id === id ? saved : item))
            : [saved, ...prev]
        );
        await refreshLogs();
        return saved;
      }
      if (id !== undefined) {
        const updated: StaffProfileRecord = { ...payload, id, updatedAt: todayStamp() };
        setStaff((prev) => prev.map((item) => (item.id === id ? updated : item)));
        appendMockLog("staff", id, "UPDATE", `Mengemas kini profil staf ${payload.staffNum}`);
        return updated;
      }
      const created: StaffProfileRecord = { ...payload, id: nextId(staff), updatedAt: todayStamp() };
      setStaff((prev) => [created, ...prev]);
      appendMockLog("staff", created.id, "CREATE", `Mendaftar profil staf ${payload.staffNum}`);
      return created;
    },
    [appendMockLog, refreshLogs, staff, useMock]
  );

  const deleteStaff = useCallback(
    async (id: number) => {
      if (!useMock) {
        await deleteStaffApi(id);
        setStaff((prev) => prev.filter((item) => item.id !== id));
        await refreshLogs();
        return;
      }
      const target = staff.find((i) => i.id === id);
      setStaff((prev) => prev.filter((item) => item.id !== id));
      if (target) appendMockLog("staff", id, "DELETE", `Memadam lembut staf ${target.staffNum}`);
    },
    [appendMockLog, refreshLogs, staff, useMock]
  );

  const saveUnit = useCallback(
    async (payload: Omit<AcademicUnitRecord, "id" | "updatedAt">, id?: number) => {
      if (!useMock) {
        const saved = await saveUnitApi(payload, id);
        setUnits((prev) =>
          id !== undefined
            ? prev.map((item) => (item.id === id ? saved : item))
            : [saved, ...prev]
        );
        await refreshLogs();
        return saved;
      }
      if (id !== undefined) {
        const updated: AcademicUnitRecord = { ...payload, id, updatedAt: todayStamp() };
        setUnits((prev) => prev.map((item) => (item.id === id ? updated : item)));
        appendMockLog("unit", id, "UPDATE", `Mengemas kini unit ${payload.code}`);
        return updated;
      }
      const created: AcademicUnitRecord = { ...payload, id: nextId(units), updatedAt: todayStamp() };
      setUnits((prev) => [created, ...prev]);
      appendMockLog("unit", created.id, "CREATE", `Mendaftar unit ${payload.code}`);
      return created;
    },
    [appendMockLog, refreshLogs, units, useMock]
  );

  const deleteUnit = useCallback(
    async (id: number) => {
      if (!useMock) {
        await deleteUnitApi(id);
        setUnits((prev) => prev.filter((item) => item.id !== id));
        await refreshLogs();
        return;
      }
      const target = units.find((i) => i.id === id);
      setUnits((prev) => prev.filter((item) => item.id !== id));
      if (target) appendMockLog("unit", id, "DELETE", `Memadam lembut unit ${target.code}`);
    },
    [appendMockLog, refreshLogs, units, useMock]
  );

  const saveProgramme = useCallback(
    async (payload: Omit<ProgrammeRecord, "id" | "updatedAt">, id?: number) => {
      if (!useMock) {
        const saved = await saveProgrammeApi(payload, id);
        setProgrammes((prev) =>
          id !== undefined
            ? prev.map((item) => (item.id === id ? saved : item))
            : [saved, ...prev]
        );
        await refreshLogs();
        return saved;
      }
      if (id !== undefined) {
        const updated: ProgrammeRecord = { ...payload, id, updatedAt: todayStamp() };
        setProgrammes((prev) => prev.map((item) => (item.id === id ? updated : item)));
        appendMockLog("programme", id, "UPDATE", `Mengemas kini program ${payload.programCode}`);
        return updated;
      }
      const created: ProgrammeRecord = { ...payload, id: nextId(programmes), updatedAt: todayStamp() };
      setProgrammes((prev) => [created, ...prev]);
      appendMockLog("programme", created.id, "CREATE", `Mendaftar program ${payload.programCode}`);
      return created;
    },
    [appendMockLog, programmes, refreshLogs, useMock]
  );

  const deleteProgramme = useCallback(
    async (id: number) => {
      if (!useMock) {
        await deleteProgrammeApi(id);
        setProgrammes((prev) => prev.filter((item) => item.id !== id));
        await refreshLogs();
        return;
      }
      const target = programmes.find((i) => i.id === id);
      setProgrammes((prev) => prev.filter((item) => item.id !== id));
      if (target) appendMockLog("programme", id, "DELETE", `Memadam lembut program ${target.programCode}`);
    },
    [appendMockLog, programmes, refreshLogs, useMock]
  );

  const saveCourse = useCallback(
    async (payload: Omit<CourseRecord, "id" | "updatedAt">, id?: number) => {
      if (!useMock) {
        const saved = await saveCourseApi(payload, id);
        setCourses((prev) =>
          id !== undefined
            ? prev.map((item) => (item.id === id ? saved : item))
            : [saved, ...prev]
        );
        await refreshLogs();
        return saved;
      }
      if (id !== undefined) {
        const updated: CourseRecord = { ...payload, id, updatedAt: todayStamp() };
        setCourses((prev) => prev.map((item) => (item.id === id ? updated : item)));
        appendMockLog("course", id, "UPDATE", `Mengemas kini kursus ${payload.courseCode}`);
        return updated;
      }
      const created: CourseRecord = { ...payload, id: nextId(courses), updatedAt: todayStamp() };
      setCourses((prev) => [created, ...prev]);
      appendMockLog("course", created.id, "CREATE", `Menambah kursus ${payload.courseCode}`);
      return created;
    },
    [appendMockLog, courses, refreshLogs, useMock]
  );

  const deleteCourse = useCallback(
    async (id: number) => {
      if (!useMock) {
        await deleteCourseApi(id);
        setCourses((prev) => prev.filter((item) => item.id !== id));
        await refreshLogs();
        return;
      }
      const target = courses.find((i) => i.id === id);
      setCourses((prev) => prev.filter((item) => item.id !== id));
      if (target) appendMockLog("course", id, "DELETE", `Memadam lembut kursus ${target.courseCode}`);
    },
    [appendMockLog, courses, refreshLogs, useMock]
  );

  const saveBuilding = useCallback(
    async (payload: Omit<BuildingRecord, "id" | "updatedAt">, id?: number) => {
      if (!useMock) {
        const saved = await saveBuildingApi(payload, id);
        setBuildings((prev) =>
          id !== undefined
            ? prev.map((item) => (item.id === id ? saved : item))
            : [saved, ...prev]
        );
        await refreshLogs();
        return saved;
      }
      if (id !== undefined) {
        const updated: BuildingRecord = { ...payload, id, updatedAt: todayStamp() };
        setBuildings((prev) => prev.map((item) => (item.id === id ? updated : item)));
        appendMockLog("building", id, "UPDATE", `Mengemas kini bangunan ${payload.code}`);
        return updated;
      }
      const created: BuildingRecord = { ...payload, id: nextId(buildings), updatedAt: todayStamp() };
      setBuildings((prev) => [created, ...prev]);
      appendMockLog("building", created.id, "CREATE", `Mendaftar bangunan ${payload.code}`);
      return created;
    },
    [appendMockLog, buildings, refreshLogs, useMock]
  );

  const deleteBuilding = useCallback(
    async (id: number) => {
      if (!useMock) {
        await deleteBuildingApi(id);
        setBuildings((prev) => prev.filter((item) => item.id !== id));
        await refreshLogs();
        return;
      }
      const target = buildings.find((i) => i.id === id);
      setBuildings((prev) => prev.filter((item) => item.id !== id));
      if (target) appendMockLog("building", id, "DELETE", `Memadam lembut bangunan ${target.code}`);
    },
    [appendMockLog, buildings, refreshLogs, useMock]
  );

  const saveRoom = useCallback(
    async (payload: Omit<RoomRecord, "id" | "updatedAt">, id?: number) => {
      if (!useMock) {
        const saved = await saveRoomApi(payload, id);
        setRooms((prev) =>
          id !== undefined
            ? prev.map((item) => (item.id === id ? saved : item))
            : [saved, ...prev]
        );
        await refreshLogs();
        return saved;
      }
      if (id !== undefined) {
        const updated: RoomRecord = { ...payload, id, updatedAt: todayStamp() };
        setRooms((prev) => prev.map((item) => (item.id === id ? updated : item)));
        appendMockLog("room", id, "UPDATE", `Mengemas kini bilik ${payload.roomCode}`);
        return updated;
      }
      const created: RoomRecord = { ...payload, id: nextId(rooms), updatedAt: todayStamp() };
      setRooms((prev) => [created, ...prev]);
      appendMockLog("room", created.id, "CREATE", `Mendaftar bilik ${payload.roomCode}`);
      return created;
    },
    [appendMockLog, refreshLogs, rooms, useMock]
  );

  const deleteRoom = useCallback(
    async (id: number) => {
      if (!useMock) {
        await deleteRoomApi(id);
        setRooms((prev) => prev.filter((item) => item.id !== id));
        await refreshLogs();
        return;
      }
      const target = rooms.find((i) => i.id === id);
      setRooms((prev) => prev.filter((item) => item.id !== id));
      if (target) appendMockLog("room", id, "DELETE", `Memadam lembut bilik ${target.roomCode}`);
    },
    [appendMockLog, refreshLogs, rooms, useMock]
  );

  return (
    <MasterDataContext.Provider
      value={{
        isLoading,
        apiError,
        units,
        staff,
        sessions,
        programmes,
        courses,
        buildings,
        rooms,
        activityLogs,
        refresh,
        getLogs,
        saveStaff,
        deleteStaff,
        saveUnit,
        deleteUnit,
        saveProgramme,
        deleteProgramme,
        saveCourse,
        deleteCourse,
        saveBuilding,
        deleteBuilding,
        saveRoom,
        deleteRoom,
      }}
    >
      {!useMock && apiError ? (
        <div className="mb-4 flex items-center justify-between rounded-md border border-status-err-fg/30 bg-status-err-bg px-4 py-2.5 text-xs text-status-err-fg">
          <span>{apiError}</span>
          <button
            type="button"
            onClick={() => void refresh()}
            className="ml-4 shrink-0 rounded border border-status-err-fg/30 px-2.5 py-1 font-semibold hover:bg-white/50"
          >
            Cuba Semula
          </button>
        </div>
      ) : !useMock && isLoading ? (
        <div className="mb-4 rounded-md border border-border bg-white px-4 py-2 text-xs text-muted-foreground">
          Memuatkan data induk...
        </div>
      ) : null}
      {children}
    </MasterDataContext.Provider>
  );
}

export function useMasterData() {
  const ctx = useContext(MasterDataContext);
  if (!ctx) {
    throw new Error("useMasterData mesti digunakan dalam <MasterDataProvider>.");
  }
  return ctx;
}
