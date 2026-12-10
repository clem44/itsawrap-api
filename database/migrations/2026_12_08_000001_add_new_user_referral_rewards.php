<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referral_programs', function (Blueprint $table) {
            $table->foreignId('new_user_reward_category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->foreignId('new_user_reward_item_id')->nullable()->constrained('items')->restrictOnDelete();
            $table->unsignedInteger('new_user_reward_quantity')->default(1);
        });

        Schema::create('referral_welcome_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_referral_id')->unique()->constrained('user_referrals')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referral_program_id')->constrained('referral_programs')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('redeemed_quantity')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_welcome_rewards');
        Schema::table('referral_programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('new_user_reward_category_id');
            $table->dropConstrainedForeignId('new_user_reward_item_id');
            $table->dropColumn('new_user_reward_quantity');
        });
    }
};
