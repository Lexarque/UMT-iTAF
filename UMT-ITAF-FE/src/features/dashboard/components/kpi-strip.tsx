import { cn } from "cn";

interface KpiItem {
  label: string;
  value: string;
  valueClassName?: string;
  badgeText?: string;
  badgeClassName?: string;
  sublabel: string;
}

interface KpiStripProps {
  items: KpiItem[];
}

/**
 * Clean divider-separated KPI strip matching SDD UI-02 (no cluttered nested cards).
 */
export function KpiStrip({ items }: KpiStripProps) {
  return (
    <section
      aria-label="Penunjuk Prestasi Utama"
      className="grid grid-cols-1 divide-y divide-border rounded-lg border border-border bg-background sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x"
    >
      {items.map((item, index) => (
        <div
          key={item.label}
          className={cn(
            "flex flex-col justify-between gap-2 px-5 py-4",
            index >= 2 && "sm:border-t sm:border-border lg:border-t-0",
            index === 1 && "sm:border-l sm:border-border lg:border-l-0",
            index === 3 && "sm:border-l sm:border-border lg:border-l-0"
          )}
        >
          <p className="text-[12px] font-medium text-muted-foreground">
            {item.label}
          </p>
          <p
            className={cn(
              "text-2xl font-bold tracking-tight tabular text-foreground",
              item.valueClassName
            )}
          >
            {item.value}
          </p>
          <div className="flex items-center gap-2 text-[11px] text-muted-foreground">
            {item.badgeText ? (
              <span
                className={cn(
                  "inline-flex items-center rounded-md px-1.5 py-0.5 text-[10.5px] font-semibold tabular",
                  item.badgeClassName
                )}
              >
                {item.badgeText}
              </span>
            ) : null}
            <span className="truncate">{item.sublabel}</span>
          </div>
        </div>
      ))}
    </section>
  );
}
