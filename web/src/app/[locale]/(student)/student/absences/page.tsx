"use client";

import { useEffect, useState, type FormEvent } from "react";
import { useTranslations } from "next-intl";
import {
  AlertCircle,
  CheckCircle2,
  FileCheck2,
  Loader2,
  Upload,
} from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";
import { useAuthStore } from "@/stores/auth-store";

interface AbsenceRecordItem {
  id: string;
  status: "absent" | "late";
  late_minutes: number | null;
  is_justified: boolean;
  course_session: {
    session_date: string;
    start_time: string;
    end_time: string;
    duration_minutes: number;
    teaching_assignment: {
      subject: { name: string };
      school_class: { name: string };
    };
  };
}

interface StudentOverview {
  total_absence_hours: number;
  unjustified_absence_hours: number;
  late_count: number;
  pending_justifications: number;
}

export default function StudentAbsencesPage() {
  const t = useTranslations("student");
  const tApp = useTranslations("app");
  const { user } = useAuthStore();

  const [overview, setOverview] = useState<StudentOverview | null>(null);
  const [absences, setAbsences] = useState<AbsenceRecordItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [reason, setReason] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [feedback, setFeedback] = useState<string | null>(null);

  const loadData = async () => {
    if (!user?.student?.id) return;
    setLoading(true);
    setError(null);
    try {
      const [ovRes, absRes] = await Promise.all([
        apiFetch<{ data: StudentOverview }>("/dashboard/overview"),
        apiFetch<{ data: AbsenceRecordItem[] }>(
          `/students/${user.student.id}/absences`,
        ),
      ]);
      setOverview(ovRes.data);
      setAbsences(absRes.data);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : tApp("error"));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void loadData();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [user?.student?.id]);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!file) return;
    setSubmitting(true);
    setError(null);
    setFeedback(null);

    try {
      const formData = new FormData();
      formData.append("date_from", dateFrom);
      formData.append("date_to", dateTo);
      formData.append("reason", reason);
      formData.append("file", file);

      await apiFetch("/justifications", {
        method: "POST",
        body: formData,
      });

      setDateFrom("");
      setDateTo("");
      setReason("");
      setFile(null);
      setFeedback("Justificatif envoyé avec succès. En attente de validation.");
      await loadData();
    } catch (err) {
      setError(err instanceof ApiError ? err.message : tApp("error"));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthGuard allowedRoles={["student", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-4xl space-y-6">
          <div>
            <h1 className="text-2xl font-bold text-slate-900">
              {t("absencesTitle")}
            </h1>
            <p className="mt-1 text-sm text-slate-500">{t("absencesSubtitle")}</p>
          </div>

          {overview && (
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Total heures</p>
                <p className="mt-1 text-2xl font-bold text-slate-900">
                  {overview.total_absence_hours}h
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Non justifiées</p>
                <p className="mt-1 text-2xl font-bold text-red-600">
                  {overview.unjustified_absence_hours}h
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Retards</p>
                <p className="mt-1 text-2xl font-bold text-amber-600">
                  {overview.late_count}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Justificatifs en attente</p>
                <p className="mt-1 text-2xl font-bold text-indigo-600">
                  {overview.pending_justifications}
                </p>
              </div>
            </div>
          )}

          {error && (
            <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
              <span>{error}</span>
            </div>
          )}

          {feedback && (
            <div className="flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
              <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />
              <span>{feedback}</span>
            </div>
          )}

          <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 className="text-base font-semibold text-slate-900">
              {t("submitJustification")}
            </h2>
            <form onSubmit={handleSubmit} className="mt-4 grid gap-4 sm:grid-cols-2">
              <div>
                <label className="mb-1 block text-xs font-medium text-slate-600">
                  Du
                </label>
                <input
                  type="date"
                  required
                  value={dateFrom}
                  onChange={(e) => setDateFrom(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />
              </div>
              <div>
                <label className="mb-1 block text-xs font-medium text-slate-600">
                  Au
                </label>
                <input
                  type="date"
                  required
                  value={dateTo}
                  onChange={(e) => setDateTo(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />
              </div>
              <div className="sm:col-span-2">
                <label className="mb-1 block text-xs font-medium text-slate-600">
                  Motif
                </label>
                <textarea
                  required
                  rows={2}
                  value={reason}
                  onChange={(e) => setReason(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                  placeholder="Certificat médical, rendez-vous..."
                />
              </div>
              <div className="sm:col-span-2">
                <label className="mb-1 block text-xs font-medium text-slate-600">
                  Pièce jointe (PDF, JPG, PNG — max 5 Mo)
                </label>
                <input
                  type="file"
                  required
                  accept=".pdf,.jpg,.jpeg,.png,.webp"
                  onChange={(e) => setFile(e.target.files?.[0] ?? null)}
                  className="block w-full text-sm text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                />
              </div>
              <div className="sm:col-span-2">
                <button
                  type="submit"
                  disabled={submitting}
                  className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60"
                >
                  {submitting ? (
                    <Loader2 className="h-4 w-4 animate-spin" />
                  ) : (
                    <Upload className="h-4 w-4" />
                  )}
                  <span>{tApp("submit")}</span>
                </button>
              </div>
            </form>
          </div>

          {loading ? (
            <div className="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-10 text-slate-500">
              <Loader2 className="me-2 h-5 w-5 animate-spin" />
              <span className="text-sm">{tApp("loading")}</span>
            </div>
          ) : absences.length === 0 ? (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
              <FileCheck2 className="mx-auto h-10 w-10 text-slate-400" />
              <p className="mt-3 text-sm font-medium text-slate-700">
                {t("noAbsences")}
              </p>
            </div>
          ) : (
            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
              <table className="w-full text-start text-sm">
                <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                  <tr>
                    <th className="px-4 py-3 text-start">Date</th>
                    <th className="px-4 py-3 text-start">Matière</th>
                    <th className="px-4 py-3 text-start">Statut</th>
                    <th className="px-4 py-3 text-start">Durée</th>
                    <th className="px-4 py-3 text-start">Justification</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-200">
                  {absences.map((item) => (
                    <tr key={item.id}>
                      <td className="px-4 py-3">
                        {item.course_session.session_date}
                      </td>
                      <td className="px-4 py-3 font-medium text-slate-900">
                        {item.course_session.teaching_assignment.subject.name}
                      </td>
                      <td className="px-4 py-3">
                        <span
                          className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${
                            item.status === "absent"
                              ? "bg-red-50 text-red-700"
                              : "bg-amber-50 text-amber-700"
                          }`}
                        >
                          {item.status === "absent"
                            ? "Absent"
                            : `Retard (${item.late_minutes ?? 0} min)`}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-slate-600">
                        {item.course_session.duration_minutes} min
                      </td>
                      <td className="px-4 py-3">
                        {item.is_justified ? (
                          <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                            Justifiée
                          </span>
                        ) : (
                          <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                            Non justifiée
                          </span>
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
