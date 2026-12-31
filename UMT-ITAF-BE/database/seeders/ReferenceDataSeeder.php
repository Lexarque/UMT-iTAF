<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $options = [
            // Room types
            ['category_code' => 'ROOM_TYPE', 'code' => 'LECTURE_HALL', 'label_bm' => 'Dewan Kuliah', 'sort_order' => 1],
            ['category_code' => 'ROOM_TYPE', 'code' => 'SEMINAR_ROOM', 'label_bm' => 'Bilik Seminar', 'sort_order' => 2],
            ['category_code' => 'ROOM_TYPE', 'code' => 'COMPUTER_LAB', 'label_bm' => 'Makmal Komputer', 'sort_order' => 3],
            ['category_code' => 'ROOM_TYPE', 'code' => 'SCIENCE_LAB', 'label_bm' => 'Makmal Sains', 'sort_order' => 4],
            // Accreditation bodies
            ['category_code' => 'ACCREDITATION_BODY', 'code' => 'MQA', 'label_bm' => 'Agensi Kelayakan Malaysia (MQA)', 'sort_order' => 1],
            ['category_code' => 'ACCREDITATION_BODY', 'code' => 'EAC', 'label_bm' => 'Majlis Akreditasi Kejuruteraan (EAC)', 'sort_order' => 2],
            // Accreditation levels
            ['category_code' => 'ACCREDITATION_LEVEL', 'code' => 'FULL', 'label_bm' => 'Akreditasi Penuh', 'sort_order' => 1],
            ['category_code' => 'ACCREDITATION_LEVEL', 'code' => 'PROVISIONAL', 'label_bm' => 'Akreditasi Sementara', 'sort_order' => 2],
            ['category_code' => 'ACCREDITATION_LEVEL', 'code' => 'SCREENING', 'label_bm' => 'Saringan', 'sort_order' => 3],
            ['category_code' => 'ACCREDITATION_LEVEL', 'code' => 'DEVELOPMENT', 'label_bm' => 'Pembangunan', 'sort_order' => 4],
            // Course classifications
            ['category_code' => 'COURSE_CLASSIFICATION', 'code' => 'CORE', 'label_bm' => 'Teras Program', 'sort_order' => 1],
            ['category_code' => 'COURSE_CLASSIFICATION', 'code' => 'ELECTIVE', 'label_bm' => 'Elektif', 'sort_order' => 2],
            ['category_code' => 'COURSE_CLASSIFICATION', 'code' => 'UNIVERSITY', 'label_bm' => 'Kursus Universiti', 'sort_order' => 3],
            // Academic levels
            ['category_code' => 'ACADEMIC_LEVEL', 'code' => 'FOUNDATION', 'label_bm' => 'Asasi', 'sort_order' => 1],
            ['category_code' => 'ACADEMIC_LEVEL', 'code' => 'DIPLOMA', 'label_bm' => 'Diploma', 'sort_order' => 2],
            ['category_code' => 'ACADEMIC_LEVEL', 'code' => 'DEGREE', 'label_bm' => 'Sarjana Muda', 'sort_order' => 3],
            ['category_code' => 'ACADEMIC_LEVEL', 'code' => 'MASTER', 'label_bm' => 'Sarjana', 'sort_order' => 4],
            ['category_code' => 'ACADEMIC_LEVEL', 'code' => 'PHD', 'label_bm' => 'Doktor Falsafah', 'sort_order' => 5],
        ];

        foreach ($options as $opt) {
            DB::table('reference_options')->updateOrInsert(
                ['category_code' => $opt['category_code'], 'code' => $opt['code']],
                [
                    'label_bm' => $opt['label_bm'],
                    'sort_order' => $opt['sort_order'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }
    }
}
