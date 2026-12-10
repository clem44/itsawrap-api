<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralWelcomeReward extends Model
{
    protected $fillable = [
        'user_referral_id', 'user_id', 'referral_program_id', 'category_id', 'item_id',
        'quantity', 'redeemed_quantity', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'redeemed_quantity' => 'integer',
            'revoked_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function referralProgram(): BelongsTo
    {
        return $this->belongsTo(ReferralProgram::class);
    }
}
