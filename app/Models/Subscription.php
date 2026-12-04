<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'plan',
        'started_at',
        'ends_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Subscription $subscription) {
            if ($subscription->organization_id === null && $subscription->user_id) {
                $subscription->organization_id = User::where('id', $subscription->user_id)->value('organization_id');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected function casts(): array
    {
        return [
            'plan' => SubscriptionPlan::class,
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->orderBy('created_at', 'desc');
    }

    public function isPremiumActive(): bool
    {
        return $this->plan === SubscriptionPlan::PREMIUM
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }
}
