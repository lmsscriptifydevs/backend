<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        // Purani command
        $schedule->command('users:evaluate-levels')->everySixHours();

        // Aapki nayi image check karne wali command (Har ghante chalegi)
        $schedule->command('gig:check-images')->hourly();

        // Auto-cancel overdue orders maxed extensions
        $schedule->command('orders:auto-cancel')->daily();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}