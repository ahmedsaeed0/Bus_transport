<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trip_runs')) {
            Schema::create('trip_runs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
                $table->foreignId('university_id')->constrained()->cascadeOnDelete();
                $table->foreignId('university_branch_id')->constrained()->cascadeOnDelete();
                $table->foreignId('transport_schedule_id')->nullable()->constrained('university_transport_schedules')->nullOnDelete();
                $table->date('trip_date');
                $table->string('direction');
                $table->time('scheduled_time')->nullable();
                $table->string('status')->default('scheduled');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->unique(['driver_id', 'university_branch_id', 'transport_schedule_id', 'trip_date', 'direction'], 'trip_runs_unique_assignment');
                $table->index(['trip_date', 'direction', 'status']);
            });
        }

        Schema::table('student_trip_statuses', function (Blueprint $table) {
            $table->index('student_id', 'student_trip_statuses_student_id_index');
            $table->dropUnique(['student_id', 'trip_date', 'direction']);
            $table->foreignId('trip_run_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unique(['trip_run_id', 'student_id'], 'trip_run_student_unique');
        });
    }

    public function down(): void
    {
        Schema::table('student_trip_statuses', function (Blueprint $table) {
            $table->dropUnique('trip_run_student_unique');
            $table->dropConstrainedForeignId('trip_run_id');
            $table->unique(['student_id', 'trip_date', 'direction']);
        });

        Schema::dropIfExists('trip_runs');
    }
};
