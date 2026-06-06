<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('technician_id');
            $table->enum('document_type', ['aadhaar', 'pan', 'license', 'certificate']);
            $table->string('document_url', 255);
            $table->enum('verification_status', [
                'pending', 'verified', 'rejected'
            ])->default('pending');
            $table->timestamp('uploaded_at')->nullable()->useCurrent();

            $table->foreign('technician_id')->references('id')->on('technicians')->onDelete('cascade');
            $table->index('technician_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_documents');
    }
};
