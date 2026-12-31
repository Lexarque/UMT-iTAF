import { ModulePlaceholder } from "@/components/shared";

export default function CourseOfferingsPage() {
  return (
    <ModulePlaceholder
      title="Penawaran Kursus & Kelulusan"
      description="Aliran kerja bersepadu merentas 7 fakulti dan 4 pusat akademik (PPS, PPAL, PKCP, PASTEM) dengan sokongan kelas gabung/masa dan kelulusan PPPA."
      useCaseId="UC-03"
      screenId="UI-03"
      requirementIds={["FR-CO-01", "FR-CO-02", "FR-CO-03", "FR-CO-04"]}
      featureFolder="src/features/course-offerings/"
      plannedItems={[
        "Senarai penawaran kursus dengan penapis sesi, unit, dan status (Draf, Dihantar, Diluluskan, Ditolak)",
        "Borang cipta/sunting modular dengan jam temu manual (Kuliah, Makmal, Tutorial, Kerja Lapangan)",
        "Agihan pensyarah berasingan (Penyelaras, Pensyarah Sepenuh Masa / Sambilan) dan tanda gabung/masa",
        "Panel sisi Sejarah Aliran Kerja / Kelulusan PPPA",
      ]}
    />
  );
}
