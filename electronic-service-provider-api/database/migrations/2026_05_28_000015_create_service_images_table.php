<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->string('image_url', 255);
            $table->boolean('is_primary')->default(false);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->foreign('service_id')->references('id')->on('services')->onDelete('cascade');
            $table->index('service_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_images');
    }
};
