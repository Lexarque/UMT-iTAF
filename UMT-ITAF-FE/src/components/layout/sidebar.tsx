"use client";

import { useState } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  Activity,
  BarChart3,
  BookOpen,
  Building2,
  CalendarClock,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Database,
  FileText,
  GraduationCap,
  LayoutDashboard,
  Link2,
  Settings,
  TrendingUp,
  type LucideIcon,
} from "lucide-react";
import { cn } from "cn";
import { SIDEBAR_NAV_ITEMS, type NavIconKey } from "@/config/navigation";
import { siteConfig } from "@/config/site";
import { useActiveRole } from "@/hooks/use-active-role";

const ICON_MAP: Record<NavIconKey, LucideIcon> = {
  dashboard: LayoutDashboard,
  "course-offerings": BookOpen,
  timetable: CalendarClock,
  rooms: Building2,
  forecasting: TrendingUp,
  lecturer: GraduationCap,
  "master-data": Database,
  reports: FileText,
  admin: Settings,
  "audit-logs": Activity,
  integrations: Link2,
};

interface SidebarProps {
  collapsed: boolean;
  onToggleCollapse: () => void;
}

export function Sidebar({ collapsed, onToggleCollapse }: SidebarProps) {
  const pathname = usePathname();
  const { can } = useActiveRole();
  const [openGroups, setOpenGroups] = useState<Record<string, boolean>>({});

  const visibleItems = SIDEBAR_NAV_ITEMS.filter((item) =>
    can(item.requiredPermission)
  );

  const toggleGroup = (id: string, currentlyOpen: boolean) => {
    setOpenGroups((prev) => ({ ...prev, [id]: !currentlyOpen }));
  };

  return (
    <aside
      aria-label="Navigasi Utama"
      className={cn(
        "flex h-full shrink-0 flex-col border-r border-sidebar-border bg-sidebar transition-[width] duration-150",
        collapsed ? "w-16" : "w-[228px]"
      )}
    >
      {/* 62px Brand Header */}
      <div className="flex h-[62px] items-center justify-between border-b border-sidebar-border px-3.5">
        <Link
          href="/dashboard"
          className="flex min-w-0 items-center gap-2.5 outline-none"
        >
          <span className="flex size-8 shrink-0 items-center justify-center rounded-md border border-primary/20 bg-white text-primary">
            <BarChart3 className="size-4" />
          </span>
          {!collapsed ? (
            <span className="truncate text-[15px] font-bold tracking-tight text-primary">
              {siteConfig.shortName}
            </span>
          ) : null}
        </Link>
        <button
          type="button"
          onClick={onToggleCollapse}
          aria-label={collapsed ? "Kembangkan menu sisi" : "Kecilkan menu sisi"}
          className="flex size-6 shrink-0 items-center justify-center rounded-md text-sidebar-foreground transition-colors hover:bg-primary hover:text-white"
        >
          {collapsed ? (
            <ChevronRight className="size-4" />
          ) : (
            <ChevronLeft className="size-4" />
          )}
        </button>
      </div>

      {/* Role-scoped Navigation */}
      <nav className="flex flex-1 flex-col gap-0 overflow-y-auto py-3">
        {visibleItems.map((item) => {
          const Icon = ICON_MAP[item.icon];
          const hasChildren = Boolean(item.children?.length);
          const isChildActive = Boolean(
            item.children?.some(
              (child) =>
                pathname === child.href || pathname.startsWith(`${child.href}/`)
            )
          );
          const isActive =
            pathname === item.href ||
            pathname.startsWith(`${item.href}/`) ||
            isChildActive;

          if (hasChildren && item.children && !collapsed) {
            const isOpen =
              item.id in openGroups ? openGroups[item.id] : isChildActive;

            return (
              <div key={item.id} className="flex flex-col">
                <button
                  type="button"
                  aria-expanded={isOpen}
                  onClick={() => toggleGroup(item.id, isOpen)}
                  className={cn(
                    "group flex h-10 w-full items-center justify-between gap-2 px-4 text-[13.5px] font-medium transition-colors outline-none",
                    isActive
                      ? "bg-primary font-semibold text-white"
                      : "text-sidebar-foreground hover:bg-primary hover:text-white"
                  )}
                >
                  <span className="flex min-w-0 items-center gap-3">
                    <Icon
                      className={cn(
                        "size-4 shrink-0 transition-colors",
                        isActive
                          ? "text-white"
                          : "text-slate-500 group-hover:text-white"
                      )}
                    />
                    <span className="truncate">{item.labelMs}</span>
                  </span>
                  <ChevronDown
                    className={cn(
                      "size-3.5 shrink-0 transition-transform duration-150",
                      isOpen ? "rotate-180" : "rotate-0",
                      isActive
                        ? "text-white"
                        : "text-slate-500 group-hover:text-white"
                    )}
                  />
                </button>

                {isOpen ? (
                  <div className="ml-6 flex flex-col border-l border-sidebar-border py-1">
                    {item.children.map((child) => {
                      const activeSub =
                        pathname === child.href ||
                        pathname.startsWith(`${child.href}/`);
                      return (
                        <Link
                          key={child.id}
                          href={child.href}
                          className={cn(
                            "flex h-9 items-center px-4 text-[13px] transition-colors outline-none",
                            activeSub
                              ? "-ml-px border-l-2 border-primary font-semibold text-primary"
                              : "font-medium text-slate-600 hover:-ml-px hover:border-l-2 hover:border-primary hover:text-primary"
                          )}
                        >
                          <span className="truncate">{child.labelMs}</span>
                        </Link>
                      );
                    })}
                  </div>
                ) : null}
              </div>
            );
          }

          const targetHref =
            hasChildren && item.children ? item.children[0].href : item.href;

          return (
            <Link
              key={item.id}
              href={targetHref}
              title={collapsed ? item.labelMs : undefined}
              className={cn(
                "group flex h-10 items-center gap-3 px-4 text-[13.5px] font-medium transition-colors outline-none",
                collapsed && "justify-center px-0",
                isActive
                  ? "bg-primary font-semibold text-white"
                  : "text-sidebar-foreground hover:bg-primary hover:text-white"
              )}
            >
              <Icon
                className={cn(
                  "size-4 shrink-0 transition-colors",
                  isActive
                    ? "text-white"
                    : "text-slate-500 group-hover:text-white"
                )}
              />
              {!collapsed ? (
                <span className="truncate">{item.labelMs}</span>
              ) : null}
            </Link>
          );
        })}
      </nav>

      {/* Compact Session Footer */}
      {!collapsed ? (
        <div className="border-t border-sidebar-border px-4 py-3 text-[11px] leading-snug text-slate-600">
          <p className="font-semibold text-primary tabular">
            {siteConfig.defaultSessionLabel}
          </p>
          <p>{siteConfig.campus}</p>
        </div>
      ) : null}
    </aside>
  );
}
