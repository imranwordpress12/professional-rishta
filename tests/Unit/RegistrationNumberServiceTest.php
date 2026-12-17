<?php

namespace Tests\Unit;

use App\Services\RegistrationNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allocates_sequential_pr_numbers_without_gaps(): void
    {
        $service = app(RegistrationNumberService::class);

        $this->assertSame('PR1', $service->allocate());
        $this->assertSame('PR2', $service->allocate());
        $this->assertSame('PR3', $service->allocate());
    }
}
