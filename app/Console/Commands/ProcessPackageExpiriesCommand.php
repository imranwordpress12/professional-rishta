<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ProcessPackageExpiriesCommand extends Command
{
    protected $signature = 'subscriptions:process-expiries';

    protected $description = 'Expire ended subscriptions at 12:00 AM PKT and send 3-day/expiry-day reminder emails.';

    public function handle(SubscriptionService $subscriptionService): int
    {
        $result = $subscriptionService->processExpiriesAndReminders();

        $this->info("Processed expiries: {$result['expired_count']} expired, {$result['reminder_count']} 3-day reminders sent.");

        return self::SUCCESS;
    }
}
