"use client";

import { create } from "zustand";
import { apiFetch } from "@/lib/api";
import type { AppLocale, UserProfile } from "@/types/api";

interface AuthState {
  user: UserProfile | null;
  loading: boolean;
  initialized: boolean;
  fetchMe: () => Promise<UserProfile | null>;
  login: (
    email: string,
    password: string,
    remember?: boolean,
  ) => Promise<UserProfile>;
  logout: () => Promise<void>;
  setLocale: (locale: AppLocale) => Promise<void>;
}

export const useAuthStore = create<AuthState>((set) => ({
  user: null,
  loading: false,
  initialized: false,

  fetchMe: async () => {
    set({ loading: true });
    try {
      const res = await apiFetch<{ data: UserProfile }>("/auth/me");
      set({ user: res.data, loading: false, initialized: true });
      return res.data;
    } catch {
      set({ user: null, loading: false, initialized: true });
      return null;
    }
  },

  login: async (email, password, remember = false) => {
    set({ loading: true });
    try {
      const res = await apiFetch<{ data: UserProfile }>("/auth/login", {
        method: "POST",
        body: { email, password, remember },
      });
      set({ user: res.data, loading: false, initialized: true });
      return res.data;
    } catch (error) {
      set({ loading: false });
      throw error;
    }
  },

  logout: async () => {
    try {
      await apiFetch("/auth/logout", { method: "POST" });
    } finally {
      set({ user: null, initialized: true });
    }
  },

  setLocale: async (locale) => {
    const res = await apiFetch<{ data: UserProfile }>("/auth/locale", {
      method: "PATCH",
      body: { locale },
    });
    set({ user: res.data });
  },
}));
