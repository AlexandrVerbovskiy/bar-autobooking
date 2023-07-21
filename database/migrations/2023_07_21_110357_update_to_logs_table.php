<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('logs', function (Blueprint $table) {
            $table->dropColumn('start_operation_time');
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->dateTime('start_operation_time', 6)->nullable()->default(null);
            $table->dateTime('created_at_micro', 6)->nullable()->default(DB::raw('CURRENT_TIMESTAMP(6)'));
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('logs', function (Blueprint $table) {
            //
        });
    }
};
