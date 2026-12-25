"use client";

import { useEffect, useMemo, useState } from "react";
import { useParams, useRouter } from "next/navigation";
import { useLocale, useTranslations } from "next-intl";
import {
  AlertCircle,
  ArrowLeft,
  CheckCircle2,
  Loader2,
} from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";

type AttendanceStatus = "present" | "absent" | "late";

interface SheetStudent {
  student_id: string;
  student_code: string;
  student_name: string;
  status: AttendanceStatus;
  late_minutes: number | null;
  note: string | null;
}

interface SheetResponse {
  session: {
    id: string;
    session_date: string;
    start_time: string;
    end_time: string;
    duration_minutes: number;
    class_name: string;
    subject_name: string;
    room: string | null;
    status: string;
    submitted_at: string | null;
    edit_deadline: string | null;
  };
  students: SheetStudent[];
}

const LATE_PRESETS = [5, 10, 15, 30];

export default function AttendanceSheetPage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const locale = useLocale();
  const tApp = useTranslations("app");
  const prefix = locale === "fr" ? "" : `/${locale}`;

  const [session, setSession] = useState<SheetResponse["session"] | null>(null);
  const [students, setStudents] = useState<SheetStudent[]>([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  useEffect(() => {
    const load = async () => {
      setLoading(true);
      setError(null);
      try {
        const res = await apiFetch<{ data: SheetResponse }>(
          `/sessions/${params.id}/attendance`,
        );
        setSession(res.data.session);
        setStudents(res.data.students);
      } catch (err) {
        setError(err instanceof ApiError ? err.message : tApp("error"));
      } finally {
        setLoading(false);
      }
    };
    void load();
  }, [params.id, tApp]);

  const counts = useMemo(() => {
    return students.reduce(
      (acc, s) => {
        acc[s.status] += 1;
        return acc;
      },
      { present: 0, absent: 0, late: 0 },
    );
  }, [students]);

  const setStatus = (studentId: string, status: AttendanceStatus) => {
    setSuccess(null);
    setStudents((prev) =>
      prev.map((s) =>
        s.student_id === studentId
          ? {
              ...s,
              status,
              late_minutes:
                status === "late" ? (s.late_minutes ?? 10) : null,
            }
          : s,
      ),
    );
  };

  const setLateMinutes = (studentId: string, minutes: number) => {
    setStudents((prev) =>
      prev.map((s) =>
        s.student_id === studentId ? { ...s, late_minutes: minutes } : s,
      ),
    );
  };

  const handleSubmit = async () => {
    setSaving(true);
    setError(null);
    setSuccess(null);

    try {
      const res = await apiFetch<{ data: SheetResponse }>(
        `/sessions/${params.id}/attendance`,
        {
          method: "PUT",
          body: {
            submit: true,
            records: students.map((s) => ({
              student_id: s.student_id,
              status: s.status,
              late_minutes: s.status === "late" ? (s.late_minutes ?? 10) : null,
              note: s.note,
            })),
          },
        },
      );
      setSession(res.data.session);
      setStudents(res.data.students);
      setSuccess("Feuille de présence soumise avec succès.");
    } catch (err) {
      setError(err instanceof ApiError ? err.message : tApp("error"));
    } finally {
      setSaving(false);
    }
  };

  return (
    <AuthGuard allowedRoles={["professor", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-3xl pb-24">
          <button
            type="button"
            onClick={() => router.push(`${prefix}/professor/today`)}
            className="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900"
          >
            <ArrowLeft className="h-4 w-4" />
            <span>Retour</span>
          </button>

          {loading ? (
            <div className="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-12 text-slate-500">
              <Loader2 className="me-2 h-5 w-5 animate-spin" />
              <span className="text-sm">{tApp("loading")}</span>
            </div>
          ) : (
            <>
              {session && (
                <div className="mb-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                  <h1 className="text-xl font-bold text-slate-900">
                    {session.class_name} — {session.subject_name}
                  </h1>
                  <p className="mt-1 text-sm text-slate-500">
                    {session.session_date} • {session.start_time.slice(0, 5)} –{" "}
                    {session.end_time.slice(0, 5)} ({session.duration_minutes} min)
                    {session.room ? ` • Salle ${session.room}` : ""}
                  </p>

                  <div className="mt-4 flex flex-wrap gap-2 text-xs font-semibold">
                    <span className="rounded-full bg-emerald-50 px-3 py-1 text-emerald-700">
                      Présents : {counts.present}
                    </span>
                    <span className="rounded-full bg-red-50 px-3 py-1 text-red-700">
                      Absents : {counts.absent}
                    </span>
                    <span className="rounded-full bg-amber-50 px-3 py-1 text-amber-700">
                      Retards : {counts.late}
                    </span>
                  </div>
                </div>
              )}

              {error && (
                <div className="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                  <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                  <span>{error}</span>
                </div>
              )}

              {success && (
                <div className="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
                  <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />
                  <span>{success}</span>
                </div>
              )}

              <div className="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                {students.map((student) => (
                  <div key={student.student_id} className="p-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                      <div>
                        <p className="font-semibold text-slate-900">
                          {student.student_name}
                        </p>
                        <p className="text-xs text-slate-500">
                          {student.student_code}
                        </p>
                      </div>

                      <div className="grid grid-cols-3 gap-1.5 sm:flex">
                        {(
                          [
                            ["present", "Présent", "bg-emerald-600 text-white"],
                            ["absent", "Absent", "bg-red-600 text-white"],
                            ["late", "Retard", "bg-amber-500 text-white"],
                          ] as const
                        ).map(([value, label, activeClass]) => (
                          <button
                            key={value}
                            type="button"
                            onClick={() => setStatus(student.student_id, value)}
                            className={`min-h-10 rounded-lg border px-3 py-2 text-xs font-semibold transition ${
                              student.status === value
                                ? `${activeClass} border-transparent shadow-sm`
                                : "border-slate-200 bg-white text-slate-600 hover:bg-slate-50"
                            }`}
                          >
                            {label}
                          </button>
                        ))}
                      </div>
                    </div>

                    {student.status === "late" && (
                      <div className="mt-3 flex flex-wrap items-center gap-2 ps-1">
                        <span className="text-xs text-slate-500">Minutes :</span>
                        {LATE_PRESETS.map((min) => (
                          <button
                            key={min}
                            type="button"
                            onClick={() => setLateMinutes(student.student_id, min)}
                            className={`rounded-md px-2.5 py-1 text-xs font-medium ${
                              student.late_minutes === min
                                ? "bg-amber-100 text-amber-800 ring-1 ring-amber-400"
                                : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                            }`}
                          >
                            +{min}m
                          </button>
                        ))}
                      </div>
                    )}
                  </div>
                ))}
              </div>

              <div className="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white/95 p-4 backdrop-blur md:ps-64">
                <div className="mx-auto flex max-w-3xl items-center justify-between gap-4">
                  <div className="text-xs text-slate-600">
                    {students.length} élèves • {counts.absent} absent(s) •{" "}
                    {counts.late} retard(s)
                  </div>
                  <button
                    type="button"
                    disabled={saving || students.length === 0}
                    onClick={handleSubmit}
                    className="inline-flex min-h-11 items-center gap-2 rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60"
                  >
                    {saving && <Loader2 className="h-4 w-4 animate-spin" />}
                    <span>{tApp("submit")}</span>
                  </button>
                </div>
              </div>
            </>
          )}
        </div>
      </AppShell>
    </AuthGuard>
  );
}
