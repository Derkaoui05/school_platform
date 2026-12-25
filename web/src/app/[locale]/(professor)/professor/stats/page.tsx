"use client";

import { useEffect, useState } from "react";
import { useTranslations } from "next-intl";
import { BarChart3, Download, Loader2 } from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";

interface OverviewStats {
  total_records: number;
  absent_count: number;
  late_count: number;
  total_absence_hours: number;
  unjustified_absence_hours: number;
  absence_rate_percent: number;
}

interface RateRow {
  id: string;
  label: string;
  total_records: number;
  absent_count: number;
  absence_hours: number;
  unjustified_hours: number;
  absence_rate_percent: number;
}

interface TrendRow {
  date: string;
  absent_count: number;
  absence_hours: number;
}

const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://localhost:8000";

export default function ProfessorStatsPage() {
  const t = useTranslations("professor");
  const tApp = useTranslations("app");

  const [overview, setOverview] = useState<OverviewStats | null>(null);
  const [groupBy, setGroupBy] = useState<"class" | "subject" | "student">("class");
  const [rates, setRates] = useState<RateRow[]>([]);
  const [trends, setTrends] = useState<TrendRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const load = async () => {
      setLoading(true);
      setError(null);
      try {
        const [ovRes, ratesRes, trendsRes] = await Promise.all([
          apiFetch<{ data: OverviewStats }>("/dashboard/overview"),
          apiFetch<{ data: RateRow[] }>(`/dashboard/absence-rates?group_by=${groupBy}`),
          apiFetch<{ data: TrendRow[] }>("/dashboard/trends"),
        ]);
        setOverview(ovRes.data);
        setRates(ratesRes.data);
        setTrends(trendsRes.data);
      } catch (err) {
        setError(err instanceof ApiError ? err.message : tApp("error"));
      } finally {
        setLoading(false);
      }
    };
    void load();
  }, [groupBy, tApp]);

  const maxHours = Math.max(1, ...trends.map((item) => item.absence_hours));

  return (
    <AuthGuard allowedRoles={["professor", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-5xl space-y-6">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 className="text-2xl font-bold text-slate-900">
                {t("statsTitle")}
              </h1>
              <p className="mt-1 text-sm text-slate-500">
                Taux d’absence et tendances pour vos matières et classes.
              </p>
            </div>

            <div className="flex items-center gap-2">
              <a
                href={`${API_BASE_URL}/api/v1/exports/absences?format=xlsx`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
              >
                <Download className="h-3.5 w-3.5" />
                Excel
              </a>
              <a
                href={`${API_BASE_URL}/api/v1/exports/absences?format=pdf`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-medium text-white hover:bg-indigo-500"
              >
                <Download className="h-3.5 w-3.5" />
                PDF
              </a>
            </div>
          </div>

          {error && (
            <div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
              {error}
            </div>
          )}

          {loading ? (
            <div className="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-12 text-slate-500">
              <Loader2 className="me-2 h-5 w-5 animate-spin" />
              <span className="text-sm">{tApp("loading")}</span>
            </div>
          ) : (
            <>
              {overview && (
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                  <div className="rounded-xl border border-slate-200 bg-white p-4">
                    <p className="text-xs text-slate-500">Taux d’absence</p>
                    <p className="mt-1 text-2xl font-bold text-indigo-600">
                      {overview.absence_rate_percent}%
                    </p>
                  </div>
                  <div className="rounded-xl border border-slate-200 bg-white p-4">
                    <p className="text-xs text-slate-500">Heures d’absence</p>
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
                </div>
              )}

              <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                  <h2 className="text-base font-semibold text-slate-900">
                    Répartition des absences
                  </h2>
                  <div className="inline-flex rounded-lg border border-slate-200 p-0.5">
                    {(
                      [
                        ["class", "Par classe"],
                        ["subject", "Par matière"],
                        ["student", "Par étudiant"],
                      ] as const
                    ).map(([value, label]) => (
                      <button
                        key={value}
                        type="button"
                        onClick={() => setGroupBy(value)}
                        className={`rounded-md px-3 py-1 text-xs font-medium ${
                          groupBy === value
                            ? "bg-indigo-600 text-white"
                            : "text-slate-600 hover:bg-slate-100"
                        }`}
                      >
                        {label}
                      </button>
                    ))}
                  </div>
                </div>

                {rates.length === 0 ? (
                  <p className="py-6 text-center text-sm text-slate-500">
                    {tApp("empty")}
                  </p>
                ) : (
                  <div className="overflow-x-auto">
                    <table className="w-full text-start text-sm">
                      <thead className="border-b border-slate-200 text-xs font-semibold text-slate-600">
                        <tr>
                          <th className="py-2 text-start">Libellé</th>
                          <th className="py-2 text-end">Absences</th>
                          <th className="py-2 text-end">Heures</th>
                          <th className="py-2 text-end">Non justifiées</th>
                          <th className="py-2 text-end">Taux</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100">
                        {rates.map((row) => (
                          <tr key={row.id}>
                            <td className="py-2.5 font-medium text-slate-900">
                              {row.label}
                            </td>
                            <td className="py-2.5 text-end text-slate-600">
                              {row.absent_count}
                            </td>
                            <td className="py-2.5 text-end text-slate-600">
                              {row.absence_hours}h
                            </td>
                            <td className="py-2.5 text-end text-red-600">
                              {row.unjustified_hours}h
                            </td>
                            <td className="py-2.5 text-end font-semibold text-indigo-600">
                              {row.absence_rate_percent}%
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>

              <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="mb-4 flex items-center gap-2">
                  <BarChart3 className="h-4 w-4 text-indigo-600" />
                  <h2 className="text-base font-semibold text-slate-900">
                    Tendance des heures d’absence
                  </h2>
                </div>

                {trends.length === 0 ? (
                  <p className="py-6 text-center text-sm text-slate-500">
                    {tApp("empty")}
                  </p>
                ) : (
                  <div className="flex items-end gap-2 overflow-x-auto pt-4">
                    {trends.map((item) => {
                      const height = Math.max(
                        12,
                        Math.round((item.absence_hours / maxHours) * 140),
                      );
                      return (
                        <div
                          key={item.date}
                          className="flex min-w-14 flex-col items-center gap-1"
                        >
                          <span className="text-[11px] font-medium text-slate-600">
                            {item.absence_hours}h
                          </span>
                          <div
                            className="w-8 rounded-t-md bg-indigo-500"
                            style={{ height: `${height}px` }}
                          />
                          <span className="text-[10px] text-slate-500">
                            {item.date.slice(5)}
                          </span>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>
            </>
          )}
        </div>
      </AppShell>
    </AuthGuard>
  );
}
