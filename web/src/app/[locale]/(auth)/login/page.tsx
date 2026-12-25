"use client";

import { useState, type FormEvent } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useLocale, useTranslations } from "next-intl";
import { AlertCircle, Loader2 } from "lucide-react";
import { useAuthStore } from "@/stores/auth-store";
import { ApiError } from "@/lib/api";
import { getAdminUrl } from "@/lib/utils";
import { LocaleSwitcher } from "@/components/layout/locale-switcher";

export default function LoginPage() {
  const tApp = useTranslations("app");
  const tAuth = useTranslations("auth");
  const locale = useLocale();
  const router = useRouter();
  const { login, loading } = useAuthStore();

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [remember, setRemember] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const prefix = locale === "fr" ? "" : `/${locale}`;

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);

    try {
      const user = await login(email, password, remember);
      if (user.role === "admin") {
        window.location.href = getAdminUrl();
        return;
      }
      if (user.role === "professor") {
        router.replace(`${prefix}/professor/today`);
        return;
      }
      router.replace(`${prefix}/student/absences`);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
      } else {
        setError(tAuth("invalidCredentials"));
      }
    }
  };

  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-12">
      <div className="absolute end-4 top-4">
        <LocaleSwitcher />
      </div>

      <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div className="mb-8 text-center">
          <div className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">
            GA
          </div>
          <h1 className="text-2xl font-bold tracking-tight text-slate-900">
            {tAuth("loginTitle")}
          </h1>
          <p className="mt-1 text-sm text-slate-500">
            {tAuth("loginSubtitle")}
          </p>
        </div>

        {error && (
          <div
            role="alert"
            className="mb-5 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
          >
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
            <span>{error}</span>
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label
              htmlFor="email"
              className="mb-1.5 block text-sm font-medium text-slate-700"
            >
              {tAuth("email")}
            </label>
            <input
              id="email"
              type="email"
              required
              autoComplete="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
              placeholder="prof.math@school.test"
            />
          </div>

          <div>
            <label
              htmlFor="password"
              className="mb-1.5 block text-sm font-medium text-slate-700"
            >
              {tAuth("password")}
            </label>
            <input
              id="password"
              type="password"
              required
              autoComplete="current-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
            />
          </div>

          <div className="flex items-center justify-between text-sm">
            <label className="flex items-center gap-2 text-slate-600">
              <input
                type="checkbox"
                checked={remember}
                onChange={(e) => setRemember(e.target.checked)}
                className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
              />
              <span>{tAuth("rememberMe")}</span>
            </label>

            <Link
              href={`${prefix}/forgot-password`}
              className="font-medium text-indigo-600 hover:text-indigo-500"
            >
              {tAuth("forgotPassword")}
            </Link>
          </div>

          <button
            type="submit"
            disabled={loading}
            className="flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60"
          >
            {loading && <Loader2 className="h-4 w-4 animate-spin" />}
            <span>{tAuth("signIn")}</span>
          </button>
        </form>

        <p className="mt-6 text-center text-xs text-slate-500">
          {tAuth("adminRedirectNotice")}{" "}
          <a
            href={getAdminUrl()}
            className="font-medium text-indigo-600 hover:underline"
          >
            {tApp("name")} Admin
          </a>
        </p>
      </div>
    </div>
  );
}
