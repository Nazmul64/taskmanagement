<?php

namespace App\Console\Commands;

use App\Modules\Subscription\Services\SubscriptionEngineService;
use Illuminate\Console\Command;

class ProcessSubscriptionExpirations extends Command
{
    protected $signature = 'subscriptions:process-expirations {--days=3 : Days before expiration to notify}';

    protected $description = 'Expire elapsed subscriptions and send pre-expiration notifications';

    public function handle(SubscriptionEngineService $engine): int
    {
        $expired = $engine->expireElapsedSubscriptions();
        $notified = $engine->sendExpiringSoonNotifications((int) $this->option('days'));

        $this->info("Expired {$expired} subscriptions and sent {$notified} expiring-soon notifications.");

        return self::SUCCESS;
    }
}
