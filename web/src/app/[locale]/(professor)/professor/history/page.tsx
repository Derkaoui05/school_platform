"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useLocale, useTranslations } from "next-intl";
import { CheckCircle2, Clock, History, Loader2 } from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";

interface SessionItem {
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

export default function ProfessorHistoryPage() {
  const t = useTranslations("professor");
  const tApp = useTranslations("app");
  const locale = useLocale();
  const prefix = locale === "fr" ? "" : `/${locale}`;

  const [sessions, setSessions] = useState<SessionItem[]>([]);
  const [statusFilter, setStatusFilter] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const load = async () => {
    setLoading(true);
    setError(null);
    try {
      const qs = new URLSearchParams({ per_page: "30" });
      if (statusFilter) qs.set("status", statusFilter);
      if (from) qs.set("from", from);
      if (to) qs.set("to", to);

      const res = await apiFetch<{ data: SessionItem[] }>(
        `/sessions?${qs.toString()}`,
      );
      setSessions(res.data);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : tApp("error"));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [statusFilter, from, to]);

  const badge = (status: SessionItem["status"]) => {
    switch (status) {
      case "submitted":
        return "bg-emerald-50 text-emerald-700";
      case "in_progress":
        return "bg-amber-50 text-amber-700";
      case "cancelled":
        return "bg-red-50 text-red-700";
      default:
        return "bg-indigo-50 text-indigo-700";
    }
  };

  return (
    <AuthGuard allowedRoles={["professor", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-5xl space-y-6">
          <div>
            <h1 className="text-2xl font-bold text-slate-900">
              {t("historyTitle")}
            </h1>
            <p className="mt-1 text-sm text-slate-500">
              Consultez vos séances passées et ouvrez une feuille dans la fenêtre de 48h.
            </p>
          </div>

          <div className="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">
                Du
              </label>
              <input
                type="date"
                value={from}
                onChange={(e) => setFrom(e.target.value)}
                className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">
                Au
              </label>
              <input
                type="date"
                value={to}
                onChange={(e) => setTo(e.target.value)}
                className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-600">
                Statut
              </label>
              <select
                value={statusFilter}
                onChange={(e) => setStatusFilter(e.target.value)}
                className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
              >
                <option value="">Tous</option>
                <option value="scheduled">Planifiée</option>
                <option value="in_progress">En cours</option>
                <option value="submitted">Soumise</option>
                <option value="cancelled">Annulée</option>
              </select>
            </div>
          </div>

          {loading ? (
            <div className="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-12 text-slate-500">
              <Loader2 className="me-2 h-5 w-5 animate-spin" />
              <span className="text-sm">{tApp("loading")}</span>
            </div>
          ) : error ? (
            <div className="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700">
              {error}
            </div>
          ) : sessions.length === 0 ? (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
              <History className="mx-auto h-10 w-10 text-slate-400" />
              <p className="mt-3 text-sm text-slate-600">{tApp("empty")}</p>
            </div>
          ) : (
            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
              <table className="w-full text-start text-sm">
                <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                  <tr>
                    <th className="px-4 py-3 text-start">Date</th>
                    <th className="px-4 py-3 text-start">Horaire</th>
                    <th className="px-4 py-3 text-start">Classe</th>
                    <th className="px-4 py-3 text-start">Matière</th>
                    <th className="px-4 py-3 text-start">Statut</th>
                    <th className="px-4 py-3 text-end">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-200">
                  {sessions.map((session) => (
                    <tr key={session.id} className="hover:bg-slate-50">
                      <td className="px-4 py-3">{session.session_date}</td>
                      <td className="px-4 py-3 text-slate-600">
                        <span className="inline-flex items-center gap-1">
                          <Clock className="h-3.5 w-3.5" />
                          {session.start_time.slice(0, 5)} –{" "}
                          {session.end_time.slice(0, 5)}
                        </span>
                      </td>
                      <td className="px-4 py-3 font-medium text-slate-900">
                        {session.teaching_assignment.school_class.name}
                      </td>
                      <td className="px-4 py-3 text-slate-700">
                        {session.teaching_assignment.subject.name}
                      </td>
                      <td className="px-4 py-3">
                        <span
                          className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ${badge(session.status)}`}
                        >
                          {session.status === "submitted" && (
                            <CheckCircle2 className="h-3 w-3" />
                          )}
                          {session.status}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-end">
                        {session.status !== "cancelled" && (
                          <Link
                            href={`${prefix}/professor/sessions/${session.id}/attendance`}
                            className="text-xs font-semibold text-indigo-600 hover:text-indigo-500"
                          >
                            Ouvrir
                          </Link>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </AppShell>
    </AuthGuard>
  );
}
