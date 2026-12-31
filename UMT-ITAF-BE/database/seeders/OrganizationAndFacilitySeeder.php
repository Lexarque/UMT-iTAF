<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationAndFacilitySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 7 Faculties, 4 Academic Centres, 4 Central Offices
        $units = [
            ['code' => 'FSKM', 'name_ms' => 'Fakulti Sains Komputer dan Matematik', 'name_en' => 'Faculty of Computer Science and Mathematics', 'description' => 'Fakulti pengajian sains komputer, kejuruteraan perisian, dan matematik.', 'unit_type' => 'FACULTY'],
            ['code' => 'FSSM', 'name_ms' => 'Fakulti Sains dan Sekitaran Marin', 'name_en' => 'Faculty of Science and Marine Environment', 'description' => 'Fakulti sains asas dan alam sekitar marin.', 'unit_type' => 'FACULTY'],
            ['code' => 'FTKK', 'name_ms' => 'Fakulti Teknologi Kejuruteraan Kelautan', 'name_en' => 'Faculty of Ocean Engineering Technology', 'description' => 'Fakulti teknologi kejuruteraan kelautan.', 'unit_type' => 'FACULTY'],
            ['code' => 'FPEPS', 'name_ms' => 'Fakulti Perniagaan, Ekonomi dan Pembangunan Sosial', 'name_en' => 'Faculty of Business, Economics and Social Development', 'description' => 'Fakulti perniagaan dan ekonomi.', 'unit_type' => 'FACULTY'],
            ['code' => 'FPM', 'name_ms' => 'Fakulti Pengajian Maritim', 'name_en' => 'Faculty of Maritime Studies', 'description' => 'Fakulti pengurusan dan operasi maritim.', 'unit_type' => 'FACULTY'],
            ['code' => 'FSPA', 'name_ms' => 'Fakulti Sains Perikanan dan Akuakultur', 'name_en' => 'Faculty of Fisheries and Food Science', 'description' => 'Fakulti sains perikanan dan akuakultur.', 'unit_type' => 'FACULTY'],
            ['code' => 'FSMA', 'name_ms' => 'Fakulti Sains Makanan dan Agroteknologi', 'name_en' => 'Faculty of Food Science and Agrotechnology', 'description' => 'Fakulti sains makanan dan agroteknologi.', 'unit_type' => 'FACULTY'],
            ['code' => 'PPS', 'name_ms' => 'Pusat Pengajian Siswazah', 'name_en' => 'Graduate School', 'description' => 'Pusat akademik program pascasiswazah.', 'unit_type' => 'CENTRE'],
            ['code' => 'PPAL', 'name_ms' => 'Pusat Pendidikan Asas dan Lanjutan', 'name_en' => 'Centre for Foundation and Liberal Education', 'description' => 'Pusat kursus universiti dan pendidikan lanjutan.', 'unit_type' => 'CENTRE'],
            ['code' => 'PKCP', 'name_ms' => 'Pusat Kokurikulum dan Pembangunan Pelajar', 'name_en' => 'Co-curriculum and Student Development Centre', 'description' => 'Pusat pengurusan kursus kokurikulum.', 'unit_type' => 'CENTRE'],
            ['code' => 'PASTEM', 'name_ms' => 'Pusat Asasi STEM', 'name_en' => 'STEM Foundation Centre', 'description' => 'Pusat pengajian Asasi STEM.', 'unit_type' => 'CENTRE'],
            ['code' => 'PPPA', 'name_ms' => 'Pejabat Pengurusan dan Perancangan Akademik', 'name_en' => 'Academic Planning and Management Office', 'description' => 'Pejabat pusat kelulusan penawaran dan jadual waktu.', 'unit_type' => 'ADMIN'],
            ['code' => 'PPH', 'name_ms' => 'Pejabat Pembangunan dan Harta', 'name_en' => 'Development and Property Office', 'description' => 'Unit pengurusan bangunan dan bilik kuliah.', 'unit_type' => 'ADMIN'],
            ['code' => 'PPPL', 'name_ms' => 'Pejabat Pengurusan Pembelajaran', 'name_en' => 'Learning Management Office', 'description' => 'Unit pengurusan ruang pembelajaran berpusat.', 'unit_type' => 'ADMIN'],
            ['code' => 'PENDAFTAR', 'name_ms' => 'Pejabat Pendaftar', 'name_en' => 'Registrar Office', 'description' => 'Pejabat sumber manusia dan KPI staf.', 'unit_type' => 'ADMIN'],
        ];

        foreach ($units as $unit) {
            DB::table('academic_units')->updateOrInsert(
                ['code' => $unit['code']],
                array_merge($unit, ['parent_unit_id' => null, 'is_active' => true, 'updated_at' => $now, 'created_at' => $now, 'deleted_at' => null])
            );
        }

        $unitIds = DB::table('academic_units')->pluck('id', 'code');

        // Sample departments under FSKM
        $departments = [
            ['code' => 'FSKM-SK', 'name_ms' => 'Jabatan Sains Komputer', 'name_en' => 'Department of Computer Science', 'parent' => 'FSKM'],
            ['code' => 'FSKM-MAT', 'name_ms' => 'Jabatan Matematik', 'name_en' => 'Department of Mathematics', 'parent' => 'FSKM'],
        ];
        foreach ($departments as $dept) {
            DB::table('academic_units')->updateOrInsert(
                ['code' => $dept['code']],
                [
                    'name_ms' => $dept['name_ms'],
                    'name_en' => $dept['name_en'],
                    'description' => 'Jabatan akademik di bawah '.$dept['parent'].'.',
                    'unit_type' => 'DEPT',
                    'parent_unit_id' => $unitIds[$dept['parent']],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        $unitIds = DB::table('academic_units')->pluck('id', 'code');

        // Unified positions register (academic + administrative)
        $positions = [
            ['code' => 'PROF', 'name' => 'Profesor', 'position_type' => 'ACADEMIC'],
            ['code' => 'ASSOC_PROF', 'name' => 'Profesor Madya', 'position_type' => 'ACADEMIC'],
            ['code' => 'SENIOR_LEC', 'name' => 'Pensyarah Kanan', 'position_type' => 'ACADEMIC'],
            ['code' => 'LEC', 'name' => 'Pensyarah', 'position_type' => 'ACADEMIC'],
            ['code' => 'PT_LEC', 'name' => 'Pensyarah Sambilan', 'position_type' => 'ACADEMIC'],
            ['code' => 'DEAN', 'name' => 'Dekan', 'position_type' => 'ADMINISTRATIVE'],
            ['code' => 'HEAD_DEPT', 'name' => 'Ketua Jabatan', 'position_type' => 'ADMINISTRATIVE'],
            ['code' => 'HEAD_PROG', 'name' => 'Ketua Program', 'position_type' => 'ADMINISTRATIVE'],
        ];
        foreach ($positions as $pos) {
            DB::table('positions')->updateOrInsert(
                ['position_type' => $pos['position_type'], 'code' => $pos['code']],
                ['name' => $pos['name'], 'is_active' => true, 'updated_at' => $now, 'created_at' => $now, 'deleted_at' => null]
            );
        }

        // Reusable Amanah PdP workload definitions (matches KPI criterion weights)
        $workloads = [
            ['code' => 'PITA_1', 'workload_type' => 'Penyeliaan Pelajar PITA I', 'weight' => 2.0000, 'coefficient' => 1.0000, 'sort_order' => 1],
            ['code' => 'PITA_2', 'workload_type' => 'Penyeliaan Pelajar PITA II', 'weight' => 2.0000, 'coefficient' => 1.0000, 'sort_order' => 2],
            ['code' => 'BACHELOR_CW', 'workload_type' => 'Sarjana (Kerja Kursus)', 'weight' => 4.0000, 'coefficient' => 1.0000, 'sort_order' => 3],
            ['code' => 'MSC_MAIN', 'workload_type' => 'Penyeliaan MSc (Utama)', 'weight' => 4.0000, 'coefficient' => 1.0000, 'sort_order' => 4],
            ['code' => 'MSC_CO', 'workload_type' => 'Penyeliaan MSc (Bersama)', 'weight' => 12.0000, 'coefficient' => 1.0000, 'sort_order' => 5],
            ['code' => 'PHD_MAIN', 'workload_type' => 'Penyeliaan PhD (Utama)', 'weight' => 1.0000, 'coefficient' => 1.0000, 'sort_order' => 6],
            ['code' => 'PHD_CO', 'workload_type' => 'Penyeliaan PhD (Bersama)', 'weight' => 1.0000, 'coefficient' => 0.5000, 'sort_order' => 7],
            ['code' => 'LI', 'workload_type' => 'Latihan Industri', 'weight' => 4.0000, 'coefficient' => 1.0000, 'sort_order' => 8],
        ];
        foreach ($workloads as $wl) {
            DB::table('workload_definitions')->updateOrInsert(
                ['code' => $wl['code']],
                [
                    'workload_type' => $wl['workload_type'],
                    'weight' => $wl['weight'],
                    'coefficient' => $wl['coefficient'],
                    'description' => 'Definisi beban Amanah PdP contoh untuk ujian prototaip.',
                    'sort_order' => $wl['sort_order'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // Per-year activation toggles (2025 & 2026)
        $wlIds = DB::table('workload_definitions')->pluck('id', 'code');
        foreach ($wlIds as $code => $wlId) {
            DB::table('workload_definition_year_statuses')->updateOrInsert(
                ['workload_definition_id' => $wlId, 'year' => 2025],
                ['is_active' => $code !== 'LI', 'updated_at' => $now, 'created_at' => $now]
            );
            DB::table('workload_definition_year_statuses')->updateOrInsert(
                ['workload_definition_id' => $wlId, 'year' => 2026],
                ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        // Anonymized synthetic staff profiles (PDPA-safe)
        $staffRows = [
            ['staff_num' => 'ADM-0001', 'ic_num' => '000000-11-0001', 'unit' => 'PPPA', 'full_name' => 'Pentadbir Sistem Demo', 'email' => 'admin.demo@example.umt.edu.my', 'phone_num' => '010-0000001', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Pegawai Teknologi Maklumat', 'admin_position' => 'Pentadbir Sistem', 'expertise_area' => 'Sistem Maklumat Universiti', 'baseline_teaching_hours' => 0],
            ['staff_num' => 'STF-0102', 'ic_num' => '000000-11-0002', 'unit' => 'FSKM', 'full_name' => 'Prof. Dr. Demo Dekan', 'email' => 'dean.demo@example.umt.edu.my', 'phone_num' => '010-0000002', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Profesor', 'admin_position' => 'Dekan', 'expertise_area' => 'Kecerdasan Buatan', 'baseline_teaching_hours' => 6],
            ['staff_num' => 'STF-1042', 'ic_num' => '000000-11-0003', 'unit' => 'FSKM-SK', 'full_name' => 'Dr. Aina Demo', 'email' => 'aina.demo@example.umt.edu.my', 'phone_num' => '010-0000003', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Pensyarah Kanan', 'admin_position' => 'Ketua Program', 'expertise_area' => 'Kejuruteraan Perisian', 'baseline_teaching_hours' => 12],
            ['staff_num' => 'STF-1088', 'ic_num' => '000000-11-0004', 'unit' => 'FSKM-SK', 'full_name' => 'Dr. Budi Demo', 'email' => 'budi.demo@example.umt.edu.my', 'phone_num' => '010-0000004', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Profesor Madya', 'admin_position' => 'Ketua Jabatan', 'expertise_area' => 'Pangkalan Data', 'baseline_teaching_hours' => 9],
            ['staff_num' => 'STF-1108', 'ic_num' => '000000-11-0005', 'unit' => 'FSKM-SK', 'full_name' => 'Dr. Citra Demo', 'email' => 'citra.demo@example.umt.edu.my', 'phone_num' => '010-0000005', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Pensyarah', 'admin_position' => null, 'expertise_area' => 'Sains Data', 'baseline_teaching_hours' => 14],
            ['staff_num' => 'PT-0094', 'ic_num' => '000000-11-0006', 'unit' => 'FSKM-SK', 'full_name' => 'Encik Danial Demo', 'email' => 'danial.pt@example.umt.edu.my', 'phone_num' => '010-0000006', 'employment_type' => 'PART_TIME', 'academic_position' => 'Pensyarah Sambilan', 'admin_position' => null, 'expertise_area' => 'Pembangunan Web', 'baseline_teaching_hours' => 6],
            ['staff_num' => 'STF-2011', 'ic_num' => '000000-11-0007', 'unit' => 'PPPA', 'full_name' => 'Puan Elena Demo', 'email' => 'pppa.demo@example.umt.edu.my', 'phone_num' => '010-0000007', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Pegawai Tadbir', 'admin_position' => 'Pegawai PPPA', 'expertise_area' => 'Pengurusan Akademik', 'baseline_teaching_hours' => 0],
            ['staff_num' => 'STF-3015', 'ic_num' => '000000-11-0008', 'unit' => 'PPH', 'full_name' => 'Encik Farhan Demo', 'email' => 'pph.demo@example.umt.edu.my', 'phone_num' => '010-0000008', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Jurutera Fasiliti', 'admin_position' => 'Pegawai PPH', 'expertise_area' => 'Pengurusan Ruang', 'baseline_teaching_hours' => 0],
            ['staff_num' => 'STF-4002', 'ic_num' => '000000-11-0009', 'unit' => 'PENDAFTAR', 'full_name' => 'Puan Hana Demo', 'email' => 'pendaftar.demo@example.umt.edu.my', 'phone_num' => '010-0000009', 'employment_type' => 'FULL_TIME', 'academic_position' => 'Pegawai Sumber Manusia', 'admin_position' => 'Pegawai Pendaftar', 'expertise_area' => 'Pengurusan Staf & KPI', 'baseline_teaching_hours' => 0],
        ];
        foreach ($staffRows as $row) {
            DB::table('staff_profiles')->updateOrInsert(
                ['staff_num' => $row['staff_num']],
                [
                    'ic_num' => $row['ic_num'],
                    'unit_id' => $unitIds[$row['unit']],
                    'full_name' => $row['full_name'],
                    'email' => $row['email'],
                    'phone_num' => $row['phone_num'],
                    'employment_type' => $row['employment_type'],
                    'academic_position' => $row['academic_position'],
                    'admin_position' => $row['admin_position'],
                    'expertise_area' => $row['expertise_area'],
                    'service_start_date' => '2020-01-15',
                    'retirement_date' => '2048-01-15',
                    'baseline_teaching_hours' => $row['baseline_teaching_hours'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        // Buildings & Rooms (no google_map_link or notes)
        $buildings = [
            ['code' => 'BLOK-FSKM', 'name' => 'Blok FSKM', 'owner' => 'PPH'],
            ['code' => 'BLOK-DKU', 'name' => 'Kompleks Dewan Kuliah Utama', 'owner' => 'PPPL'],
        ];
        foreach ($buildings as $bld) {
            DB::table('buildings')->updateOrInsert(
                ['code' => $bld['code']],
                [
                    'name' => $bld['name'],
                    'owner_unit_id' => $unitIds[$bld['owner']],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        $buildingIds = DB::table('buildings')->pluck('id', 'code');

        $rooms = [
            ['building' => 'BLOK-FSKM', 'owner' => 'PPH', 'room_code' => 'MK1', 'room_name' => 'Makmal Komputer 1', 'room_type' => 'COMPUTER_LAB', 'capacity' => 45],
            ['building' => 'BLOK-FSKM', 'owner' => 'PPH', 'room_code' => 'MK2', 'room_name' => 'Makmal Komputer 2', 'room_type' => 'COMPUTER_LAB', 'capacity' => 40],
            ['building' => 'BLOK-FSKM', 'owner' => 'PPH', 'room_code' => 'BS1', 'room_name' => 'Bilik Seminar FSKM 1', 'room_type' => 'SEMINAR_ROOM', 'capacity' => 35],
            ['building' => 'BLOK-DKU', 'owner' => 'PPPL', 'room_code' => 'DK1', 'room_name' => 'Dewan Kuliah 1', 'room_type' => 'LECTURE_HALL', 'capacity' => 160],
            ['building' => 'BLOK-DKU', 'owner' => 'PPPL', 'room_code' => 'DK2', 'room_name' => 'Dewan Kuliah 2', 'room_type' => 'LECTURE_HALL', 'capacity' => 120],
        ];
        foreach ($rooms as $room) {
            DB::table('rooms')->updateOrInsert(
                ['room_code' => $room['room_code']],
                [
                    'building_id' => $buildingIds[$room['building']],
                    'owner_unit_id' => $unitIds[$room['owner']],
                    'room_name' => $room['room_name'],
                    'room_type' => $room['room_type'],
                    'capacity' => $room['capacity'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }
    }
}
