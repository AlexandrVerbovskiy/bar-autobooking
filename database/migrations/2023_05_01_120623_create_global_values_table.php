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
        Schema::create('global_values', function (Blueprint $table) {
            $table->id();
            $table->string("key");
            $table->string("value");
            $table->timestamps();
        });

        DB::table('global_values')->insert(
            [
                ['key' => 'is_server_ip_in_use', 'value' => 'false']
            ]
        );
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('global_values');
    }
};
