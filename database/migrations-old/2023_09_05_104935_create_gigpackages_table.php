<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGigpackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('gigpackages', function (Blueprint $table) {
            $table->id();
            $table->string('gig_id')->nullable();
            $table->string('title')->nullable();
            $table->string('source_file')->nullable();
            $table->string('resulation')->nullable();
            $table->string('ravision')->nullable();
            $table->string('delivery_time')->nullable();
            $table->string('total')->nullable();
            $table->string('type')->nullable();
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
        Schema::dropIfExists('gigpackages');
    }
}
