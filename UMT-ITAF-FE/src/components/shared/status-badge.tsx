import { cn } from "cn";
import { SCHEME_STATUS_META, WORKFLOW_STATUS_META } from "@/lib/constants";
import type { SchemeStatus, WorkflowStatus } from "@/types";

interface StatusBadgeProps {
  status: WorkflowStatus;
  className?: string;
}

export function StatusBadge({ status, className }: StatusBadgeProps) {
  const meta = WORKFLOW_STATUS_META[status];
  return (
    <span
      className={cn(
        "inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold leading-4 whitespace-nowrap",
        meta.className,
        className
      )}
    >
      {meta.labelMs}
    </span>
  );
}

interface SchemeStatusBadgeProps {
  status: SchemeStatus;
  className?: string;
}

export function SchemeStatusBadge({ status, className }: SchemeStatusBadgeProps) {
  const meta = SCHEME_STATUS_META[status];
  return (
    <span
      className={cn(
        "inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold leading-4 whitespace-nowrap",
        meta.className,
        className
      )}
    >
      {meta.labelMs}
    </span>
  );
}
