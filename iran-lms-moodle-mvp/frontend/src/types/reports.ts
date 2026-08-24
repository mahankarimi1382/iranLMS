import type { MoodleUser } from './auth';

export interface ProgressSummary {
  totalActivities: number;
  completedActivities: number;
  remainingActivities: number;
  progressPercent: number | null;
  courseComplete: boolean;
  timecompleted?: number | null;
}

export interface ActivityProgress {
  cmid: number;
  modname: string;
  name: string;
  completionstate: number;
  complete?: boolean;
  timemodified?: number | null;
}

export interface CertificateStatus {
  available: boolean;
  issued: boolean;
  certificate: null | { id: number; cmid: number; name: string };
  issue: null | { id: number; code: string; timecreated: number };
  verifyUrl?: string | null;
}

export interface LearnerCourseReport {
  id: number;
  shortname: string;
  fullname: string;
  enrolled: boolean;
  progress: ProgressSummary;
  activities: ActivityProgress[];
  certificate: CertificateStatus;
}

export interface LearnerReport {
  user: MoodleUser;
  courses: LearnerCourseReport[];
  dashboard: { courseCount: number };
}

export interface TeacherCourseLearnerRow {
  user: MoodleUser;
  enrollment: { enrolled: boolean; status: string };
  progress: ProgressSummary;
  certificate: { issued: boolean; code?: string | null };
}

export interface TeacherCourseReport {
  course: { id: number; shortname: string; fullname: string };
  summary: {
    learnerCount: number;
    completionCount: number;
    certificateIssuedCount: number;
    averageProgressPercent: number | null;
  };
  learners: TeacherCourseLearnerRow[];
}

export interface CsvExport {
  filename: string;
  mime: string;
  content: string;
}

export interface OrganizationReport {
  organization: { id: number; name: string; idnumber: string };
  summary: {
    learnerCount: number;
    teacherCount: number;
    courseCount: number;
    enrollmentCount: number;
    completionCount: number;
    certificateIssuedCount: number;
    averageProgressPercent: number | null;
  };
  courses: Array<{
    courseid: number;
    shortname: string;
    fullname: string;
    learnerCount: number;
    teacherCount: number;
    completionCount: number;
    certificateIssuedCount: number;
    averageProgressPercent: number | null;
  }>;
  cohorts: Array<{ id: number; name: string; idnumber: string; memberCount: number }>;
}

export interface MoodleCourseContentSection {
  id: number;
  name: string;
  section: number;
  modules?: Array<{
    id: number;
    name: string;
    modname: string;
    url?: string;
    uservisible: boolean;
    completion?: number;
    completiondata?: { state: number; timecompleted?: number };
  }>;
}
