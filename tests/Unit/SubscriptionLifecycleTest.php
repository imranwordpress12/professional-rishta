<?php

namespace Tests\Unit;

use App\Services\SubscriptionService;
use Carbon\Carbon;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    public function test_calendar_month_expiry_handles_month_end(): void
    {
        $service = app(SubscriptionService::class);

        $this->assertSame(
            '2026-02-28',
            $service->calculateExpiryDate(Carbon::create(2026, 1, 31, 0, 0, 0, 'Asia/Karachi'))->toDateString()
        );
        $this->assertSame(
            '2028-02-29',
            $service->calculateExpiryDate(Carbon::create(2028, 1, 31, 0, 0, 0, 'Asia/Karachi'))->toDateString()
        );
    }
}
