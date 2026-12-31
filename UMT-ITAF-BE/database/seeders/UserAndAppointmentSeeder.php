<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserAndAppointmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $staffIds = DB::table('staff_profiles')->pluck('id', 'staff_num');
        $unitIds = DB::table('academic_units')->pluck('id', 'code');
        $roleIds = DB::table('roles')->pluck('id', 'code');
        $permIds = DB::table('permissions')->pluck('id', 'code');
        $posIds = DB::table('positions')->pluck('id', 'code');

        $users = [
            ['staff_num' => 'ADM-0001', 'name' => 'Pentadbir Sistem Demo', 'email' => 'admin.demo@example.umt.edu.my', 'role' => 'ADMIN', 'unit' => null],
            ['staff_num' => 'STF-0102', 'name' => 'Prof. Dr. Demo Dekan', 'email' => 'dean.demo@example.umt.edu.my', 'role' => 'DEAN', 'unit' => 'FSKM'],
            ['staff_num' => 'STF-1042', 'name' => 'Dr. Aina Demo', 'email' => 'aina.demo@example.umt.edu.my', 'role' => 'PROG_HEAD', 'unit' => 'FSKM'],
            ['staff_num' => 'STF-1088', 'name' => 'Dr. Budi Demo', 'email' => 'budi.demo@example.umt.edu.my', 'role' => 'DEPT_HEAD', 'unit' => 'FSKM-SK'],
            ['staff_num' => 'STF-1108', 'name' => 'Dr. Citra Demo', 'email' => 'citra.demo@example.umt.edu.my', 'role' => 'LECTURER', 'unit' => 'FSKM-SK'],
            ['staff_num' => 'PT-0094', 'name' => 'Encik Danial Demo', 'email' => 'danial.pt@example.umt.edu.my', 'role' => 'LECTURER', 'unit' => 'FSKM-SK'],
            ['staff_num' => 'STF-2011', 'name' => 'Puan Elena Demo', 'email' => 'pppa.demo@example.umt.edu.my', 'role' => 'PPPA', 'unit' => 'PPPA'],
            ['staff_num' => 'STF-3015', 'name' => 'Encik Farhan Demo', 'email' => 'pph.demo@example.umt.edu.my', 'role' => 'PPH', 'unit' => 'PPH'],
            ['staff_num' => 'STF-4002', 'name' => 'Puan Hana Demo', 'email' => 'pendaftar.demo@example.umt.edu.my', 'role' => 'PENDAFTAR', 'unit' => 'PENDAFTAR'],
        ];

        $demoPassword = Hash::make('Password123!');

        foreach ($users as $u) {
            DB::table('users')->updateOrInsert(
                ['email' => $u['email']],
                [
                    'staff_profile_id' => $staffIds[$u['staff_num']],
                    'name' => $u['name'],
                    'password' => $demoPassword,
                    'is_active' => true,
                    'session_expires_at' => $now->copy()->addHours(2),
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );

            $userId = DB::table('users')->where('email', $u['email'])->value('id');
            DB::table('user_role_assignments')->updateOrInsert(
                [
                    'user_id' => $userId,
                    'role_id' => $roleIds[$u['role']],
                    'unit_id' => $u['unit'] ? $unitIds[$u['unit']] : null,
                ],
                ['created_at' => $now]
            );
        }

        $userIds = DB::table('users')->pluck('id', 'email');

        // Sample delegated extra per-user permission (FR-AD-01)
        if (! DB::table('user_extra_permissions')
            ->where('user_id', $userIds['citra.demo@example.umt.edu.my'])
            ->where('permission_id', $permIds['offerings.manage'])
            ->exists()) {
            DB::table('user_extra_permissions')->insert([
                'user_id' => $userIds['citra.demo@example.umt.edu.my'],
                'permission_id' => $permIds['offerings.manage'],
                'unit_id' => $unitIds['FSKM-SK'],
                'granted_by' => $userIds['budi.demo@example.umt.edu.my'],
                'expires_at' => $now->copy()->addMonths(6),
                'created_at' => $now,
            ]);
        }

        // Formal VC-approved administrative appointments
        $appointments = [
            ['staff' => 'STF-0102', 'pos' => 'DEAN', 'unit' => 'FSKM', 'scope' => 'FACULTY', 'ref' => 'VC/2025/FSKM-01'],
            ['staff' => 'STF-1088', 'pos' => 'HEAD_DEPT', 'unit' => 'FSKM-SK', 'scope' => 'DEPARTMENT', 'ref' => 'VC/2025/FSKM-02'],
            ['staff' => 'STF-1042', 'pos' => 'HEAD_PROG', 'unit' => 'FSKM-SK', 'scope' => 'PROGRAMME', 'ref' => 'VC/2025/FSKM-03'],
        ];
        foreach ($appointments as $a) {
            DB::table('administrative_appointments')->updateOrInsert(
                ['vc_approval_reference' => $a['ref']],
                [
                    'staff_profile_id' => $staffIds[$a['staff']],
                    'position_id' => $posIds[$a['pos']],
                    'unit_id' => $unitIds[$a['unit']],
                    'academic_unit_id' => $unitIds['FSKM'],
                    'appointment_scope' => $a['scope'],
                    'vc_approved_at' => '2025-09-01',
                    'approved_by_vc' => true,
                    'starts_at' => '2025-10-01',
                    'ends_at' => '2027-09-30',
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        // PIC contacts & letter signatory
        DB::table('pic_contacts')->updateOrInsert(
            ['unit_id' => $unitIds['FSKM']],
            [
                'staff_profile_id' => $staffIds['STF-0102'],
                'user_id' => $userIds['dean.demo@example.umt.edu.my'],
                'letter_signatory_name' => 'Prof. Dr. Demo Dekan',
                'letter_signatory_position' => 'Dekan, Fakulti Sains Komputer dan Matematik',
                'letter_signature_path' => null,
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
                'deleted_at' => null,
            ]
        );
    }
}
