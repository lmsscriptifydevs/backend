<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeadlineExtensionRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('deadline_extension_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('expert_id')->nullable();
            $table->unsignedBigInteger('bd_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->integer('extra_days');
            $table->text('reason');
            $table->text('client_reason')->nullable();
            $table->enum('status', ['pending_bd', 'pending_client', 'approved', 'rejected'])->default('pending_bd');
            $table->timestamps();

            // Foreign keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });

        // Add extension count to orders
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('deadline_extensions_count')->default(0)->after('status');
            $table->integer('deadline_extended_by_days')->default(0)->after('deadline_extensions_count');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('deadline_extension_requests');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['deadline_extensions_count', 'deadline_extended_by_days']);
        });
    }
}
