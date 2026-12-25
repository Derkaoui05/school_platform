export type UserRole = "admin" | "professor" | "student";
export type AppLocale = "fr" | "en" | "ar";

export interface UserProfile {
  id: string;
  name: string;
  email: string;
  role: UserRole;
  locale: AppLocale;
  is_active: boolean;
  professor?: {
    id: string;
    employee_code: string;
    specialty: string | null;
    phone: string | null;
  } | null;
  student?: {
    id: string;
    student_code: string;
    phone: string | null;
  } | null;
  created_at?: string;
}

export interface ApiErrorPayload {
  error: {
    code: string;
    message: string;
    details?: Record<string, string[]>;
  };
}
