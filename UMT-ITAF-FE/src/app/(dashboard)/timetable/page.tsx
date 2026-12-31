import { ModulePlaceholder } from "@/components/shared";

export default function TimetablePage() {
  return (
    <ModulePlaceholder
      title="Jadual Waktu & Penjana Automatik"
      description="Tetapan kekangan penjadualan, penjanaan jadual latar belakang (Ahad–Khamis serta Jumaat/Sabtu dalam talian), dan statistik jadual."
      useCaseId="UC-04"
      screenId="UI-04"
      requirementIds={["FR-TT-01", "FR-TT-02"]}
      featureFolder="src/features/timetable/"
      plannedItems={[
        "Borang semakan kelulusan PPPA beserta butang Jana Jadual",
        "Grid jadual waktu mingguan Ahad–Khamis dengan penanda merah bagi pertembungan bilik/pensyarah",
        "Paparan mengikut pensyarah, bilik, dan program serta Statistik Jadual",
      ]}
    />
  );
}
