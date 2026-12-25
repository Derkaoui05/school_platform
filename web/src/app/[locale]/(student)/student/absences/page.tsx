"use client";

import { useTranslations } from "next-intl";
import { FileCheck2 } from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";

export default function StudentAbsencesPage() {
  const t = useTranslations("student");

  return (
    <AuthGuard allowedRoles={["student", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-4xl">
          <h1 className="text-2xl font-bold text-slate-900">
            {t("absencesTitle")}
          </h1>
          <p className="mt-1 text-sm text-slate-500">{t("absencesSubtitle")}</p>

          <div className="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <FileCheck2 className="mx-auto h-10 w-10 text-slate-400" />
            <p className="mt-3 text-sm font-medium text-slate-700">
              {t("noAbsences")}
            </p>
            <p className="mt-1 text-xs text-slate-500">{t("phaseNotice")}</p>
          </div>
        </div>
      </AppShell>
    </AuthGuard>
  );
}
