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
        Schema::table('proxy', function (Blueprint $table) {
            $table->boolean('active')->default(false);
            $table->boolean('hidden')->default(false);
            $table->string('error')->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('proxy', function (Blueprint $table) {
            $table->dropColumn('active');
            $table->dropColumn('hidden');
            $table->dropColumn('status');
        });
    }
};
