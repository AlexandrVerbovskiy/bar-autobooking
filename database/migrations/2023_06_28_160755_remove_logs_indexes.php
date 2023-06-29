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
            $table->dropIndex('logs_start_operation_time_index');
            $table->dropIndex("logs_account_id_index");
            $table->dropIndex("logs_created_at_index");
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
            $table->index('start_operation_time');
            $table->index('account_id');
            $table->index('created_at');
        });
    }
};
