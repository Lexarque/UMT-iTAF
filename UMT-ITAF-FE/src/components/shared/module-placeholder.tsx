import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { PageHeader } from "@/components/shared/page-header";

interface ModulePlaceholderProps {
  title: string;
  description: string;
  useCaseId: string;
  screenId?: string;
  requirementIds: string[];
  featureFolder: string;
  plannedItems: string[];
}

/**
 * Standardized placeholder used during initial Next.js setup before each 30% prototype module is built.
 */
export function ModulePlaceholder({
  title,
  description,
  useCaseId,
  screenId,
  requirementIds,
  featureFolder,
  plannedItems,
}: ModulePlaceholderProps) {
  return (
    <div className="space-y-6">
      <PageHeader title={title} description={description} />

      <div className="grid gap-4 md:grid-cols-3">
        <Card className="rounded-lg border border-border shadow-none">
          <CardHeader className="pb-2">
            <CardTitle className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Kes Guna (SRS)
            </CardTitle>
          </CardHeader>
          <CardContent className="text-sm font-semibold text-primary tabular">
            {useCaseId}
            {screenId ? ` · ${screenId}` : ""}
          </CardContent>
        </Card>

        <Card className="rounded-lg border border-border shadow-none">
          <CardHeader className="pb-2">
            <CardTitle className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Keperluan (FR)
            </CardTitle>
          </CardHeader>
          <CardContent className="text-sm font-medium text-foreground tabular">
            {requirementIds.join(", ")}
          </CardContent>
        </Card>

        <Card className="rounded-lg border border-border shadow-none">
          <CardHeader className="pb-2">
            <CardTitle className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Folder Modul
            </CardTitle>
          </CardHeader>
          <CardContent className="text-sm font-medium text-foreground tabular">
            {featureFolder}
          </CardContent>
        </Card>
      </div>

      <Card className="rounded-lg border border-border shadow-none">
        <CardHeader className="border-b border-border pb-3">
          <CardTitle className="text-sm font-semibold text-foreground">
            Rangka Kerja Modul (Sedia untuk Prototaip 30%)
          </CardTitle>
        </CardHeader>
        <CardContent className="pt-4">
          <ul className="space-y-2 text-sm text-muted-foreground">
            {plannedItems.map((item) => (
              <li key={item} className="flex items-start gap-2">
                <span className="mt-1.5 size-1.5 shrink-0 rounded-xs bg-teal" />
                <span>{item}</span>
              </li>
            ))}
          </ul>
        </CardContent>
      </Card>
    </div>
  );
}
