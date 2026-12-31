"use client";

import { usePathname } from "next/navigation";
import { Bell, ChevronDown, UserCheck } from "lucide-react";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { getRouteTitle } from "@/config/navigation";
import { ROLE_LIST } from "@/config/roles";
import { useActiveRole } from "@/hooks/use-active-role";
import { formatInitials } from "@/lib/formatters";
import type { RoleCode } from "@/types";

export function Topbar() {
  const pathname = usePathname();
  const { role, setRole, user } = useActiveRole();
  const title = getRouteTitle(pathname);

  const handleSelectRole = (nextRole: RoleCode) => {
    setRole(nextRole);
  };

  return (
    <header className="flex h-[62px] shrink-0 items-stretch border-b border-border bg-background">
      {/* Page Title */}
      <div className="flex min-w-0 flex-1 items-center px-6">
        <h1 className="truncate text-[17px] font-semibold tracking-tight text-primary">
          {title}
        </h1>
      </div>

      {/* Demo Role Switcher (30% Prototype Helper) */}
      <div className="flex items-center border-l border-border px-4">
        <DropdownMenu>
          <DropdownMenuTrigger className="flex items-center gap-2 rounded-md border border-border bg-secondary px-2.5 py-1.5 text-[13px] font-medium text-foreground transition-colors hover:bg-accent outline-none">
            <UserCheck className="size-3.5 text-teal" />
            <span className="hidden sm:inline">Peranan Demo</span>
            <ChevronDown className="size-3.5 text-muted-foreground" />
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-64">
            <DropdownMenuGroup>
              <DropdownMenuLabel className="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                Tukar Paparan Peranan (Prototaip)
              </DropdownMenuLabel>
              <DropdownMenuSeparator />
              {ROLE_LIST.map((meta) => (
                <DropdownMenuItem
                  key={meta.code}
                  onClick={() => handleSelectRole(meta.code)}
                  className={
                    meta.code === role
                      ? "bg-primary-tint font-semibold text-primary"
                      : undefined
                  }
                >
                  <span className="truncate">{meta.labelMs}</span>
                </DropdownMenuItem>
              ))}
            </DropdownMenuGroup>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>

      {/* Notifications */}
      <div className="flex items-center border-l border-border px-4">
        <button
          type="button"
          aria-label="Pemberitahuan"
          className="relative flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
        >
          <Bell className="size-4" />
          <span className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[9.5px] font-bold text-primary-foreground tabular">
            3
          </span>
        </button>
      </div>

      {/* User Profile */}
      <div className="flex items-center gap-2.5 border-l border-border px-4">
        <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#DCEAF0] text-xs font-bold text-primary">
          {formatInitials(user.name)}
        </span>
        <div className="hidden flex-col leading-tight md:flex">
          <span className="text-[12.5px] font-semibold text-foreground">
            {user.name}
          </span>
          <span className="text-[10.5px] text-muted-foreground">
            {user.roleLabelMs}
          </span>
        </div>
      </div>
    </header>
  );
}
