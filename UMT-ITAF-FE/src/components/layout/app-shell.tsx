"use client";

import { Suspense, useState, type ReactNode } from "react";
import { Breadcrumb } from "@/components/shared";
import { ActiveRoleProvider } from "@/hooks/use-active-role";
import { FloatingSupportButton } from "./floating-support-button";
import { RightRailProvider } from "./right-rail-context";
import { Sidebar } from "./sidebar";
import { Topbar } from "./topbar";

export function AppShell({ children }: { children: ReactNode }) {
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const [railContainer, setRailContainer] = useState<HTMLDivElement | null>(
    null
  );

  return (
    <ActiveRoleProvider>
      <RightRailProvider container={railContainer}>
        <div className="flex h-screen w-full overflow-hidden bg-background text-foreground">
          <Suspense
            fallback={
              <aside className="h-full w-[228px] shrink-0 border-r border-sidebar-border bg-sidebar" />
            }
          >
            <Sidebar
              collapsed={sidebarCollapsed}
              onToggleCollapse={() => setSidebarCollapsed((prev) => !prev)}
            />
          </Suspense>

          <div className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden bg-background">
            <Suspense
              fallback={
                <header className="h-[62px] shrink-0 border-b border-border bg-background" />
              }
            >
              <Topbar />
            </Suspense>

            {/* Full-bleed white workspace: scrollable content + optional full-height right rail */}
            <div className="flex min-h-0 flex-1 overflow-hidden bg-background">
              <div className="min-w-0 flex-1 overflow-y-auto bg-background">
                <Suspense fallback={<div className="h-9 px-7 pt-4" />}>
                  <Breadcrumb />
                </Suspense>
                <main className="px-7 pt-4 pb-20">
                  <Suspense
                    fallback={
                      <div className="h-40 rounded border border-border bg-background" />
                    }
                  >
                    {children}
                  </Suspense>
                </main>
              </div>

              {/* Portal host for full-height Activity / Audit Log rails (flush top, right, bottom) */}
              <div
                ref={setRailContainer}
                className="hidden shrink-0 lg:flex lg:h-full"
              />
            </div>
          </div>

          <FloatingSupportButton />
        </div>
      </RightRailProvider>
    </ActiveRoleProvider>
  );
}
