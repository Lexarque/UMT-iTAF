export type MasterEntityType =
  | "staff"
  | "unit"
  | "programme"
  | "course"
  | "session"
  | "building"
  | "room";

export type MasterAuditAction = "CREATE" | "UPDATE" | "DELETE";

export type AccreditationLevel =
  | "FULL"
  | "PROVISIONAL"
  | "SCREENING"
  | "DEVELOPMENT";

export interface MasterActivityLog {
  id: number;
  entityType: MasterEntityType;
  entityId: number;
  action: MasterAuditAction;
  actorName: string;
  summary: string;
  createdAt: string;
}

export interface AcademicUnitRecord {
  id: number;
  code: string;
  nameMs: string;
  nameEn: string;
  description: string;
  unitType: "FACULTY" | "CENTRE" | "ADMIN" | "DEPT";
  parentUnitCode: string | null;
  isActive: boolean;
  updatedAt: string;
}

export interface StaffProfileRecord {
  id: number;
  staffNum: string;
  icNum: string;
  fullName: string;
  email: string;
  phoneNum: string;
  unitCode: string;
  programmeCode: string | null;
  employmentType: "FULL_TIME" | "PART_TIME";
  academicPosition: string;
  adminPosition: string;
  expertiseArea: string;
  serviceStartDate: string;
  retirementDate: string;
  baselineTeachingHours: number;
  isActive: boolean;
  updatedAt: string;
}

export interface AcademicSessionRecord {
  id: number;
  sessionCode: string; // MyNemo kodsesi (unique natural sync key)
  name: string; // MyNemo nama_sesi
  sessionYear: string; // MyNemo kohort
  semester: string;
  academicLevel: "Diploma" | "Degree" | "Foundation" | "Master";
  cohortSequence: number | null; // MyNemo jujukan
  source: string; // MyNemo sumber
  isCurrent: boolean;
  isActive: boolean;
  updatedAt: string;
}

export interface ProgrammeRecord {
  id: number;
  programCode: string;
  nameMs: string;
  nameEn: string;
  unitCode: string;
  departmentUnitCode: string | null;
  academicLevel: "Foundation" | "Degree" | "Master" | "PhD";
  studyDurationLongSemesters: number | null;
  studyDurationShortSemesters: number | null;
  studyDurationYears: number | null;
  accreditationRef: string;
  accreditationBody: string;
  accreditationLevel: AccreditationLevel;
  validUntil: string;
  estimatedReauditDate: string;
  isActive: boolean;
  updatedAt: string;
}

export interface CourseRecord {
  id: number;
  courseCode: string;
  titleMs: string;
  titleEn: string;
  unitCode: string;
  programmeCode: string | null;
  firstOfferedSessionCode: string | null;
  creditHours: number;
  theoryCredits: number;
  practicalCredits: number;
  courseClassification: string;
  examHours: number | null;
  isUniversityCourse: boolean;
  senateReference: string;
  status: "ACTIVE" | "ARCHIVED";
  isActive: boolean;
  updatedAt: string;
}

export interface BuildingRecord {
  id: number;
  code: string;
  name: string;
  ownerUnitCode: "PPH" | "PPPL";
  isActive: boolean;
  updatedAt: string;
}

export interface RoomRecord {
  id: number;
  roomCode: string;
  roomName: string;
  buildingCode: string;
  ownerUnitCode: "PPH" | "PPPL";
  roomType: "LECTURE_HALL" | "LAB" | "TUTORIAL" | "SEMINAR";
  capacity: number;
  isActive: boolean;
  updatedAt: string;
}
