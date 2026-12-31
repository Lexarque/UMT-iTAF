import { ModulePlaceholder } from "@/components/shared";

export default function ReportsPage() {
  return (
    <ModulePlaceholder
      title="Laporan & Eksport"
      description="Penjanaan lima laporan utama (Utama, Penawaran Kursus, KPI Staf, Penggunaan Bilik, Akreditasi) melalui baris gilir latar belakang."
      useCaseId="UC-09"
      requirementIds={["FR-RP-01"]}
      featureFolder="src/features/reports/"
      plannedItems={[
        "Pemilih jenis laporan dan penapis sesi, unit, serta status",
        "Tindakan eksport Excel/PDF secara tidak menyekat (NFR-04)",
      ]}
    />
  );
}
