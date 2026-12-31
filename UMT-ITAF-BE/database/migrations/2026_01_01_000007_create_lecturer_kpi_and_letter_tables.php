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
        // Part 4A (5 tables): lecturer_course_potentials, staff_kpis, staff_kpi_criteria,
        // staff_kpi_values, appointment_letters
        Schema::create('lecturer_course_potentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('staff_kpis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->integer('kpi_year');
            $table->decimal('total_teaching_hours', 6, 2)->default(0);
            $table->decimal('kpi_score', 5, 2)->nullable();
            $table->string('verification_status', 20)->default('PENDING');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_profile_id', 'kpi_year']);
        });

        // Dynamic KPI criteria linked to reusable workload definitions (weight * coefficient)
        Schema::create('staff_kpi_criteria', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('category', 50);
            $table->text('description')->nullable();
            $table->foreignId('workload_definition_id')->nullable()->constrained('workload_definitions')->nullOnDelete();
            $table->boolean('contributes_to_supervision_total')->default(false);
            $table->boolean('contributes_to_ltst')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Per-criterion values with frozen factor_snapshot (nullable when LTST is disabled or unlinked)
        Schema::create('staff_kpi_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_kpi_id')->constrained('staff_kpis')->cascadeOnDelete();
            $table->foreignId('staff_kpi_criterion_id')->constrained('staff_kpi_criteria')->restrictOnDelete();
            $table->unsignedInteger('actual_count')->default(0);
            $table->decimal('factor_snapshot', 10, 4)->nullable();
            $table->decimal('total_hours', 10, 4)->nullable();
            $table->timestamps();
            $table->unique(['staff_kpi_id', 'staff_kpi_criterion_id'], 'staff_kpi_values_pair_unique');
        });

        Schema::create('appointment_letters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->restrictOnDelete();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->string('letter_num', 60)->unique();
            $table->boolean('is_published')->default(false);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE staff_kpi_values ADD CONSTRAINT staff_kpi_values_count_nonneg CHECK (actual_count >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_letters');
        Schema::dropIfExists('staff_kpi_values');
        Schema::dropIfExists('staff_kpi_criteria');
        Schema::dropIfExists('staff_kpis');
        Schema::dropIfExists('lecturer_course_potentials');
    }
};
