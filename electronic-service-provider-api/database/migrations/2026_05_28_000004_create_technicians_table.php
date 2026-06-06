<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technicians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('employee_code', 100)->unique()->nullable();
            $table->integer('experience_years')->default(0);
            $table->string('specialization', 255)->nullable();
            $table->string('aadhaar_number', 20)->nullable();
            $table->boolean('is_available')->default(true);
            $table->decimal('rating', 3, 2)->default(0);
            $table->integer('total_jobs_completed')->default(0);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index('is_available');
            $table->index('rating');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technicians');
    }
};
