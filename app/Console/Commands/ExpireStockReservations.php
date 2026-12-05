<?php

namespace App\Console\Commands;

use App\Services\InventoryService;
use Illuminate\Console\Command;

class ExpireStockReservations extends Command
{
    protected $signature = 'inventory:expire {--limit=100 : Maximum reservations examined per run}';

    protected $description = 'Release stock held by expired reservations';

    public function handle(InventoryService $inventory): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($limit === false) {
            $this->error('Limit must be an integer between 1 and 500.');

            return self::INVALID;
        }

        $this->info('Expired '.$inventory->expire($limit).' stock reservations.');

        return self::SUCCESS;
    }
}
