<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDenialReasonToDeliveryMenTable extends Migration
{
    public function up()
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            $table->text('denial_reason')->nullable()->after('application_status');
        });
    }

    public function down()
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            $table->dropColumn('denial_reason');
        });
    }
}
