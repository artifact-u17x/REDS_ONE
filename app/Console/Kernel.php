<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{

    /* Note: test with php artisan schedule:work
     * upping any you want to test to ->everyMinute()
     */

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('queue:prune-batches')->daily(); # 2024-11-09 I dont think we are using job batches
        $schedule->command('reds-model-session:check-heartbeat')->everyTenSeconds()->onOneServer(); # 2024-11-09 onOneServer() means jobs are not repeated
        $schedule->command('garden:cellularise-for-daily-model-build')->dailyAt('10:01')->onOneServer(); # 2025-05-13 cellularise the maps for the daily model build
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
