<?php

namespace App\Console\Commands;

use App\Services\Operations\SupportAndNotificationService;
use Illuminate\Console\Command;

class DispatchNotifications extends Command
{
    protected $signature = 'notifications:dispatch {--limit=25 : Maximum queued notifications to process per run}';

    protected $description = 'Dispatch due transactional notifications in bounded batches';

    public function handle(SupportAndNotificationService $notifications): int
    {
        $limit = max(1, min(100, (int) $this->option('limit')));
        $result = $notifications->dispatchPending($limit);
        $this->line(sprintf('Dispatched %d notifications (%d failed).', $result['sent'], $result['failed']));

        return self::SUCCESS;
    }
}
