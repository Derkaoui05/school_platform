<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('level', 80)->nullable();
            $table->unsignedTinyInteger('duration_years')->default(2);
            $table->text('description')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('email');
            $table->string('cin', 30)->nullable()->unique()->after('birth_date');
            $table->string('phone', 30)->nullable()->after('cin');
        });

        Schema::table('school_classes', function (Blueprint $table) {
            $table->foreignUuid('program_id')->nullable()->after('academic_year_id')->constrained('programs')->nullOnDelete();
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignUuid('program_id')->nullable()->after('id')->constrained('programs')->nullOnDelete();
            $table->unsignedTinyInteger('semester')->nullable()->after('default_hours_per_week');
            $table->unsignedSmallInteger('total_hours')->nullable()->after('semester');
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->dropColumn(['semester', 'total_hours']);
        });

        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['cin']);
            $table->dropColumn(['birth_date', 'cin', 'phone']);
        });

        Schema::dropIfExists('programs');
    }
};
