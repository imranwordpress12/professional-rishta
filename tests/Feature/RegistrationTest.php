<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Mail\RegistrationSubmittedMail;
use App\Models\Caste;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(City $city, Caste $caste, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayesha Khan',
            'email' => 'ayesha@example.test',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'cnic' => '35202-1234567-2',
            'whatsapp_number' => '+923001234567',
            'gender' => 'female',
            'father_name' => 'Tariq Khan',
            'mother_name' => 'Salma Khan',
            'date_of_birth' => '1998-05-15',
            'marital_status' => 'first_marriage',
            'sect' => 'Sunni',
            'caste_id' => $caste->id,
            'education' => 'BS Software Engineering',
            'job_business' => 'Software Engineer',
            'monthly_income_pkr' => 120000,
            'height' => "5'4\"",
            'complexion' => 'Fair',
            'city_id' => $city->id,
            'residential_address' => 'Private House 5, Lahore',
        ], $overrides);
    }

    public function test_user_can_register_receives_sequential_pr_number_and_confirmation_email(): void
    {
        Mail::fake();
        $city = City::factory()->create();
        $caste = Caste::factory()->create();

        $response = $this->post(route('register.store'), $this->validPayload($city, $caste));

        $response->assertRedirect(route('register.confirmation'));
        $response->assertSessionHas('registered_number', 'PR1');

        $user = User::query()->where('registration_number', 'PR1')->firstOrFail();
        $this->assertSame(AccountStatus::PendingApproval, $user->status);
        $this->assertGuest();

        Mail::assertSent(RegistrationSubmittedMail::class, fn (RegistrationSubmittedMail $mail) => $mail->hasTo('ayesha@example.test'));
    }

    public function test_duplicate_cnic_and_rejected_cnic_are_blocked_and_pr_number_not_reused(): void
    {
        Mail::fake();
        $city = City::factory()->create();
        $caste = Caste::factory()->create();

        $this->post(route('register.store'), $this->validPayload($city, $caste))->assertRedirect();

        $firstUser = User::query()->where('registration_number', 'PR1')->firstOrFail();
        $firstUser->update(['status' => AccountStatus::Rejected]);

        $dupResponse = $this->post(route('register.store'), $this->validPayload($city, $caste, [
            'email' => 'second@example.test',
            'cnic' => '3520212345672',
        ]));
        $dupResponse->assertSessionHasErrors([
            'cnic' => 'An account with this CNIC already exists. Please contact Admin.',
        ]);

        $secondResponse = $this->post(route('register.store'), $this->validPayload($city, $caste, [
            'email' => 'second@example.test',
            'cnic' => '35202-9999999-3',
        ]));
        $secondResponse->assertSessionHas('registered_number', 'PR2');
        $this->assertDatabaseHas('users', ['registration_number' => 'PR2']);
    }

    public function test_duplicate_email_missing_fields_and_underage_are_blocked(): void
    {
        $city = City::factory()->create();
        $caste = Caste::factory()->create();

        $this->post(route('register.store'), [])->assertSessionHasErrors(['name', 'email', 'cnic', 'whatsapp_number']);

        $this->post(route('register.store'), $this->validPayload($city, $caste, [
            'date_of_birth' => now('Asia/Karachi')->subYears(17)->toDateString(),
        ]))->assertSessionHasErrors(['date_of_birth']);

        $this->post(route('register.store'), $this->validPayload($city, $caste))->assertRedirect();

        $this->post(route('register.store'), $this->validPayload($city, $caste, [
            'cnic' => '35202-7654321-9',
        ]))->assertSessionHasErrors(['email']);
    }
}
