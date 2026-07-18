import { create } from "zustand";

import {
  loginRequest,
  logoutRequest,
  meRequest,
} from "../api/authApi";

import {
  clearAuthStorage,
  getStoredToken,
  getStoredUser,
  saveAuthSession,
  saveStoredUser,
} from "./authStorage";

import type {
  AuthUser,
  LoginPayload,
} from "./authTypes";

type AuthStatus =
  | "loading"
  | "authenticated"
  | "guest";

type AuthState = {
  token: string | null;
  user: AuthUser | null;
  status: AuthStatus;
  initialized: boolean;

  initialize: () => Promise<void>;
  login: (payload: LoginPayload) => Promise<void>;
  logout: () => Promise<void>;
  forceLogout: () => void;

  hasRole: (role: string) => boolean;
  hasPermission: (permission: string) => boolean;
};

export const useAuthStore = create<AuthState>((set, get) => ({
  token: getStoredToken(),
  user: getStoredUser(),
  status: "loading",
  initialized: false,

  initialize: async (): Promise<void> => {
    if (get().initialized) {
      return;
    }

    set({
      initialized: true,
      status: "loading",
    });

    const token = getStoredToken();

    if (!token) {
      clearAuthStorage();

      set({
        token: null,
        user: null,
        status: "guest",
      });

      return;
    }

    try {
      const response = await meRequest();
      const user = response.data.user;

      saveStoredUser(user);

      set({
        token,
        user,
        status: "authenticated",
      });
    } catch {
      clearAuthStorage();

      set({
        token: null,
        user: null,
        status: "guest",
      });
    }
  },

  login: async (payload: LoginPayload): Promise<void> => {
    const response = await loginRequest(payload);

    const token = response.data.token;
    const user = response.data.user;

    saveAuthSession(token, user);

    set({
      token,
      user,
      status: "authenticated",
      initialized: true,
    });
  },

  logout: async (): Promise<void> => {
    try {
      if (getStoredToken()) {
        await logoutRequest();
      }
    } finally {
      clearAuthStorage();

      set({
        token: null,
        user: null,
        status: "guest",
        initialized: true,
      });
    }
  },

  forceLogout: (): void => {
    clearAuthStorage();

    set({
      token: null,
      user: null,
      status: "guest",
      initialized: true,
    });
  },

  hasRole: (role: string): boolean => {
    return get().user?.roles.includes(role) ?? false;
  },

  hasPermission: (permission: string): boolean => {
    const user = get().user;

    if (!user) {
      return false;
    }

    if (user.roles.includes("SUPER_ADMIN")) {
      return true;
    }

    return user.permissions.includes(permission);
  },
}));