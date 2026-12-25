<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_slots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignUuid('teaching_assignment_id')->constrained('teaching_assignments')->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon .. 7=Sun
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room', 60)->nullable();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['teaching_assignment_id', 'day_of_week']);
        });

        Schema::create('course_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('teaching_assignment_id')->constrained('teaching_assignments')->restrictOnDelete();
            $table->foreignUuid('timetable_slot_id')->nullable()->constrained('timetable_slots')->nullOnDelete();
            $table->date('session_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('room', 60)->nullable();
            $table->string('type', 20)->default('regular'); // regular | makeup
            $table->string('status', 20)->default('scheduled')->index(); // scheduled | in_progress | submitted | cancelled
            $table->string('cancel_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignUuid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['session_date', 'status']);
            $table->index(['teaching_assignment_id', 'session_date']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_session_id')->constrained('course_sessions')->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained('students')->restrictOnDelete();
            $table->string('status', 20)->default('present')->index(); // present | absent | late
            $table->unsignedSmallInteger('late_minutes')->nullable();
            $table->boolean('is_justified')->default(false)->index();
            $table->string('note')->nullable();
            $table->foreignUuid('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['course_session_id', 'student_id']);
            $table->index(['student_id', 'status', 'is_justified']);
        });

        Schema::create('justifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->restrictOnDelete();
            $table->date('date_from');
            $table->date('date_to');
            $table->text('reason');
            $table->string('file_path');
            $table->string('file_original_name');
            $table->string('file_mime', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_comment')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        Schema::create('justification_attendance_record', function (Blueprint $table) {
            $table->foreignUuid('justification_id')->constrained('justifications')->cascadeOnDelete();
            $table->foreignUuid('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();

            $table->primary(['justification_id', 'attendance_record_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->uuidMorphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('auditable_type')->index();
            $table->uuid('auditable_id')->index();
            $table->string('action', 40)->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->json('value')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('justification_attendance_record');
        Schema::dropIfExists('justifications');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('course_sessions');
        Schema::dropIfExists('timetable_slots');
    }
};
