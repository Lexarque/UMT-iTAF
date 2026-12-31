<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Part 2A (8 tables): academic_units, positions, staff_profiles, administrative_appointments,
        // workload_definitions, workload_definition_year_statuses, buildings, rooms
        Schema::create('academic_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30);
            $table->string('name_ms', 200);
            $table->string('name_en', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('unit_type', 20); // FACULTY, CENTRE, ADMIN, DEPT
            $table->foreignId('parent_unit_id')->nullable()->constrained('academic_units')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Merged academic and administrative position register (replaces daftar_jawatan + daftar_jawatan_akademik)
        Schema::create('positions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->string('position_type', 20); // ACADEMIC, ADMINISTRATIVE
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Keep surrogate id PK; store ic_num as separate unique sync key for PDPA safety & MyNemo upserts
        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('staff_num', 40);
            $table->string('ic_num', 30)->nullable();
            $table->foreignId('unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->unsignedBigInteger('programme_id')->nullable(); // FK attached after programmes table exists
            $table->string('full_name', 150);
            $table->string('email', 150);
            $table->string('phone_num', 30)->nullable();
            $table->string('employment_type', 20); // FULL_TIME, PART_TIME
            $table->string('academic_position', 80);
            $table->string('admin_position', 80)->nullable();
            $table->string('expertise_area', 255)->nullable();
            $table->date('service_start_date')->nullable();
            $table->date('retirement_date')->nullable();
            $table->decimal('baseline_teaching_hours', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Formal VC-approved administrative appointments
        Schema::create('administrative_appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('positions')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->foreignId('academic_unit_id')->nullable()->constrained('academic_units')->nullOnDelete();
            $table->string('appointment_scope', 50);
            $table->string('vc_approval_reference', 100)->nullable();
            $table->date('vc_approved_at')->nullable();
            $table->boolean('approved_by_vc')->default(false);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Reusable teaching-load weight/coefficient definitions (replaces jadual_beban_amanah)
        Schema::create('workload_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('workload_type', 150);
            $table->decimal('weight', 8, 4)->default(0);
            $table->decimal('coefficient', 8, 4)->default(1);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Per-year activation overrides (replaces amanah_year_statuses)
        Schema::create('workload_definition_year_statuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workload_definition_id')->constrained('workload_definitions')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['workload_definition_id', 'year'], 'wld_year_status_unique');
        });

        Schema::create('buildings', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30);
            $table->string('name', 150);
            $table->foreignId('owner_unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->restrictOnDelete();
            $table->foreignId('owner_unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->string('room_code', 30);
            $table->string('room_name', 150);
            $table->string('room_type', 40);
            $table->integer('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX academic_units_code_active_unique ON academic_units (code) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX positions_type_code_active_unique ON positions (position_type, code) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX staff_profiles_staff_num_active_unique ON staff_profiles (staff_num) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX staff_profiles_ic_num_active_unique ON staff_profiles (ic_num) WHERE ic_num IS NOT NULL AND deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX buildings_code_active_unique ON buildings (code) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX rooms_room_code_active_unique ON rooms (room_code) WHERE deleted_at IS NULL');
            DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_capacity_positive CHECK (capacity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('buildings');
        Schema::dropIfExists('workload_definition_year_statuses');
        Schema::dropIfExists('workload_definitions');
        Schema::dropIfExists('administrative_appointments');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('academic_units');
    }
};
