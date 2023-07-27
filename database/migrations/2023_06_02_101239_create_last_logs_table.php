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
        Schema::create('last_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('account_id');
            $table->tinyInteger('success');
            $table->dateTime('start_operation_time')->nullable()->default(null);
            $table->text('error_message')->nullable()->default(null);
            $table->text('available_date')->nullable()->default(null);
            $table->text('available_city')->nullable()->default(null);
            $table->text('account_email')->nullable()->default("-");
            $table->timestamps();
            $table->index('account_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('last_logs');
    }
};
