"use client";

import { useEffect, useState } from "react";
import { useTranslations } from "next-intl";
import { BookOpen, Loader2, Users } from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";

interface SchoolClassItem {
  id: string;
  name: string;
  level: string | null;
  capacity: number | null;
  active_students_count: number;
  academic_year?: { name: string };
}

export default function ProfessorClassesPage() {
  const t = useTranslations("professor");
  const tApp = useTranslations("app");

  const [classes, setClasses] = useState<SchoolClassItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const load = async () => {
      setLoading(true);
      setError(null);
      try {
        const res = await apiFetch<{ data: SchoolClassItem[] }>("/classes?per_page=50");
        setClasses(res.data);
      } catch (err) {
        setError(err instanceof ApiError ? err.message : tApp("error"));
      } finally {
        setLoading(false);
      }
    };
    void load();
  }, [tApp]);

  return (
    <AuthGuard allowedRoles={["professor", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-4xl">
          <div className="mb-6">
            <h1 className="text-2xl font-bold text-slate-900">
              {t("classesTitle")}
            </h1>
            <p className="mt-1 text-sm text-slate-500">
              Classes qui vous sont affectées pour l’année scolaire en cours.
            </p>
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
          ) : classes.length === 0 ? (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
              <BookOpen className="mx-auto h-10 w-10 text-slate-400" />
              <p className="mt-3 text-sm text-slate-600">{tApp("empty")}</p>
            </div>
          ) : (
            <div className="grid gap-4 sm:grid-cols-2">
              {classes.map((cls) => (
                <div
                  key={cls.id}
                  className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                  <div className="flex items-start justify-between">
                    <div>
                      <h2 className="text-lg font-semibold text-slate-900">
                        {cls.name}
                      </h2>
                      <p className="mt-0.5 text-sm text-slate-500">
                        {cls.level || cls.academic_year?.name || "—"}
                      </p>
                    </div>
                    <span className="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                      <Users className="h-3.5 w-3.5" />
                      {cls.active_students_count}
                      {cls.capacity ? ` / ${cls.capacity}` : ""}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </AppShell>
    </AuthGuard>
  );
}
