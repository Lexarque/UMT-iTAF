"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { getBreadcrumbs } from "@/config/navigation";

/**
 * Simple dot-separated breadcrumb aligned with the UMT-iTAF v2.0 enterprise layout.
 */
export function Breadcrumb() {
  const pathname = usePathname();
  const items = getBreadcrumbs(pathname);

  return (
    <nav
      aria-label="Jejak navigasi"
      className="flex items-center gap-2.5 px-6 pt-4 text-[12.5px] leading-none"
    >
      {items.map((item, index) => {
        const isLast = index === items.length - 1;
        return (
          <div key={`${item.label}-${index}`} className="flex items-center gap-2.5">
            {index > 0 ? (
              <span
                aria-hidden="true"
                className="size-1 rounded-full bg-muted-foreground/50"
              />
            ) : null}
            {isLast || !item.href ? (
              <span
                aria-current={isLast ? "page" : undefined}
                className={
                  isLast
                    ? "font-medium text-foreground"
                    : "text-muted-foreground"
                }
              >
                {item.label}
              </span>
            ) : (
              <Link
                href={item.href}
                className="text-muted-foreground transition-colors hover:text-primary"
              >
                {item.label}
              </Link>
            )}
          </div>
        );
      })}
    </nav>
  );
}
