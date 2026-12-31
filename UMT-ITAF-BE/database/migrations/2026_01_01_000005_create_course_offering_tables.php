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
        // Part 3A (4 tables): course_offerings, course_offering_programmes, course_offering_lecturers, approval_workflows
        Schema::create('course_offerings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_num', 50)->unique();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('academic_units')->restrictOnDelete();
            $table->foreignId('preferred_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('offering_type', 15); // OPEN, CLOSE
            $table->string('teaching_mode', 15); // ONLINE, F2F
            $table->string('group_code', 20);
            $table->integer('student_count')->default(0);
            $table->boolean('is_cross_listed')->default(false);
            $table->boolean('is_time_synchronized')->default(false);
            $table->foreignId('merged_parent_id')->nullable()->constrained('course_offerings')->nullOnDelete();
            $table->decimal('lecture_hours', 5, 2)->default(0);
            $table->decimal('lab_hours', 5, 2)->default(0);
            $table->decimal('tutorial_hours', 5, 2)->default(0);
            $table->decimal('fieldwork_hours', 5, 2)->default(0);
            $table->decimal('total_teaching_hours', 6, 2)->default(0);
            $table->string('status', 20)->default('DRAFT');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['academic_session_id', 'unit_id', 'status']);
        });

        Schema::create('course_offering_programmes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->integer('target_semester_num')->nullable();
        });

        Schema::create('course_offering_lecturers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->restrictOnDelete();
            $table->string('role', 20); // COORDINATOR, INSTRUCTOR
            $table->string('component_type', 20)->default('ALL'); // ALL, LECTURE, TUTORIAL, LAB, FIELDWORK
            $table->decimal('allocated_hours', 5, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('approval_workflows', function (Blueprint $table): void {
            $table->id();
            $table->string('approvable_type', 60);
            $table->unsignedBigInteger('approvable_id');
            $table->string('action', 20); // SUBMIT, APPROVE, REJECT
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('acted_at')->useCurrent();
            $table->index(['approvable_type', 'approvable_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE course_offerings ADD CONSTRAINT course_offerings_student_count_nonneg CHECK (student_count >= 0)');
            DB::statement('ALTER TABLE course_offerings ADD CONSTRAINT course_offerings_hours_nonneg CHECK (lecture_hours >= 0 AND lab_hours >= 0 AND tutorial_hours >= 0 AND fieldwork_hours >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('course_offering_lecturers');
        Schema::dropIfExists('course_offering_programmes');
        Schema::dropIfExists('course_offerings');
    }
};
