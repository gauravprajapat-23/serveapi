<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->string('invoice_number', 100)->unique();
            $table->string('invoice_pdf_url', 255)->nullable();
            $table->timestamp('generated_at')->nullable()->useCurrent();

            $table->foreign('booking_id')->references('id')->on('bookings');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
