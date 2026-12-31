import { ModulePlaceholder } from "@/components/shared";

export default function ForecastingPage() {
  return (
    <ModulePlaceholder
      title="Ramalan Permintaan Program"
      description="Unjuran enrolmen pelajar dan draf skim kursus masa hadapan berdasarkan rekod sejarah atau garis asas manual."
      useCaseId="UC-08"
      screenId="UI-06"
      requirementIds={["FR-FC-01", "FR-FC-02"]}
      featureFolder="src/features/forecasting/"
      plannedItems={[
        "Konfigurasi program, skim kurikulum (sedia ada / klon), dan sesi sasaran",
        "Suis garis asas manual (is_manual_baseline) apabila data sejarah tidak mencukupi",
        "Jalur KPI unjuran dan jadual draf keperluan seksyen, bilik, serta pensyarah",
      ]}
    />
  );
}
