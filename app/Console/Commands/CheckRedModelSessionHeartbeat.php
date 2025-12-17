<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RedsModelSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CheckRedModelSessionHeartbeat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reds-model-session:check-heartbeat';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check the last heartbeat for processing model sessions and mark them as failed if unresponsive';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $timeout = Carbon::now()->subSeconds(2);

        $sessions = RedsModelSession::where('status', 'processing')
            ->where('last_heartbeat_at', '<', $timeout)
            ->get();

        foreach ($sessions as $session) {
            $session->update([
                'status' => 'failed',
                'notes' => 'Model job dropped out without a reason'
            ]);
        }

        Log::info('Checked heartbeats and updated unresponsive model jobs.');

        return 0;
    }
}