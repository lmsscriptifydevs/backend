<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePropertiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->nullable(true);
            $table->string('area_name')->nullable(true);
            $table->bigInteger('number_of_rooms')->nullable(true);
            $table->text('other_freture')->nullable(true);
            $table->string('phone')->nullable(true);
            $table->bigInteger('monthly_price')->nullable(true);
            $table->string('advert_duration')->nullable(true);
            $table->string('province')->nullable(true);
            $table->string('district')->nullable(true);
            $table->string('advert_duration2')->nullable(true);
            $table->string('image')->nullable(true);
            $table->timestamps();
        });
        
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('properties');
    }
}
