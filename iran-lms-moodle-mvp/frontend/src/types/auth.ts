export type AppRole = 'student' | 'teacher' | 'organization' | 'admin';

export interface MoodleUser {
  id: number;
  username: string;
  firstname: string;
  lastname: string;
  fullname: string;
  email?: string;
  lang?: string;
  timezone?: string;
}

export interface AccessContext {
  user: MoodleUser;
  roles: {
    isAdmin: boolean;
    isOrganizationManager: boolean;
    isTeacher: boolean;
    isLearner: boolean;
  };
  primaryRole: AppRole;
  teacherCourses: Array<{ id: number; shortname: string; fullname: string }>;
  learnerCourses: Array<{ id: number; shortname: string; fullname: string }>;
  organization: null | { id: number; name: string; idnumber: string };
  allowedRoutes: string[];
  defaultRoute: string;
}

export interface SessionState {
  token: string;
  user: MoodleUser;
  access: AccessContext;
}

export interface MoodleException {
  exception?: string;
  errorcode?: string;
  message?: string;
  debuginfo?: string | null;
}
