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
        // Part 2B (6 tables): academic_sessions, programmes, accreditation_profiles, courses,
        // programme_schemes, programme_scheme_courses
        // Keep surrogate id PK; session_code mirrors MyNemo kodsesi as a unique natural sync key
        Schema::create('academic_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('session_code', 30); // MyNemo kodsesi, e.g., D201718-I
            $table->string('name', 150); // MyNemo nama_sesi
            $table->string('session_year', 20); // MyNemo kohort, e.g., 2017/2018
            $table->string('semester', 20);
            $table->string('academic_level', 30); // Derived from mod_pgjn (Diploma, Degree, Foundation)
            $table->unsignedSmallInteger('cohort_sequence')->nullable(); // MyNemo jujukan
            $table->string('source', 20)->nullable(); // MyNemo sumber, e.g., SMP
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('programmes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->foreignId('department_unit_id')->nullable()->constrained('academic_units')->nullOnDelete();
            $table->string('program_code', 30);
            $table->string('name_ms', 200);
            $table->string('name_en', 200)->nullable();
            $table->string('academic_level', 30);
            $table->unsignedSmallInteger('study_duration_long_semesters')->nullable();
            $table->unsignedSmallInteger('study_duration_short_semesters')->nullable();
            $table->decimal('study_duration_years', 4, 2)->nullable();
            $table->string('status', 25)->default('ACTIVE');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Attach deferred FK staff_profiles.programme_id -> programmes.id
        Schema::table('staff_profiles', function (Blueprint $table): void {
            $table->foreign('programme_id')
                ->references('id')
                ->on('programmes')
                ->nullOnDelete();
        });

        Schema::create('accreditation_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->string('accreditation_ref', 80);
            $table->string('accreditation_body', 50)->default('MQA');
            $table->string('accreditation_level', 30); // FULL, PROVISIONAL, SCREENING, DEVELOPMENT
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->date('estimated_reaudit_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->foreignId('first_offered_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->string('course_code', 30);
            $table->string('title_ms', 200);
            $table->string('title_en', 200)->nullable();
            $table->decimal('credit_hours', 4, 2);
            $table->unsignedSmallInteger('theory_credits')->default(0);
            $table->unsignedSmallInteger('practical_credits')->default(0);
            $table->string('course_classification', 40)->nullable();
            $table->decimal('exam_hours', 5, 2)->nullable();
            $table->boolean('is_university_course')->default(false);
            $table->string('senate_reference', 100)->nullable();
            $table->string('status', 25)->default('ACTIVE');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('programme_schemes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->string('scheme_code', 30);
            $table->foreignId('effective_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('cloned_from_scheme_id')->nullable()->constrained('programme_schemes')->nullOnDelete();
            $table->string('status', 25)->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('programme_scheme_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_scheme_id')->constrained('programme_schemes')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->smallInteger('study_year');
            $table->smallInteger('semester_num');
            $table->string('course_category', 20); // CORE, ELECTIVE, UNI
            $table->string('citizenship_type', 15)->default('ALL'); // ALL, LOCAL, INTERNATIONAL
            $table->integer('default_section_size')->default(40);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX academic_sessions_code_active_unique ON academic_sessions (session_code) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX programmes_code_active_unique ON programmes (program_code) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX courses_code_active_unique ON courses (course_code) WHERE deleted_at IS NULL');
            DB::statement('ALTER TABLE courses ADD CONSTRAINT courses_credit_hours_positive CHECK (credit_hours > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_scheme_courses');
        Schema::dropIfExists('programme_schemes');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('accreditation_profiles');

        Schema::table('staff_profiles', function (Blueprint $table): void {
            $table->dropForeign(['programme_id']);
        });

        Schema::dropIfExists('programmes');
        Schema::dropIfExists('academic_sessions');
    }
};
