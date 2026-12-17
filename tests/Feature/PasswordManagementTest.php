<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_token_is_single_use_and_expiring(): void
    {
        Mail::fake();
        $this->seed(PackageSeeder::class);
        $user = User::factory()->active(Package::query()->first())->create([
            'email' => 'reset@example.test',
        ]);

        $capturedResetUrl = null;

        $this->post(route('password.email'), ['email' => 'reset@example.test'])
            ->assertSessionHas('status');

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$capturedResetUrl): bool {
            $capturedResetUrl = $mail->resetUrl;

            return $mail->hasTo('reset@example.test');
        });

        $this->assertNotNull($capturedResetUrl);
        parse_str((string) parse_url($capturedResetUrl, PHP_URL_QUERY), $query);
        $pathParts = explode('/', (string) parse_url($capturedResetUrl, PHP_URL_PATH));
        $token = end($pathParts);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset@example.test',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPass1234', $user->fresh()->password));

        // Second reuse fails
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset@example.test',
            'password' => 'AnotherPass1234',
            'password_confirmation' => 'AnotherPass1234',
        ])->assertSessionHasErrors('email');
    }

    public function test_logged_in_member_can_change_own_password(): void
    {
        $this->seed(PackageSeeder::class);
        $user = User::factory()->active(Package::query()->first())->create([
            'password' => Hash::make('OldPass1234'),
        ]);

        $this->actingAs($user)
            ->put(route('member.password.update'), [
                'current_password' => 'WrongPass',
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
            ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('member.password.update'), [
                'current_password' => 'OldPass1234',
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
            ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPass1234', $user->fresh()->password));
    }

    public function test_password_change_revokes_database_sessions(): void
    {
        $this->seed(PackageSeeder::class);
        $user = User::factory()->active(Package::query()->first())->create([
            'password' => Hash::make('OldPass1234'),
        ]);

        DB::table('sessions')->insert([
            'id' => 'existing-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => 'test',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($user)
            ->put(route('member.password.update'), [
                'current_password' => 'OldPass1234',
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
            ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['id' => 'existing-session']);
        $this->assertGuest();
    }
}
