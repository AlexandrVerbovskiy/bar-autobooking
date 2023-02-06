<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dateTime('time_prev_reset_request_count')->nullable()->default(null);
            $table->bigInteger('count_blocked')->default(0);
            $table->bigInteger('count_requests')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('time_prev_reset_request_count');
            $table->dropColumn('count_blocked');
            $table->dropColumn('count_requests');
        });
    }
};
