<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class CustomerDetailsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_copies_legacy_details_to_the_linked_customer_before_dropping_the_table(): void
    {
        $user = $this->customerUser('alex');
        $customer = Customer::query()->create([
            'user_id' => $user->id,
            'name' => 'Alex Carter',
            'firstname' => 'Alex',
            'lastname' => 'Carter',
            'phone' => '555-0100',
            'source' => 'web-customer',
        ]);
        $this->legacyDetailsTable();
        DB::table('user_details')->insert([
            'user_id' => $user->id,
            'firstname' => 'Alex',
            'lastname' => 'Carter',
            'phone' => '555-0100',
            'address' => 'Main Road',
            'city' => 'The Valley',
            'latitude' => 18.2208,
            'longitude' => -63.0686,
            'country' => 'Anguilla',
        ]);

        $this->migration()->up();

        $this->assertFalse(Schema::hasTable('user_details'));
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'user_id' => $user->id,
            'phone' => '555-0100',
            'address' => 'Main Road',
            'city' => 'The Valley',
            'latitude' => 18.2208,
            'longitude' => -63.0686,
            'country' => 'Anguilla',
        ]);
        $this->assertNull($customer->fresh()->dob);
    }

    public function test_it_creates_a_missing_customer_for_a_customer_account(): void
    {
        $user = $this->customerUser('maya');
        $this->legacyDetailsTable();
        DB::table('user_details')->insert([
            'user_id' => $user->id,
            'phone' => '555-0123',
            'gender' => 'female',
        ]);

        $this->migration()->up();

        $this->assertFalse(Schema::hasTable('user_details'));
        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'name' => 'Alex Carter',
            'phone' => '555-0123',
            'gender' => 'female',
            'source' => 'web-customer',
        ]);
    }

    public function test_it_keeps_legacy_data_when_a_customer_field_conflicts(): void
    {
        $user = $this->customerUser('jordan');
        Customer::query()->create([
            'user_id' => $user->id,
            'name' => 'Alex Carter',
            'phone' => 'current-phone',
        ]);
        $this->legacyDetailsTable();
        DB::table('user_details')->insert([
            'user_id' => $user->id,
            'phone' => 'legacy-phone',
        ]);

        try {
            $this->migration()->up();
            $this->fail('Expected the migration to stop on conflicting data.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('conflicts', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasTable('user_details'));
        $this->assertDatabaseHas('user_details', ['user_id' => $user->id, 'phone' => 'legacy-phone']);
    }

    private function customerUser(string $username): User
    {
        return User::query()->create([
            'firstname' => 'Alex',
            'lastname' => 'Carter',
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => 'password123',
            'role_id' => Role::CUSTOMER_ID,
        ]);
    }

    private function legacyDetailsTable(): void
    {
        Schema::create('user_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('gender')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip_code')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('country')->nullable();
            $table->timestamps();
        });
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_12_000001_move_user_details_to_customers.php');
    }
}
