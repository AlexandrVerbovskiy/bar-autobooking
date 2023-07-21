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
        Schema::table('logs', function (Blueprint $table) {
            $table->dateTime('start_operation_time', 6)->nullable()->default(null);
            $table->dateTime('created_at_micro', 6)->nullable()->default(DB::raw('CURRENT_TIMESTAMP(6)'));
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('logs', function (Blueprint $table) {
            $table->dropColumn('start_operation_time');
            $table->dropColumn('created_at_micro');
        });
    }
};
