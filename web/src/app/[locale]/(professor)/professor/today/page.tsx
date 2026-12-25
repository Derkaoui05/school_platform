"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useLocale, useTranslations } from "next-intl";
import { CalendarDays, CheckCircle2, Clock, DoorOpen, Loader2 } from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";

interface TodaySession {
  id: string;
  session_date: string;
  start_time: string;
  end_time: string;
  duration_minutes: number;
  room: string | null;
  type: "regular" | "makeup";
  status: "scheduled" | "in_progress" | "submitted" | "cancelled";
  teaching_assignment: {
    subject: { name: string };
    school_class: { name: string };
  };
}

export default function ProfessorTodayPage() {
  const t = useTranslations("professor");
  const tApp = useTranslations("app");
  const locale = useLocale();
  const prefix = locale === "fr" ? "" : `/${locale}`;

  const [sessions, setSessions] = useState<TodaySession[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadSessions = async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await apiFetch<{ data: TodaySession[] }>("/sessions/today");
      setSessions(res.data);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : tApp("error"));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void loadSessions();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const statusBadge = (status: TodaySession["status"]) => {
    switch (status) {
      case "submitted":
        return "bg-emerald-50 text-emerald-700 border-emerald-200";
      case "in_progress":
        return "bg-amber-50 text-amber-700 border-amber-200";
      case "cancelled":
        return "bg-red-50 text-red-700 border-red-200";
      default:
        return "bg-indigo-50 text-indigo-700 border-indigo-200";
    }
  };

  return (
    <AuthGuard allowedRoles={["professor", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-4xl">
          <div className="mb-6">
            <h1 className="text-2xl font-bold text-slate-900">
              {t("todayTitle")}
            </h1>
            <p className="mt-1 text-sm text-slate-500">{t("todaySubtitle")}</p>
          </div>

          {loading ? (
            <div className="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-12 text-slate-500">
              <Loader2 className="me-2 h-5 w-5 animate-spin" />
              <span className="text-sm">{tApp("loading")}</span>
            </div>
          ) : error ? (
            <div className="rounded-xl border border-red-200 bg-red-50 p-6 text-center">
              <p className="text-sm font-medium text-red-700">{error}</p>
              <button
                type="button"
                onClick={loadSessions}
                className="mt-3 rounded-lg bg-red-600 px-4 py-1.5 text-xs font-medium text-white hover:bg-red-500"
              >
                {tApp("retry")}
              </button>
            </div>
          ) : sessions.length === 0 ? (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
              <CalendarDays className="mx-auto h-10 w-10 text-slate-400" />
              <p className="mt-3 text-sm font-medium text-slate-700">
                {t("noSessionsToday")}
              </p>
            </div>
          ) : (
            <div className="grid gap-3">
              {sessions.map((session) => (
                <Link
                  key={session.id}
                  href={`${prefix}/professor/sessions/${session.id}/attendance`}
                  className="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow-md sm:flex-row sm:items-center"
                >
                  <div>
                    <div className="flex items-center gap-2">
                      <span className="text-base font-semibold text-slate-900">
                        {session.teaching_assignment.school_class.name}
                      </span>
                      <span className="text-slate-300">•</span>
                      <span className="text-sm font-medium text-indigo-700">
                        {session.teaching_assignment.subject.name}
                      </span>
                      {session.type === "makeup" && (
                        <span className="rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-medium text-purple-700">
                          Rattrapage
                        </span>
                      )}
                    </div>

                    <div className="mt-2 flex flex-wrap items-center gap-4 text-xs text-slate-500">
                      <span className="inline-flex items-center gap-1">
                        <Clock className="h-3.5 w-3.5" />
                        {session.start_time.slice(0, 5)} – {session.end_time.slice(0, 5)} ({session.duration_minutes} min)
                      </span>
                      {session.room && (
                        <span className="inline-flex items-center gap-1">
                          <DoorOpen className="h-3.5 w-3.5" />
                          {session.room}
                        </span>
                      )}
                    </div>
                  </div>

                  <div className="flex items-center gap-2">
                    <span
                      className={`inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-medium ${statusBadge(session.status)}`}
                    >
                      {session.status === "submitted" && (
                        <CheckCircle2 className="h-3.5 w-3.5" />
                      )}
                      {session.status}
                    </span>
                  </div>
                </Link>
              ))}
            </div>
          )}
        </div>
      </AppShell>
    </AuthGuard>
  );
}
