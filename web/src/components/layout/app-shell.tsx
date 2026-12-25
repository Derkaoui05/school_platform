"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useLocale, useTranslations } from "next-intl";
import {
  BarChart3,
  BookOpen,
  CalendarDays,
  FileText,
  History,
  LogOut,
  ShieldCheck,
} from "lucide-react";
import { useAuthStore } from "@/stores/auth-store";
import { getAdminUrl } from "@/lib/utils";
import { LocaleSwitcher } from "./locale-switcher";

export function AppShell({ children }: { children: React.ReactNode }) {
  const { user, logout } = useAuthStore();
  const locale = useLocale();
  const pathname = usePathname();
  const router = useRouter();
  const tApp = useTranslations("app");
  const tNav = useTranslations("nav");
  const tRoles = useTranslations("roles");

  const prefix = locale === "fr" ? "" : `/${locale}`;

  const navItems =
    user?.role === "student"
      ? [
          { href: `${prefix}/student/absences`, label: tNav("myAbsences"), icon: CalendarDays },
          { href: `${prefix}/student/justifications`, label: tNav("justifications"), icon: FileText },
        ]
      : [
          { href: `${prefix}/professor/today`, label: tNav("today"), icon: CalendarDays },
          { href: `${prefix}/professor/classes`, label: tNav("classes"), icon: BookOpen },
          { href: `${prefix}/professor/history`, label: tNav("history"), icon: History },
          { href: `${prefix}/professor/stats`, label: tNav("stats"), icon: BarChart3 },
        ];

  const handleLogout = async () => {
    await logout();
    router.replace(`${prefix}/login`);
  };

  return (
    <div className="flex min-h-screen flex-col bg-slate-50 md:flex-row">
      <aside className="w-full border-b border-slate-200 bg-white md:w-64 md:border-e md:border-b-0">
        <div className="flex h-16 items-center justify-between border-b border-slate-200 px-5">
          <div className="flex items-center gap-2.5">
            <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold text-sm">
              GA
            </div>
            <span className="text-sm font-semibold text-slate-900">
              {tApp("name")}
            </span>
          </div>
        </div>

        <nav className="flex flex-wrap gap-1 p-3 md:flex-col">
          {navItems.map((item) => {
            const Icon = item.icon;
            const active = pathname === item.href || pathname.startsWith(`${item.href}/`);
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition ${
                  active
                    ? "bg-indigo-50 text-indigo-700"
                    : "text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                }`}
              >
                <Icon className="h-4 w-4 shrink-0" />
                <span>{item.label}</span>
              </Link>
            );
          })}

          {user?.role === "admin" && (
            <a
              href={getAdminUrl()}
              className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-amber-700 hover:bg-amber-50"
            >
              <ShieldCheck className="h-4 w-4 shrink-0" />
              <span>{tNav("adminPanel")}</span>
            </a>
          )}
        </nav>
      </aside>

      <div className="flex flex-1 flex-col">
        <header className="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-6">
          <div className="text-sm">
            <p className="font-medium text-slate-900">{user?.name}</p>
            <p className="text-xs text-slate-500">
              {user ? tRoles(user.role) : ""}
            </p>
          </div>

          <div className="flex items-center gap-3">
            <LocaleSwitcher />
            <button
              type="button"
              onClick={handleLogout}
              className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
            >
              <LogOut className="h-3.5 w-3.5" />
              <span>{tApp("logout")}</span>
            </button>
          </div>
        </header>

        <main className="flex-1 p-6">{children}</main>
      </div>
    </div>
  );
}
