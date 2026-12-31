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
        // Part 4B (6 tables): enrollment_histories, programme_forecasts, programme_forecast_courses,
        // executive_insights, api_clients, integration_sync_logs
        Schema::create('enrollment_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->smallInteger('study_year');
            $table->integer('intake_count');
            $table->string('source', 20)->default('MYNEMO'); // MYNEMO, MANUAL
            $table->timestamp('recorded_at')->useCurrent();
        });

        Schema::create('programme_forecasts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->foreignId('programme_scheme_id')->constrained('programme_schemes')->restrictOnDelete();
            $table->foreignId('target_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->boolean('is_manual_baseline')->default(false);
            $table->integer('baseline_intake')->nullable();
            $table->integer('projected_students');
            $table->integer('projected_sections');
            $table->integer('estimated_rooms');
            $table->integer('estimated_lecturers');
            $table->string('status', 20)->default('DRAFT');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('programme_forecast_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_forecast_id')->constrained('programme_forecasts')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->smallInteger('study_year');
            $table->smallInteger('semester_num');
            $table->integer('projected_students');
            $table->integer('estimated_sections');
            $table->integer('estimated_rooms');
            $table->integer('estimated_lecturers');
        });

        Schema::create('executive_insights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('academic_units')->nullOnDelete();
            $table->string('role_scope', 30);
            $table->string('risk_level', 20);
            $table->text('ai_summary');
            $table->jsonb('recommendations')->nullable();
            $table->boolean('is_fallback')->default(false);
            $table->timestamp('generated_at')->useCurrent();
        });

        Schema::create('api_clients', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('owner_name', 120);
            $table->string('owner_email', 120);
            $table->foreignId('scope_unit_id')->nullable()->constrained('academic_units')->nullOnDelete();
            $table->string('token_hash', 255)->unique();
            $table->jsonb('scopes')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('overlap_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('integration_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_client_id')->nullable()->constrained('api_clients')->nullOnDelete();
            $table->string('direction', 15); // INBOUND, OUTBOUND
            $table->string('target_system', 40);
            $table->string('endpoint', 200);
            $table->integer('http_status');
            $table->string('status', 20);
            $table->jsonb('payload_summary')->nullable();
            $table->timestamp('synced_at')->useCurrent();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE enrollment_histories ADD CONSTRAINT enrollment_histories_intake_nonneg CHECK (intake_count >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_sync_logs');
        Schema::dropIfExists('api_clients');
        Schema::dropIfExists('executive_insights');
        Schema::dropIfExists('programme_forecast_courses');
        Schema::dropIfExists('programme_forecasts');
        Schema::dropIfExists('enrollment_histories');
    }
};
