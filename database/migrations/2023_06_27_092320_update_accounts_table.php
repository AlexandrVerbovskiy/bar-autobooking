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
            $table->integer('summary_count_requests')->default(0);
            $table->dateTime('next_update_cookies_start')->nullable()->default(null);
            $table->integer('turbo_mode_duration_hours')->default(0);
            $table->boolean('normal_mode')->default(false);
            $table->dateTime('next_reset_mode_time')->nullable()->default(null);
            $table->integer('normal_mode_duration_hours')->default(0);
            $table->integer('turbo_mode_requests_done')->default(0);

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
            $table->dropColumn('summary_count_requests');
            $table->dropColumn('next_update_cookies_start');
            $table->dropColumn('turbo_mode_duration_hours');
            $table->dropColumn('normal_mode');
            $table->dropColumn('next_reset_mode_time');
            $table->dropColumn('normal_mode_duration_hours');
            $table->dropColumn('turbo_mode_requests_done');
        });
    }
};
