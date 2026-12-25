"use client";

import { useLocale } from "next-intl";
import { usePathname, useRouter } from "next/navigation";
import { useAuthStore } from "@/stores/auth-store";
import type { AppLocale } from "@/types/api";

const LOCALES: { code: AppLocale; label: string }[] = [
  { code: "fr", label: "FR" },
  { code: "en", label: "EN" },
  { code: "ar", label: "ع" },
];

export function LocaleSwitcher() {
  const currentLocale = useLocale() as AppLocale;
  const router = useRouter();
  const pathname = usePathname();
  const { user, setLocale } = useAuthStore();

  const handleChange = async (nextLocale: AppLocale) => {
    if (nextLocale === currentLocale) return;

    if (user) {
      try {
        await setLocale(nextLocale);
      } catch {
        // Ignore network errors while still switching UI locale
      }
    }

    const segments = pathname.split("/");
    if (["fr", "en", "ar"].includes(segments[1])) {
      segments[1] = nextLocale;
    } else {
      segments.splice(1, 0, nextLocale);
    }

    const target = segments.join("/") || "/";
    router.push(nextLocale === "fr" ? target.replace(/^\/fr(\/|$)/, "/") : target);
  };

  return (
    <div
      className="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5 shadow-sm"
      role="group"
      aria-label="Language switcher"
    >
      {LOCALES.map((loc) => (
        <button
          key={loc.code}
          type="button"
          onClick={() => handleChange(loc.code)}
          className={`rounded-md px-2.5 py-1 text-xs font-medium transition ${
            currentLocale === loc.code
              ? "bg-indigo-600 text-white shadow-sm"
              : "text-slate-600 hover:bg-slate-100"
          }`}
        >
          {loc.label}
        </button>
      ))}
    </div>
  );
}
