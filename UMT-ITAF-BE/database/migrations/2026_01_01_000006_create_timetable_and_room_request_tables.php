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
        // Part 3B (3 tables): timetable_constraints, timetable_entries, room_requests
        Schema::create('timetable_constraints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->string('rule_type', 50);
            $table->boolean('allow_fri_sat_online')->default(true);
            $table->integer('max_daily_hours')->default(6);
            $table->jsonb('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('timetable_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('day_of_week', 10); // SUN–SAT
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_confirmed')->default(false);
            $table->string('conflict_note', 255)->nullable();
            $table->timestamps();
            $table->index(['academic_session_id', 'room_id', 'day_of_week']);
        });

        Schema::create('room_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_type', 20); // BOOKING, SWAP
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('timetable_entry_id')->nullable()->constrained('timetable_entries')->nullOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->date('requested_date')->nullable();
            $table->string('day_of_week', 10)->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('expected_capacity')->nullable();
            $table->string('purpose', 255);
            $table->string('status', 20)->default('DRAFT');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE timetable_entries ADD CONSTRAINT timetable_entries_time_valid CHECK (end_time > start_time)');
            DB::statement('ALTER TABLE room_requests ADD CONSTRAINT room_requests_time_valid CHECK (end_time > start_time)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_requests');
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('timetable_constraints');
    }
};
