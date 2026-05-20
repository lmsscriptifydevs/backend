<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DebugPusher extends Command
{
    protected $signature = 'pusher:debug';
    protected $description = 'Debug Pusher configuration and connection';

    public function handle()
    {
        $this->info('🔍 Debugging Pusher Configuration...');
        $this->newLine();

        // Check broadcast driver
        $broadcastDriver = config('broadcasting.default');
        $this->info("Broadcast Driver: {$broadcastDriver}");

        if ($broadcastDriver !== 'pusher') {
            $this->error('❌ Broadcasting driver is not set to pusher');
            $this->info('💡 Set BROADCAST_DRIVER=pusher in your .env file');
            return;
        }

        // Check Pusher configuration
        $pusherConfig = config('broadcasting.connections.pusher');

        $this->info('Pusher Configuration:');
        $this->table(['Key', 'Value', 'Status'], [
            ['App ID', $pusherConfig['app_id'] ?? 'Not set', $pusherConfig['app_id'] ? '✅' : '❌'],
            ['Key', $pusherConfig['key'] ?? 'Not set', $pusherConfig['key'] ? '✅' : '❌'],
            ['Secret', $pusherConfig['secret'] ? str_repeat('*', strlen($pusherConfig['secret'])) : 'Not set', $pusherConfig['secret'] ? '✅' : '❌'],
            ['Cluster', $pusherConfig['options']['cluster'] ?? 'Not set', isset($pusherConfig['options']['cluster']) ? '✅' : '❌'],
            ['Use TLS', $pusherConfig['options']['useTLS'] ?? 'Not set', isset($pusherConfig['options']['useTLS']) ? '✅' : '❌'],
        ]);

        // Check required fields
        $requiredFields = ['app_id', 'key', 'secret'];
        $missingFields = [];

        foreach ($requiredFields as $field) {
            if (empty($pusherConfig[$field])) {
                $missingFields[] = $field;
            }
        }

        if (!empty($missingFields)) {
            $this->error('❌ Missing required Pusher configuration:');
            foreach ($missingFields as $field) {
                $this->error("   - {$field}");
            }
            $this->newLine();
            $this->info('💡 Add the following to your .env file:');
            $this->info('PUSHER_APP_ID=your_app_id');
            $this->info('PUSHER_APP_KEY=your_app_key');
            $this->info('PUSHER_APP_SECRET=your_app_secret');
            $this->info('PUSHER_APP_CLUSTER=your_cluster');
            return;
        }

        // Test Pusher connection
        $this->info('🔗 Testing Pusher connection...');

        try {
            $pusher = new \Pusher\Pusher(
                $pusherConfig['key'],
                $pusherConfig['secret'],
                $pusherConfig['app_id'],
                $pusherConfig['options']
            );

            $result = $pusher->trigger('test-channel', 'test-event', [
                'message' => 'Debug test message',
                'timestamp' => now()->toISOString()
            ]);

            $this->info('✅ Pusher connection successful!');
            $this->info("Response: " . json_encode($result, JSON_PRETTY_PRINT));

        } catch (\Pusher\ApiErrorException $e) {
            $this->error('❌ Pusher API Error:');
            $this->error("   Message: {$e->getMessage()}");
            $this->error("   Code: {$e->getCode()}");
            if ($e->getResponseBody()) {
                $this->error("   Response: {$e->getResponseBody()}");
            }

            $this->newLine();
            $this->info('💡 Common solutions:');
            $this->info('   - Check your Pusher app credentials');
            $this->info('   - Verify your Pusher app is active');
            $this->info('   - Ensure the cluster is correct');
            $this->info('   - Check your account limits');

        } catch (\Exception $e) {
            $this->error('❌ Connection failed:');
            $this->error("   {$e->getMessage()}");
            $this->error("   File: {$e->getFile()}:{$e->getLine()}");

            $this->newLine();
            $this->info('💡 Possible issues:');
            $this->info('   - Network connectivity problems');
            $this->info('   - Firewall blocking outbound connections');
            $this->info('   - Invalid SSL certificates');
            $this->info('   - Pusher package not installed correctly');
        }

        // Check if MessageSent event exists
        $this->newLine();
        $this->info('📡 Checking broadcast event...');

        if (class_exists('App\Events\MessageSent')) {
            $this->info('✅ MessageSent event class found');

            // Check if it implements ShouldBroadcast
            $reflection = new \ReflectionClass('App\Events\MessageSent');
            $interfaces = $reflection->getInterfaceNames();

            if (in_array('Illuminate\Contracts\Broadcasting\ShouldBroadcast', $interfaces)) {
                $this->info('✅ MessageSent implements ShouldBroadcast');
            } else {
                $this->error('❌ MessageSent does not implement ShouldBroadcast');
                $this->info('💡 Make sure your event class implements ShouldBroadcast interface');
            }
        } else {
            $this->error('❌ MessageSent event class not found');
            $this->info('💡 Create the event class: php artisan make:event MessageSent');
        }

        $this->newLine();
        $this->info('🏁 Debug complete!');
    }
}
