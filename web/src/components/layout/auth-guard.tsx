"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";
import { useLocale, useTranslations } from "next-intl";
import { useAuthStore } from "@/stores/auth-store";
import type { UserRole } from "@/types/api";

export function AuthGuard({
  allowedRoles,
  children,
}: {
  allowedRoles: UserRole[];
  children: React.ReactNode;
}) {
  const { user, initialized, fetchMe } = useAuthStore();
  const router = useRouter();
  const locale = useLocale();
  const t = useTranslations("app");

  useEffect(() => {
    if (!initialized) {
      void fetchMe();
    }
  }, [initialized, fetchMe]);

  useEffect(() => {
    if (!initialized) return;

    const prefix = locale === "fr" ? "" : `/${locale}`;
    if (!user) {
      router.replace(`${prefix}/login`);
      return;
    }

    if (!allowedRoles.includes(user.role)) {
      if (user.role === "professor") {
        router.replace(`${prefix}/professor/today`);
      } else if (user.role === "student") {
        router.replace(`${prefix}/student/absences`);
      } else {
        router.replace(`${prefix}/login`);
      }
    }
  }, [initialized, user, allowedRoles, router, locale]);

  if (!initialized || !user || !allowedRoles.includes(user.role)) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-slate-50">
        <div className="flex items-center gap-3 text-slate-600">
          <div className="h-5 w-5 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent" />
          <span className="text-sm font-medium">{t("loading")}</span>
        </div>
      </div>
    );
  }

  return <>{children}</>;
}
