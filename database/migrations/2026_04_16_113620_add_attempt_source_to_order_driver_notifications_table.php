<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_driver_notifications', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempt')->default(1)->after('distance_km');
            $table->string('source', 30)->default('initial')->after('attempt'); // initial | cron_retry | admin_retry
        });
    }

    public function down(): void
    {
        Schema::table('order_driver_notifications', function (Blueprint $table) {
            $table->dropColumn(['attempt', 'source']);
        });
    }
};
