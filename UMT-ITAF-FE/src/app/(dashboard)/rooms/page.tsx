import { ModulePlaceholder } from "@/components/shared";

export default function RoomsPage() {
  return (
    <ModulePlaceholder
      title="Tempahan & Penukaran Bilik"
      description="Pengurusan Tempahan Bilik kendiri, permohonan Penukaran Bilik bagi kelas terjual, dan baris gilir kelulusan PPH/PPPL."
      useCaseId="UC-05"
      screenId="UI-05"
      requirementIds={["FR-RB-01", "FR-RB-02"]}
      featureFolder="src/features/rooms/"
      plannedItems={[
        "Tiga tab bersih: Tempahan Bilik, Penukaran Bilik, dan Baris Gilir Kelulusan (PPH/PPPL)",
        "Semakan kapasiti tempat duduk dan pertembungan masa secara masa nyata",
        "Pemilih kalendar Ahad–Khamis (Jumaat & Sabtu ditanda dalam talian sahaja)",
      ]}
    />
  );
}
