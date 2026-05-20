<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class RenameStatisticsCounters extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('websockets_statistics_entries', function (Blueprint $table) {
            // Add new columns
            $table->integer('peak_connections_count')->after('peak_connection_count')->nullable();
            $table->integer('websocket_messages_count')->after('websocket_message_count')->nullable();
            $table->integer('api_messages_count')->after('api_message_count')->nullable();
        });

        // Copy data
        DB::statement('UPDATE websockets_statistics_entries SET
            peak_connections_count = peak_connection_count,
            websocket_messages_count = websocket_message_count,
            api_messages_count = api_message_count');

        // Drop old columns
        Schema::table('websockets_statistics_entries', function (Blueprint $table) {
            $table->dropColumn('peak_connection_count');
            $table->dropColumn('websocket_message_count');
            $table->dropColumn('api_message_count');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Recreate old columns
        Schema::table('websockets_statistics_entries', function (Blueprint $table) {
            $table->integer('peak_connection_count')->after('app_id')->nullable();
            $table->integer('websocket_message_count')->after('peak_connections_count')->nullable();
            $table->integer('api_message_count')->after('websocket_messages_count')->nullable();
        });

        // Copy data back
        DB::statement('UPDATE websockets_statistics_entries SET
            peak_connection_count = peak_connections_count,
            websocket_message_count = websocket_messages_count,
            api_message_count = api_messages_count');

        // Drop new columns
        Schema::table('websockets_statistics_entries', function (Blueprint $table) {
            $table->dropColumn('peak_connections_count');
            $table->dropColumn('websocket_messages_count');
            $table->dropColumn('api_messages_count');
        });
    }
}
