<?php

namespace Tests\Unit;

use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAgeCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_age_in_pkt_and_hides_dob_and_address_from_array(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 12, 0, 0, 'Asia/Karachi'));

        $profile = UserProfile::factory()->create([
            'date_of_birth' => '1996-12-10',
            'residential_address' => 'Secret House 99, Block Z',
        ]);

        $this->assertSame(29, $profile->age);

        Carbon::setTestNow(Carbon::create(2026, 12, 10, 0, 5, 0, 'Asia/Karachi'));
        $this->assertSame(30, $profile->fresh()->age);

        $serialized = $profile->toArray();
        $this->assertArrayNotHasKey('date_of_birth', $serialized);
        $this->assertArrayNotHasKey('residential_address', $serialized);

        Carbon::setTestNow();
    }
}
