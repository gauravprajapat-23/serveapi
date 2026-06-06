<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technicians', function (Blueprint $table) {
            $table->integer('daily_job_limit')->default(5)->after('total_jobs_completed');
            $table->integer('current_daily_count')->default(0)->after('daily_job_limit');
            $table->date('daily_count_date')->nullable()->after('current_daily_count');
        });
    }

    public function down(): void
    {
        Schema::table('technicians', function (Blueprint $table) {
            $table->dropColumn(['daily_job_limit', 'current_daily_count', 'daily_count_date']);
        });
    }
};
