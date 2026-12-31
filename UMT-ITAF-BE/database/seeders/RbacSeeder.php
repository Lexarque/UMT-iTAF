<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $roles = [
            ['code' => 'ADMIN', 'name' => 'Pentadbir Sistem'],
            ['code' => 'TOP_MGMT', 'name' => 'Pengurusan Tertinggi'],
            ['code' => 'DEAN', 'name' => 'Dekan Fakulti'],
            ['code' => 'DEPT_HEAD', 'name' => 'Ketua Jabatan'],
            ['code' => 'PROG_HEAD', 'name' => 'Ketua Program'],
            ['code' => 'CENTRE_STAFF', 'name' => 'Staf Pusat Akademik'],
            ['code' => 'PPPA', 'name' => 'Pegawai PPPA'],
            ['code' => 'PPH', 'name' => 'Pegawai PPH'],
            ['code' => 'PPPL', 'name' => 'Pegawai PPPL'],
            ['code' => 'PENDAFTAR', 'name' => 'Pegawai Pendaftar'],
            ['code' => 'LECTURER', 'name' => 'Pensyarah'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['code' => $role['code']],
                ['name' => $role['name'], 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $permissions = [
            ['code' => 'admin.users.manage', 'module_group' => 'ADMIN', 'description' => 'Manage user accounts'],
            ['code' => 'admin.rbac.manage', 'module_group' => 'ADMIN', 'description' => 'Manage roles and extra permissions'],
            ['code' => 'admin.reference.manage', 'module_group' => 'ADMIN', 'description' => 'Manage reference dropdown data'],
            ['code' => 'admin.audit.view', 'module_group' => 'ADMIN', 'description' => 'View read-only audit logs'],
            ['code' => 'admin.api.manage', 'module_group' => 'ADMIN', 'description' => 'Manage API clients and sync logs'],
            ['code' => 'master.org.manage', 'module_group' => 'MASTER_DATA', 'description' => 'Manage units, positions, staff, and appointments'],
            ['code' => 'master.academic.manage', 'module_group' => 'MASTER_DATA', 'description' => 'Manage sessions, programmes, courses, and accreditation'],
            ['code' => 'master.facility.manage', 'module_group' => 'MASTER_DATA', 'description' => 'Manage buildings and rooms'],
            ['code' => 'offerings.manage', 'module_group' => 'OFFERINGS', 'description' => 'Create and submit course offerings'],
            ['code' => 'offerings.approve', 'module_group' => 'OFFERINGS', 'description' => 'Approve or reject course offerings'],
            ['code' => 'timetable.generate', 'module_group' => 'TIMETABLE', 'description' => 'Configure constraints and generate timetable'],
            ['code' => 'timetable.view', 'module_group' => 'TIMETABLE', 'description' => 'View schedules and timetable statistics'],
            ['code' => 'rooms.request', 'module_group' => 'ROOMS', 'description' => 'Submit room booking or swap requests'],
            ['code' => 'rooms.approve', 'module_group' => 'ROOMS', 'description' => 'Approve room bookings and swaps'],
            ['code' => 'kpi.manage', 'module_group' => 'KPI', 'description' => 'Manage workload rules, KPI criteria, and verifications'],
            ['code' => 'kpi.view', 'module_group' => 'KPI', 'description' => 'View staff KPIs and teaching workloads'],
            ['code' => 'letters.publish', 'module_group' => 'LETTERS', 'description' => 'Approve and publish appointment letters'],
            ['code' => 'letters.download', 'module_group' => 'LETTERS', 'description' => 'Download own published appointment letters'],
            ['code' => 'dashboard.executive.view', 'module_group' => 'DASHBOARD', 'description' => 'View executive dashboard and AI insights'],
            ['code' => 'forecast.manage', 'module_group' => 'FORECAST', 'description' => 'Run and save programme demand forecasts'],
            ['code' => 'reports.export', 'module_group' => 'REPORTS', 'description' => 'Export queued PDF and Excel reports'],
            ['code' => 'support.submit', 'module_group' => 'SUPPORT', 'description' => 'Submit issue report via Support button'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $perm['code']],
                [
                    'module_group' => $perm['module_group'],
                    'description' => $perm['description'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $roleIds = DB::table('roles')->pluck('id', 'code');
        $permIds = DB::table('permissions')->pluck('id', 'code');

        $matrix = [
            'ADMIN' => $permIds->keys()->all(),
            'TOP_MGMT' => ['dashboard.executive.view', 'timetable.view', 'kpi.view', 'forecast.manage', 'reports.export', 'support.submit'],
            'DEAN' => ['dashboard.executive.view', 'timetable.view', 'kpi.view', 'forecast.manage', 'reports.export', 'support.submit'],
            'DEPT_HEAD' => ['admin.rbac.manage', 'offerings.manage', 'timetable.view', 'kpi.view', 'dashboard.executive.view', 'reports.export', 'support.submit'],
            'PROG_HEAD' => ['master.academic.manage', 'offerings.manage', 'timetable.view', 'forecast.manage', 'reports.export', 'support.submit'],
            'CENTRE_STAFF' => ['master.academic.manage', 'offerings.manage', 'timetable.view', 'forecast.manage', 'support.submit'],
            'PPPA' => ['master.academic.manage', 'offerings.approve', 'timetable.generate', 'timetable.view', 'letters.publish', 'reports.export', 'support.submit'],
            'PPH' => ['master.facility.manage', 'rooms.approve', 'timetable.view', 'reports.export', 'support.submit'],
            'PPPL' => ['master.facility.manage', 'rooms.approve', 'timetable.view', 'reports.export', 'support.submit'],
            'PENDAFTAR' => ['master.org.manage', 'kpi.manage', 'kpi.view', 'reports.export', 'support.submit'],
            'LECTURER' => ['timetable.view', 'rooms.request', 'kpi.view', 'letters.download', 'support.submit'],
        ];

        foreach ($matrix as $roleCode => $codes) {
            $roleId = $roleIds[$roleCode] ?? null;
            if (! $roleId) {
                continue;
            }
            foreach ($codes as $permCode) {
                $permId = $permIds[$permCode] ?? null;
                if (! $permId) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }
        }
    }
}
