<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserRoleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_list_users_by_role_code_without_changing_user_detail_routes(): void
    {
        $staff = $this->user(Role::STAFF_ID, 'staff');
        $firstDriver = $this->user(Role::DRIVER_ID, 'a-driver');
        $secondDriver = $this->user(Role::DRIVER_ID, 'b-driver');
        $this->user(Role::CUSTOMER_ID, 'customer');

        Sanctum::actingAs($staff);
        $this->getJson('/api/users/driver')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $firstDriver->id)
            ->assertJsonPath('1.id', $secondDriver->id)
            ->assertJsonMissingPath('0.password');

        $this->getJson('/api/users/staff')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $staff->id);
        $this->getJson('/api/users/unknown-role')->assertNotFound();
        $this->getJson('/api/users/'.$firstDriver->id)
            ->assertOk()->assertJsonPath('id', $firstDriver->id);
        $this->getJson('/api/users/username-exists?username=a-driver')
            ->assertOk()->assertJsonPath('exists', true);
    }

    public function test_role_lookup_requires_a_staff_token(): void
    {
        $this->getJson('/api/users/driver')->assertUnauthorized();

        Sanctum::actingAs($this->user(Role::DRIVER_ID, 'driver'));
        $this->getJson('/api/users/driver')->assertForbidden();

        Sanctum::actingAs($this->user(Role::CUSTOMER_ID, 'customer'));
        $this->getJson('/api/users/driver')->assertForbidden();

        Sanctum::actingAs($this->user(Role::ADMIN_ID, 'admin'));
        $this->getJson('/api/users/driver')->assertOk()->assertJsonCount(1);
    }

    private function user(int $roleId, string $username): User
    {
        return User::query()->create([
            'firstname' => $username,
            'lastname' => 'Test',
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => 'password',
            'role_id' => $roleId,
        ]);
    }
}
