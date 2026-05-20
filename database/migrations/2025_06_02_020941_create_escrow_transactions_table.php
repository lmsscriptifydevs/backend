<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEscrowTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('escrow_transactions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('order_id')->constrained()->onDelete('cascade');
    $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
    $table->foreignId('freelancer_id')->constrained('users')->onDelete('cascade');
    $table->string('escrow_transaction_id')->unique();
    $table->decimal('amount', 10, 2);
    $table->enum('status', ['pending', 'funded', 'released', 'cancelled', 'disputed'])->default('pending');
    $table->json('escrow_data')->nullable();
    $table->json('webhook_data')->nullable();
    $table->timestamps();

    $table->index(['order_id', 'status']);
});
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('escrow_transactions');
    }
}
