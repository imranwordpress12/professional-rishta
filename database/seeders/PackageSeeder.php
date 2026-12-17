<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Seed the four fixed V1 packages (RULES.md §8.1).
     * Placeholder PKR price and numeric daily limits remain 0 until configured by Admin.
     */
    public function run(): void
    {
        $packages = [
            [
                'slug' => 'basic',
                'name' => 'Basic',
                'description' => 'Basic membership package (update description and quotas in Admin Panel).',
                'features' => ['Verified Member Access'],
                'price_pkr' => 0.00,
                'daily_profile_view_limit' => 0,
                'daily_request_limit' => 0,
                'display_order' => 1,
            ],
            [
                'slug' => 'royal',
                'name' => 'Royal',
                'description' => 'Royal membership package (update description and quotas in Admin Panel).',
                'features' => ['Verified Member Access'],
                'price_pkr' => 0.00,
                'daily_profile_view_limit' => 0,
                'daily_request_limit' => 0,
                'display_order' => 2,
            ],
            [
                'slug' => 'premium',
                'name' => 'Premium',
                'description' => 'Premium membership package (update description and quotas in Admin Panel).',
                'features' => ['Verified Member Access'],
                'price_pkr' => 0.00,
                'daily_profile_view_limit' => 0,
                'daily_request_limit' => 0,
                'display_order' => 3,
            ],
            [
                'slug' => 'personalized',
                'name' => 'Personalized',
                'description' => 'Personalized membership package (update description and quotas in Admin Panel).',
                'features' => ['Verified Member Access'],
                'price_pkr' => 0.00,
                'daily_profile_view_limit' => 0,
                'daily_request_limit' => 0,
                'display_order' => 4,
            ],
        ];

        foreach ($packages as $data) {
            Package::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'features' => $data['features'],
                    'price_pkr' => $data['price_pkr'],
                    'daily_profile_view_limit' => $data['daily_profile_view_limit'],
                    'daily_request_limit' => $data['daily_request_limit'],
                    'display_order' => $data['display_order'],
                ]
            );
        }
    }
}
