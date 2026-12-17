<?php

namespace Tests\Feature;

use App\Models\Caste;
use App\Models\City;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityAndCasteCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_cities_and_castes_and_in_use_delete_is_blocked(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $city = City::factory()->create(['name' => 'Test City']);
        $caste = Caste::factory()->create(['name' => 'Test Caste']);
        UserProfile::factory()->for($member)->create([
            'city_id' => $city->id,
            'caste_id' => $caste->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.cities.store'), ['name' => 'New City', 'is_active' => 1])
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->post(route('admin.castes.store'), ['name' => 'New Caste', 'is_active' => 1])
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->delete(route('admin.cities.destroy', $city))
            ->assertSessionHasErrors('city');

        $this->actingAs($admin)
            ->delete(route('admin.castes.destroy', $caste))
            ->assertSessionHasErrors('caste');

        $unusedCity = City::query()->where('name', 'New City')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.cities.destroy', $unusedCity))
            ->assertSessionHas('status');
    }
}
