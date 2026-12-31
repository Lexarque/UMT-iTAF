import { apiRequest } from "@/lib/api-client";
import type {
  AcademicSessionRecord,
  AcademicUnitRecord,
  AccreditationLevel,
  BuildingRecord,
  CourseRecord,
  MasterActivityLog,
  MasterAuditAction,
  MasterEntityType,
  ProgrammeRecord,
  RoomRecord,
  StaffProfileRecord,
} from "../types";

interface ApiEnvelope<T> {
  data: T;
}

interface RawUnit {
  id: number;
  code: string;
  name_ms: string;
  name_en: string;
  description: string;
  unit_type: "FACULTY" | "CENTRE" | "ADMIN" | "DEPT";
  parent_unit_code: string | null;
  is_active: boolean;
  updated_at: string;
}

interface RawStaff {
  id: number;
  staff_num: string;
  ic_num: string;
  full_name: string;
  email: string;
  phone_num: string;
  unit_code: string;
  programme_code: string | null;
  employment_type: "FULL_TIME" | "PART_TIME";
  academic_position: string;
  admin_position: string;
  expertise_area: string;
  service_start_date: string;
  retirement_date: string;
  baseline_teaching_hours: number;
  is_active: boolean;
  updated_at: string;
}

interface RawSession {
  id: number;
  session_code: string;
  name: string;
  session_year: string;
  semester: string;
  academic_level: string;
  cohort_sequence: number | null;
  source: string;
  is_current: boolean;
  is_active: boolean;
  updated_at: string;
}

interface RawProgramme {
  id: number;
  program_code: string;
  name_ms: string;
  name_en: string;
  unit_code: string;
  department_unit_code: string | null;
  academic_level: string;
  study_duration_long_semesters: number | null;
  study_duration_short_semesters: number | null;
  study_duration_years: number | null;
  accreditation_ref: string;
  accreditation_body: string;
  accreditation_level: AccreditationLevel;
  valid_until: string;
  estimated_reaudit_date: string;
  is_active: boolean;
  updated_at: string;
}

interface RawCourse {
  id: number;
  course_code: string;
  title_ms: string;
  title_en: string;
  unit_code: string;
  programme_code: string | null;
  first_offered_session_code: string | null;
  credit_hours: number;
  theory_credits: number;
  practical_credits: number;
  course_classification: string;
  exam_hours: number | null;
  is_university_course: boolean;
  senate_reference: string;
  status: "ACTIVE" | "ARCHIVED";
  is_active: boolean;
  updated_at: string;
}

interface RawBuilding {
  id: number;
  code: string;
  name: string;
  owner_unit_code: string;
  is_active: boolean;
  updated_at: string;
}

interface RawRoom {
  id: number;
  room_code: string;
  room_name: string;
  building_code: string;
  owner_unit_code: string;
  room_type: string;
  capacity: number;
  is_active: boolean;
  updated_at: string;
}

interface RawLog {
  id: number;
  entity_type: MasterEntityType;
  entity_id: number;
  action: MasterAuditAction;
  actor_name: string;
  summary: string;
  created_at: string;
}

function normalizeSessionLevel(level: string): AcademicSessionRecord["academicLevel"] {
  const upper = level.toUpperCase();
  if (upper.includes("DIP")) return "Diploma";
  if (upper.includes("FOUND") || upper.includes("ASASI")) return "Foundation";
  if (upper.includes("MAST")) return "Master";
  return "Degree";
}

function normalizeProgrammeLevel(level: string): ProgrammeRecord["academicLevel"] {
  const upper = level.toUpperCase();
  if (upper.includes("PHD") || upper.includes("DOKTOR")) return "PhD";
  if (upper.includes("FOUND") || upper.includes("ASASI")) return "Foundation";
  if (upper.includes("MAST")) return "Master";
  return "Degree";
}

function normalizeRoomType(roomType: string): RoomRecord["roomType"] {
  const upper = roomType.toUpperCase();
  if (upper.includes("LAB")) return "LAB";
  if (upper.includes("SEMINAR")) return "SEMINAR";
  if (upper.includes("TUTORIAL")) return "TUTORIAL";
  return "LECTURE_HALL";
}

function mapUnit(r: RawUnit): AcademicUnitRecord {
  return {
    id: r.id,
    code: r.code,
    nameMs: r.name_ms,
    nameEn: r.name_en,
    description: r.description,
    unitType: r.unit_type,
    parentUnitCode: r.parent_unit_code,
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapStaff(r: RawStaff): StaffProfileRecord {
  return {
    id: r.id,
    staffNum: r.staff_num,
    icNum: r.ic_num,
    fullName: r.full_name,
    email: r.email,
    phoneNum: r.phone_num,
    unitCode: r.unit_code,
    programmeCode: r.programme_code,
    employmentType: r.employment_type,
    academicPosition: r.academic_position,
    adminPosition: r.admin_position,
    expertiseArea: r.expertise_area,
    serviceStartDate: r.service_start_date,
    retirementDate: r.retirement_date,
    baselineTeachingHours: Number(r.baseline_teaching_hours),
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapSession(r: RawSession): AcademicSessionRecord {
  return {
    id: r.id,
    sessionCode: r.session_code,
    name: r.name,
    sessionYear: r.session_year,
    semester: r.semester,
    academicLevel: normalizeSessionLevel(r.academic_level),
    cohortSequence: r.cohort_sequence,
    source: r.source,
    isCurrent: r.is_current,
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapProgramme(r: RawProgramme): ProgrammeRecord {
  return {
    id: r.id,
    programCode: r.program_code,
    nameMs: r.name_ms,
    nameEn: r.name_en,
    unitCode: r.unit_code,
    departmentUnitCode: r.department_unit_code,
    academicLevel: normalizeProgrammeLevel(r.academic_level),
    studyDurationLongSemesters: r.study_duration_long_semesters,
    studyDurationShortSemesters: r.study_duration_short_semesters,
    studyDurationYears:
      r.study_duration_years !== null ? Number(r.study_duration_years) : null,
    accreditationRef: r.accreditation_ref,
    accreditationBody: r.accreditation_body,
    accreditationLevel: r.accreditation_level,
    validUntil: r.valid_until,
    estimatedReauditDate: r.estimated_reaudit_date,
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapCourse(r: RawCourse): CourseRecord {
  return {
    id: r.id,
    courseCode: r.course_code,
    titleMs: r.title_ms,
    titleEn: r.title_en,
    unitCode: r.unit_code,
    programmeCode: r.programme_code,
    firstOfferedSessionCode: r.first_offered_session_code,
    creditHours: Number(r.credit_hours),
    theoryCredits: Number(r.theory_credits),
    practicalCredits: Number(r.practical_credits),
    courseClassification: r.course_classification,
    examHours: r.exam_hours !== null ? Number(r.exam_hours) : null,
    isUniversityCourse: r.is_university_course,
    senateReference: r.senate_reference,
    status: r.status,
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapBuilding(r: RawBuilding): BuildingRecord {
  return {
    id: r.id,
    code: r.code,
    name: r.name,
    ownerUnitCode: r.owner_unit_code === "PPPL" ? "PPPL" : "PPH",
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapRoom(r: RawRoom): RoomRecord {
  return {
    id: r.id,
    roomCode: r.room_code,
    roomName: r.room_name,
    buildingCode: r.building_code,
    ownerUnitCode: r.owner_unit_code === "PPPL" ? "PPPL" : "PPH",
    roomType: normalizeRoomType(r.room_type),
    capacity: Number(r.capacity),
    isActive: r.is_active,
    updatedAt: r.updated_at,
  };
}

function mapLog(r: RawLog): MasterActivityLog {
  return {
    id: r.id,
    entityType: r.entity_type,
    entityId: r.entity_id,
    action: r.action,
    actorName: r.actor_name,
    summary: r.summary,
    createdAt: r.created_at,
  };
}

interface RawBootstrap {
  units: RawUnit[];
  staff: RawStaff[];
  sessions: RawSession[];
  programmes: RawProgramme[];
  courses: RawCourse[];
  buildings: RawBuilding[];
  rooms: RawRoom[];
  audit_logs: RawLog[];
}

export async function fetchAllMasterData() {
  const { data } = await apiRequest<ApiEnvelope<RawBootstrap>>(
    "master-data/bootstrap"
  );

  return {
    units: data.units.map(mapUnit),
    staff: data.staff.map(mapStaff),
    sessions: data.sessions.map(mapSession),
    programmes: data.programmes.map(mapProgramme),
    courses: data.courses.map(mapCourse),
    buildings: data.buildings.map(mapBuilding),
    rooms: data.rooms.map(mapRoom),
    activityLogs: data.audit_logs.map(mapLog),
  };
}

export async function fetchMasterAuditLogs(): Promise<MasterActivityLog[]> {
  const res = await apiRequest<ApiEnvelope<RawLog[]>>("master-data/audit-logs");
  return res.data.map(mapLog);
}

export async function saveUnitApi(
  payload: Omit<AcademicUnitRecord, "id" | "updatedAt">,
  id?: number
): Promise<AcademicUnitRecord> {
  const body = {
    code: payload.code,
    name_ms: payload.nameMs,
    name_en: payload.nameEn || null,
    description: payload.description || null,
    unit_type: payload.unitType,
    parent_unit_code: payload.parentUnitCode,
    is_active: payload.isActive,
  };
  const res = await apiRequest<ApiEnvelope<RawUnit>>(
    id !== undefined ? `master-data/units/${id}` : "master-data/units",
    { method: id !== undefined ? "PUT" : "POST", body }
  );
  return mapUnit(res.data);
}

export async function deleteUnitApi(id: number): Promise<void> {
  await apiRequest<void>(`master-data/units/${id}`, { method: "DELETE" });
}

export async function saveStaffApi(
  payload: Omit<StaffProfileRecord, "id" | "updatedAt">,
  id?: number
): Promise<StaffProfileRecord> {
  const body = {
    staff_num: payload.staffNum,
    ic_num: payload.icNum || null,
    full_name: payload.fullName,
    email: payload.email,
    phone_num: payload.phoneNum || null,
    unit_code: payload.unitCode,
    programme_code: payload.programmeCode,
    employment_type: payload.employmentType,
    academic_position: payload.academicPosition,
    admin_position: payload.adminPosition === "Tiada" ? null : payload.adminPosition || null,
    expertise_area: payload.expertiseArea || null,
    service_start_date: payload.serviceStartDate || null,
    retirement_date: payload.retirementDate || null,
    baseline_teaching_hours: payload.baselineTeachingHours,
    is_active: payload.isActive,
  };
  const res = await apiRequest<ApiEnvelope<RawStaff>>(
    id !== undefined ? `master-data/staff/${id}` : "master-data/staff",
    { method: id !== undefined ? "PUT" : "POST", body }
  );
  return mapStaff(res.data);
}

export async function deleteStaffApi(id: number): Promise<void> {
  await apiRequest<void>(`master-data/staff/${id}`, { method: "DELETE" });
}

export async function saveProgrammeApi(
  payload: Omit<ProgrammeRecord, "id" | "updatedAt">,
  id?: number
): Promise<ProgrammeRecord> {
  const body = {
    program_code: payload.programCode,
    name_ms: payload.nameMs,
    name_en: payload.nameEn || null,
    unit_code: payload.unitCode,
    department_unit_code: payload.departmentUnitCode,
    academic_level: payload.academicLevel.toUpperCase(),
    study_duration_long_semesters: payload.studyDurationLongSemesters,
    study_duration_short_semesters: payload.studyDurationShortSemesters,
    study_duration_years: payload.studyDurationYears,
    accreditation_ref: payload.accreditationRef,
    accreditation_body: payload.accreditationBody || "MQA",
    accreditation_level: payload.accreditationLevel,
    valid_until: payload.validUntil || null,
    estimated_reaudit_date: payload.estimatedReauditDate || null,
    is_active: payload.isActive,
  };
  const res = await apiRequest<ApiEnvelope<RawProgramme>>(
    id !== undefined ? `master-data/programmes/${id}` : "master-data/programmes",
    { method: id !== undefined ? "PUT" : "POST", body }
  );
  return mapProgramme(res.data);
}

export async function deleteProgrammeApi(id: number): Promise<void> {
  await apiRequest<void>(`master-data/programmes/${id}`, { method: "DELETE" });
}

export async function saveCourseApi(
  payload: Omit<CourseRecord, "id" | "updatedAt">,
  id?: number
): Promise<CourseRecord> {
  const body = {
    course_code: payload.courseCode,
    title_ms: payload.titleMs,
    title_en: payload.titleEn || null,
    unit_code: payload.unitCode,
    programme_code: payload.programmeCode,
    first_offered_session_code: payload.firstOfferedSessionCode,
    credit_hours: payload.creditHours,
    theory_credits: payload.theoryCredits,
    practical_credits: payload.practicalCredits,
    course_classification: payload.courseClassification || null,
    exam_hours: payload.examHours,
    is_university_course: payload.isUniversityCourse,
    senate_reference: payload.senateReference || null,
    status: payload.status,
    is_active: payload.isActive,
  };
  const res = await apiRequest<ApiEnvelope<RawCourse>>(
    id !== undefined ? `master-data/courses/${id}` : "master-data/courses",
    { method: id !== undefined ? "PUT" : "POST", body }
  );
  return mapCourse(res.data);
}

export async function deleteCourseApi(id: number): Promise<void> {
  await apiRequest<void>(`master-data/courses/${id}`, { method: "DELETE" });
}

export async function saveBuildingApi(
  payload: Omit<BuildingRecord, "id" | "updatedAt">,
  id?: number
): Promise<BuildingRecord> {
  const body = {
    code: payload.code,
    name: payload.name,
    owner_unit_code: payload.ownerUnitCode,
    is_active: payload.isActive,
  };
  const res = await apiRequest<ApiEnvelope<RawBuilding>>(
    id !== undefined ? `master-data/buildings/${id}` : "master-data/buildings",
    { method: id !== undefined ? "PUT" : "POST", body }
  );
  return mapBuilding(res.data);
}

export async function deleteBuildingApi(id: number): Promise<void> {
  await apiRequest<void>(`master-data/buildings/${id}`, { method: "DELETE" });
}

export async function saveRoomApi(
  payload: Omit<RoomRecord, "id" | "updatedAt">,
  id?: number
): Promise<RoomRecord> {
  const body = {
    room_code: payload.roomCode,
    room_name: payload.roomName,
    building_code: payload.buildingCode,
    owner_unit_code: payload.ownerUnitCode,
    room_type: payload.roomType,
    capacity: payload.capacity,
    is_active: payload.isActive,
  };
  const res = await apiRequest<ApiEnvelope<RawRoom>>(
    id !== undefined ? `master-data/rooms/${id}` : "master-data/rooms",
    { method: id !== undefined ? "PUT" : "POST", body }
  );
  return mapRoom(res.data);
}

export async function deleteRoomApi(id: number): Promise<void> {
  await apiRequest<void>(`master-data/rooms/${id}`, { method: "DELETE" });
}
