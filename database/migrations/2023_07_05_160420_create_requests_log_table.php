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
        Schema::create('requests_log', function (Blueprint $table) {
            $table->id();
            $table->text('link');
            $table->text('link_name');
            $table->text('account_email');
            $table->integer('priority')->nullable()->default(null);
            $table->text('mode_type');
            $table->text('paid_type');
            $table->boolean('success');
            $table->double('duration');
            $table->dateTime('start_operation_time');
            $table->text('result');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requests_log');
    }
};
