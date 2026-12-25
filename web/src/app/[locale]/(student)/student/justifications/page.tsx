"use client";

import { useEffect, useState } from "react";
import { useTranslations } from "next-intl";
import { FileText, Loader2 } from "lucide-react";
import { AuthGuard } from "@/components/layout/auth-guard";
import { AppShell } from "@/components/layout/app-shell";
import { apiFetch, ApiError } from "@/lib/api";

interface JustificationItem {
  id: string;
  date_from: string;
  date_to: string;
  reason: string;
  status: "pending" | "approved" | "rejected";
  admin_comment: string | null;
  file_original_name: string;
}

const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://localhost:8000";

export default function StudentJustificationsPage() {
  const tApp = useTranslations("app");
  const tNav = useTranslations("nav");

  const [items, setItems] = useState<JustificationItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const load = async () => {
      setLoading(true);
      setError(null);
      try {
        const res = await apiFetch<{ data: JustificationItem[] }>("/justifications");
        setItems(res.data);
      } catch (err) {
        setError(err instanceof ApiError ? err.message : tApp("error"));
      } finally {
        setLoading(false);
      }
    };
    void load();
  }, [tApp]);

  const badge = (status: JustificationItem["status"]) => {
    switch (status) {
      case "approved":
        return "bg-emerald-50 text-emerald-700";
      case "rejected":
        return "bg-red-50 text-red-700";
      default:
        return "bg-amber-50 text-amber-700";
    }
  };

  return (
    <AuthGuard allowedRoles={["student", "admin"]}>
      <AppShell>
        <div className="mx-auto max-w-4xl space-y-6">
          <h1 className="text-2xl font-bold text-slate-900">
            {tNav("justifications")}
          </h1>

          {loading ? (
            <div className="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-12 text-slate-500">
              <Loader2 className="me-2 h-5 w-5 animate-spin" />
              <span className="text-sm">{tApp("loading")}</span>
            </div>
          ) : error ? (
            <div className="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700">
              {error}
            </div>
          ) : items.length === 0 ? (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
              <FileText className="mx-auto h-10 w-10 text-slate-400" />
              <p className="mt-3 text-sm text-slate-600">{tApp("empty")}</p>
            </div>
          ) : (
            <div className="space-y-3">
              {items.map((item) => (
                <div
                  key={item.id}
                  className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="font-semibold text-slate-900">
                      Du {item.date_from} au {item.date_to}
                    </p>
                    <span
                      className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${badge(item.status)}`}
                    >
                      {item.status}
                    </span>
                  </div>
                  <p className="mt-2 text-sm text-slate-600">{item.reason}</p>
                  {item.admin_comment && (
                    <p className="mt-2 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-700">
                      <strong>Commentaire admin :</strong> {item.admin_comment}
                    </p>
                  )}
                  <a
                    href={`${API_BASE_URL}/api/v1/justifications/${item.id}/file`}
                    target="_blank"
                    rel="noreferrer"
                    className="mt-3 inline-block text-xs font-medium text-indigo-600 hover:underline"
                  >
                    {item.file_original_name}
                  </a>
                </div>
              ))}
            </div>
          )}
        </div>
      </AppShell>
    </AuthGuard>
  );
}
