"use client";

import {
  createContext,
  useCallback,
  useContext,
  useSyncExternalStore,
  type ReactNode,
} from "react";
import { MOCK_USERS_BY_ROLE, hasPermission } from "@/config/roles";
import type { AuthUser, PermissionCode, RoleCode } from "@/types";

const STORAGE_KEY = "umt-itaf-demo-role";
const listeners = new Set<() => void>();

function emitChange() {
  for (const listener of listeners) {
    listener();
  }
}

function subscribe(listener: () => void) {
  listeners.add(listener);
  window.addEventListener("storage", listener);
  return () => {
    listeners.delete(listener);
    window.removeEventListener("storage", listener);
  };
}

function getSnapshot(): RoleCode {
  const saved = window.localStorage.getItem(STORAGE_KEY) as RoleCode | null;
  if (saved && saved in MOCK_USERS_BY_ROLE) {
    return saved;
  }
  return "ADMIN";
}

function getServerSnapshot(): RoleCode {
  return "ADMIN";
}

interface ActiveRoleContextValue {
  role: RoleCode;
  setRole: (role: RoleCode) => void;
  user: AuthUser;
  can: (permission: PermissionCode) => boolean;
}

const ActiveRoleContext = createContext<ActiveRoleContextValue | null>(null);

/**
 * Shared role context for the 30% prototype.
 * Allows switching between all UMT institutional roles without backend auth yet.
 * Replaced by Laravel Sanctum session auth in full integration (NFR-05, NFR-06).
 */
export function ActiveRoleProvider({ children }: { children: ReactNode }) {
  const role = useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot);

  const setRole = useCallback((nextRole: RoleCode) => {
    window.localStorage.setItem(STORAGE_KEY, nextRole);
    emitChange();
  }, []);

  const user = MOCK_USERS_BY_ROLE[role];

  const can = useCallback(
    (permission: PermissionCode) =>
      hasPermission(user.role, permission, user.extraPermissions),
    [user.extraPermissions, user.role]
  );

  return (
    <ActiveRoleContext.Provider value={{ role, setRole, user, can }}>
      {children}
    </ActiveRoleContext.Provider>
  );
}

export function useActiveRole() {
  const context = useContext(ActiveRoleContext);
  if (!context) {
    throw new Error("useActiveRole mesti digunakan dalam <ActiveRoleProvider>.");
  }
  return context;
}
