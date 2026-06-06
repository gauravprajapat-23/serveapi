<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $columns = Schema::getColumnListing('services');

        Schema::table('services', function (Blueprint $table) use ($columns) {
            if (!in_array('whats_included', $columns)) {
                $table->json('whats_included')->nullable()->after('description');
            }
            if (!in_array('process_steps', $columns)) {
                $table->json('process_steps')->nullable()->after('whats_included');
            }
            if (!in_array('faq_items', $columns)) {
                $table->json('faq_items')->nullable()->after('process_steps');
            }
            if (!in_array('cities_available', $columns)) {
                $table->string('cities_available', 255)->nullable()->after('faq_items');
            }
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['whats_included', 'process_steps', 'faq_items', 'cities_available']);
        });
    }
};
