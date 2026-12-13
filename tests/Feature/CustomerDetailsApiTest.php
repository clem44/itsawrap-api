<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerDetailsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_read_and_update_extended_customer_details(): void
    {
        $staff = User::query()->create([
            'firstname' => 'Staff',
            'lastname' => 'Member',
            'username' => 'staff-details',
            'password' => 'password123',
            'role_id' => Role::STAFF_ID,
        ]);
        Sanctum::actingAs($staff);

        $created = $this->postJson('/api/customers', [
            'name' => 'POS Customer',
            'address' => 'Main Road',
            'city' => 'The Valley',
            'latitude' => 18.2208,
            'longitude' => -63.0686,
            'dob' => '1990-01-02',
        ])->assertCreated()
            ->assertJsonPath('city', 'The Valley');

        $id = $created->json('id');
        $this->assertDatabaseHas('customers', ['id' => $id, 'user_id' => null, 'address' => 'Main Road']);

        $this->putJson("/api/customers/{$id}", [
            'city' => 'Sandy Ground',
            'zip_code' => 'AI-2640',
        ])->assertOk()
            ->assertJsonPath('city', 'Sandy Ground');

        $this->getJson("/api/customers/{$id}")
            ->assertOk()
            ->assertJsonPath('zip_code', 'AI-2640');
    }
}
