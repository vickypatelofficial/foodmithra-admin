<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('zones')
            ->where(function ($query) {
                $query->whereNull('per_km_shipping_charge')
                      ->orWhere('per_km_shipping_charge', 0);
            })
            ->update([
                'minimum_shipping_charge' => 20,
                'per_km_shipping_charge' => 7,
                'maximum_shipping_charge' => 150,
            ]);

        DB::table('zones')
            ->whereNull('maximum_shipping_charge')
            ->update([
                'maximum_shipping_charge' => 150,
            ]);
    }

    public function down(): void
    {
        // No rollback needed
    }
};
