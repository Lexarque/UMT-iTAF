import { ModulePlaceholder } from "@/components/shared";

export default function LecturerPortalPage() {
  return (
    <ModulePlaceholder
      title="Portal Pensyarah & Surat Pelantikan"
      description="Paparan kendiri pensyarah untuk jadual waktu peribadi, beban pengajaran, Potensi Kursus PdP, dan muat turun Surat Pelantikan rasmi."
      useCaseId="UC-06"
      screenId="UI-08"
      requirementIds={["FR-WK-01", "FR-WK-02"]}
      featureFolder="src/features/lecturer/"
      plannedItems={[
        "Ringkasan jam beban pengajaran berbanding jam asas dan jumlah kursus semester semasa",
        "Jadual waktu peribadi Ahad–Khamis dan pilihan Potensi Kursus PdP",
        "Jadual Surat Pelantikan PDF Bahasa Melayu (hanya boleh dimuat turun selepas penerbitan PPPA)",
      ]}
    />
  );
}
