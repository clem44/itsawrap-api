<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_login_with_username_or_email_and_receive_a_token(): void
    {
        $staff = $this->staff();

        $this->postJson('/api/login', [
            'username' => $staff->username,
            'password' => 'correct-password',
            'device_name' => 'Staff Mobile App',
        ])->assertOk()->assertJsonPath('user.id', $staff->id)->assertJsonStructure(['token']);

        $this->postJson('/api/login', [
            'email' => $staff->email,
            'password' => 'correct-password',
            'device_name' => 'Staff Mobile App',
        ])->assertOk()->assertJsonPath('user.id', $staff->id)->assertJsonStructure(['token']);

        $this->postJson('/api/login', [
            'username' => $staff->email,
            'password' => 'correct-password',
            'device_name' => 'Staff Mobile App',
        ])->assertOk()->assertJsonPath('user.id', $staff->id)->assertJsonStructure(['token']);

        $this->assertDatabaseCount('personal_access_tokens', 3);
        $this->assertNotNull($staff->fresh()->last_login);
    }

    public function test_login_rejects_missing_or_conflicting_identifiers_and_bad_credentials(): void
    {
        $staff = $this->staff();

        $this->postJson('/api/login', [
            'password' => 'correct-password',
            'device_name' => 'Staff Mobile App',
        ])->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);

        $this->postJson('/api/login', [
            'username' => $staff->username,
            'email' => $staff->email,
            'password' => 'correct-password',
            'device_name' => 'Staff Mobile App',
        ])->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);

        $this->postJson('/api/login', [
            'email' => $staff->email,
            'password' => 'wrong-password',
            'device_name' => 'Staff Mobile App',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/login', [
            'email' => 'unknown@example.com',
            'password' => 'correct-password',
            'device_name' => 'Staff Mobile App',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    private function staff(): User
    {
        return User::query()->create([
            'firstname' => 'Sam',
            'lastname' => 'Staff',
            'username' => 'sam-staff',
            'email' => 'sam@example.com',
            'password' => 'correct-password',
            'role_id' => Role::STAFF_ID,
        ]);
    }
}
