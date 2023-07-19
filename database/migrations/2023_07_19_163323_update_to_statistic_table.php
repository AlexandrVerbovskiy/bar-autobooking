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
        Schema::table('statistic', function (Blueprint $table) {
            $table->string('prev_available_date_changed')->nullable()->default(null);
            $table->dateTime('time_available_date_changed')->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('statistic', function (Blueprint $table) {
            $table->dropColumn('prev_available_date_changed');
            $table->dropColumn('time_available_date_changed');
        });
    }
};
