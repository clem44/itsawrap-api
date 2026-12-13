<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DETAIL_FIELDS = [
        'firstname', 'lastname', 'phone', 'gender', 'address', 'city',
        'state', 'zip_code', 'latitude', 'longitude', 'country', 'dob',
    ];

    public function up(): void
    {
        if (Schema::hasTable('user_details')) {
            $this->checkLegacySchema();
            $this->checkLegacyLinks();
        }

        $this->addCustomerColumns();

        if (! Schema::hasTable('user_details')) {
            return;
        }

        // MySQL commits schema changes separately from row writes. The copy is
        // safe to retry if a deployment stops after adding the columns.
        DB::table('user_details')->orderBy('id')->chunkById(100, function ($details): void {
            foreach ($details as $detail) {
                $user = DB::table('users')->where('id', $detail->user_id)->first();
                $customer = DB::table('customers')->where('user_id', $detail->user_id)->first();

                if ($customer === null) {
                    if ((int) $user->role_id !== 3) {
                        throw new RuntimeException("User detail {$detail->id} belongs to a non-customer user without a customer record.");
                    }

                    $firstname = $detail->firstname ?? $user->firstname;
                    $lastname = $detail->lastname ?? $user->lastname;
                    $customerId = DB::table('customers')->insertGetId([
                        'user_id' => $user->id,
                        'name' => trim($firstname.' '.$lastname),
                        'firstname' => $firstname,
                        'lastname' => $lastname,
                        'email' => $user->email,
                        'source' => 'web-customer',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $customer = DB::table('customers')->where('id', $customerId)->first();
                }

                $updates = [];
                foreach (self::DETAIL_FIELDS as $field) {
                    $legacyValue = $detail->{$field} ?? null;
                    $customerValue = $customer->{$field} ?? null;

                    if ($legacyValue === null) {
                        continue;
                    }

                    if ($customerValue !== null && ! $this->sameValue($field, $customerValue, $legacyValue)) {
                        throw new RuntimeException("User detail {$detail->id} conflicts with customer {$customer->id} on {$field}; resolve before migrating.");
                    }

                    if ($customerValue === null) {
                        $updates[$field] = $legacyValue;
                    }
                }

                if ($updates !== []) {
                    DB::table('customers')->where('id', $customer->id)->update($updates + ['updated_at' => now()]);
                }
            }
        });

        $this->verifyCopiedDetails();
        Schema::drop('user_details');
    }

    public function down(): void
    {
        throw new RuntimeException('This data migration cannot be reversed exactly. Restore a database backup to recover user_details.');
    }

    private function checkLegacySchema(): void
    {
        $columns = Schema::getColumnListing('user_details');
        $expected = [...self::DETAIL_FIELDS, 'id', 'user_id', 'created_at', 'updated_at'];
        $unknown = array_diff($columns, $expected);

        if (! in_array('id', $columns, true) || ! in_array('user_id', $columns, true) || $unknown !== []) {
            throw new RuntimeException('Unexpected user_details schema; inspect these columns before dropping the table: '.implode(', ', $unknown));
        }
    }

    private function checkLegacyLinks(): void
    {
        foreach (DB::table('user_details')->orderBy('id')->cursor() as $detail) {
            $user = DB::table('users')->where('id', $detail->user_id)->first();
            $customerCount = DB::table('customers')->where('user_id', $detail->user_id)->count();

            if ($user === null || $customerCount > 1 || ($customerCount === 0 && (int) $user->role_id !== 3)) {
                throw new RuntimeException("User detail {$detail->id} has no unambiguous customer destination.");
            }

            if ($customerCount === 1) {
                $customer = DB::table('customers')->where('user_id', $detail->user_id)->first();
                foreach (['firstname', 'lastname', 'phone'] as $field) {
                    $legacyValue = $detail->{$field} ?? null;
                    $customerValue = $customer->{$field};
                    if ($legacyValue !== null && $customerValue !== null && ! $this->sameValue($field, $customerValue, $legacyValue)) {
                        throw new RuntimeException("User detail {$detail->id} conflicts with customer {$customer->id} on {$field}; resolve before migrating.");
                    }
                }
            }
        }
    }

    private function addCustomerColumns(): void
    {
        $missing = array_fill_keys(array_filter(
            ['gender', 'address', 'city', 'state', 'zip_code', 'latitude', 'longitude', 'country', 'dob'],
            fn (string $field): bool => ! Schema::hasColumn('customers', $field)
        ), true);

        if ($missing === []) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) use ($missing): void {
            foreach (['gender', 'address', 'city', 'state', 'zip_code', 'country'] as $field) {
                if (isset($missing[$field])) {
                    $table->string($field)->nullable();
                }
            }

            foreach (['latitude', 'longitude'] as $field) {
                if (isset($missing[$field])) {
                    $table->decimal($field, 10, 7)->nullable();
                }
            }

            if (isset($missing['dob'])) {
                $table->date('dob')->nullable();
            }
        });
    }

    private function verifyCopiedDetails(): void
    {
        foreach (DB::table('user_details')->orderBy('id')->cursor() as $detail) {
            $customer = DB::table('customers')->where('user_id', $detail->user_id)->first();

            if ($customer === null) {
                throw new RuntimeException("User detail {$detail->id} was not copied to a customer.");
            }

            foreach (self::DETAIL_FIELDS as $field) {
                $legacyValue = $detail->{$field} ?? null;
                if ($legacyValue !== null && ! $this->sameValue($field, $customer->{$field}, $legacyValue)) {
                    throw new RuntimeException("User detail {$detail->id} failed verification on {$field}.");
                }
            }
        }
    }

    private function sameValue(string $field, mixed $customerValue, mixed $legacyValue): bool
    {
        if ($customerValue === null || $legacyValue === null) {
            return $customerValue === $legacyValue;
        }

        if (in_array($field, ['latitude', 'longitude'], true)) {
            return round((float) $customerValue, 7) === round((float) $legacyValue, 7);
        }

        return (string) $customerValue === (string) $legacyValue;
    }
};
