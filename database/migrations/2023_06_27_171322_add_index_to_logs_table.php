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
            $table->index(['success', 'mode_type'], 'logs_filter_index')->prefix(['', '', 3072]);
            $table->index('mode_type');
            $table->index('start_operation_time');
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
            $table->dropIndex('logs_filter_index');
            $table->dropIndex('logs_mode_type_index');
            $table->dropIndex('logs_start_operation_time_index');
        });
    }
};
