/**
 * Core domain types aligned with SDD v2.0 (Chapter 3, 36-table PostgreSQL schema).
 * All internal identifiers stay in English (NFR-01); UI labels live in config/navigation.ts.
 */

export type WorkflowStatus = "DRAFT" | "SUBMITTED" | "APPROVED" | "REJECTED";
export type OfferingType = "OPEN" | "CLOSE";
export type TeachingMode = "ONLINE" | "F2F";
export type DayOfWeek = "SUN" | "MON" | "TUE" | "WED" | "THU" | "FRI" | "SAT";
export type LecturerRole = "COORDINATOR" | "INSTRUCTOR";
export type ComponentType = "ALL" | "LECTURE" | "TUTORIAL" | "LAB" | "FIELDWORK";
export type RoomRequestType = "BOOKING" | "SWAP";
export type SchemeStatus = "ACTIVE" | "PENDING_APPROVAL" | "FOR_FORECAST" | "ARCHIVED";
export type RiskLevel = "LOW" | "MEDIUM" | "HIGH";

export interface AcademicSession {
  id: number;
  sessionYear: string;
  semester: string;
  academicLevel: string;
  startDate: string;
  endDate: string;
  isCurrent: boolean;
}

export interface CourseOfferingLecturer {
  id: number;
  staffProfileId: number;
  staffNum: string;
  fullName: string;
  role: LecturerRole;
  componentType: ComponentType;
  allocatedHours: number;
  employmentType: "FULL_TIME" | "PART_TIME";
}

export interface CourseOffering {
  id: number;
  referenceNum: string;
  academicSessionId: number;
  courseCode: string;
  titleMs: string;
  titleEn?: string;
  unitCode: string;
  groupCode: string;
  studentCount: number;
  offeringType: OfferingType;
  teachingMode: TeachingMode;
  preferredRoomCode?: string | null;
  isCrossListed: boolean;
  isTimeSynchronized: boolean;
  mergedParentId?: number | null;
  lectureHours: number;
  labHours: number;
  tutorialHours: number;
  fieldworkHours: number;
  totalTeachingHours: number;
  status: WorkflowStatus;
  lecturers: CourseOfferingLecturer[];
  remarks?: string | null;
}

export interface TimetableEntry {
  id: number;
  courseOfferingId: number;
  courseCode: string;
  groupCode: string;
  roomCode?: string | null;
  lecturerName: string;
  dayOfWeek: DayOfWeek;
  startTime: string;
  endTime: string;
  teachingMode: TeachingMode;
  isConfirmed: boolean;
  conflictNote?: string | null;
}

export interface RoomRequest {
  id: number;
  requestType: RoomRequestType;
  requesterName: string;
  roomCode: string;
  custodianUnit: "PPH" | "PPPL";
  requestedDate?: string | null;
  dayOfWeek?: DayOfWeek | null;
  startTime: string;
  endTime: string;
  expectedCapacity: number;
  purpose: string;
  status: WorkflowStatus;
  remarks?: string | null;
}

export interface ProgrammeForecastCourse {
  id: number;
  courseCode: string;
  titleMs: string;
  studyYear: number;
  semesterNum: number;
  category: "CORE" | "ELECTIVE" | "UNI";
  projectedStudents: number;
  estimatedSections: number;
  estimatedRooms: number;
  estimatedLecturers: number;
  schemeStatus: SchemeStatus;
}

export interface ExecutiveInsight {
  id: number;
  riskLevel: RiskLevel;
  summary: string;
  recommendations: string[];
  isFallback: boolean;
  latencyMs?: number;
  generatedAt: string;
}

export interface AppointmentLetter {
  id: number;
  letterNum: string;
  courseCode: string;
  courseTitleMs: string;
  role: LecturerRole;
  allocatedHours: number;
  isPublished: boolean;
  publishedAt?: string | null;
  pdfPath?: string | null;
}

export interface AuditLogEntry {
  id: number;
  actorName: string;
  action: "CREATE" | "UPDATE" | "SUBMIT" | "APPROVE" | "REJECT" | "DENY";
  entityType: string;
  entityId: number;
  ipAddress: string;
  createdAt: string;
}

export interface SupportTicketPayload {
  subject: string;
  message: string;
}
