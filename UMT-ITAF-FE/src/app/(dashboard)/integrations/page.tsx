import { ModulePlaceholder } from "@/components/shared";

export default function IntegrationsPage() {
  return (
    <ModulePlaceholder
      title="Integrasi MyNemo & Klien API (PED)"
      description="Penyegerakan masuk/keluar REST API bersama MyNemo dan HR Pusat menggunakan token bertempoh serta log penyegerakan."
      useCaseId="UC-09"
      requirementIds={["FR-API-01", "NFR-05", "NFR-08"]}
      featureFolder="src/features/integrations/"
      plannedItems={[
        "Senarai klien API (token bertempoh, tempoh pertindihan putaran, skop unit)",
        "Butang penyegerakan masuk MyNemo/HR dengan pengendalian HTTP 422/429",
        "Log status penyegerakan (integration_sync_logs)",
      ]}
    />
  );
}
