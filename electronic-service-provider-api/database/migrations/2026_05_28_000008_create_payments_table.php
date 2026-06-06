<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->enum('payment_method', ['cash', 'upi', 'card', 'net_banking', 'wallet']);
            $table->string('transaction_id', 255)->nullable();
            $table->string('gateway_name', 100)->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('payment_status', [
                'pending', 'success', 'failed', 'refunded'
            ])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->foreign('booking_id')->references('id')->on('bookings');
            $table->index('booking_id');
            $table->index('transaction_id');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
