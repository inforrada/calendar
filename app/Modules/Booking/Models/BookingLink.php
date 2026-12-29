<?php

declare(strict_types=1);

namespace App\Modules\Booking\Models;

use App\Core\Enums\AttributionStrategyEnum;
use App\Core\Traits\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ulid',
    'slug',
    'title',
    'description',
    'duration_minutes',
    'buffer_before_minutes',
    'buffer_after_minutes',
    'min_notice_minutes',
    'max_days_ahead',
    'attribution_strategy',
    'last_assigned_user_id',
    'custom_fields',
    'is_active',
    'created_by',
])]
class BookingLink extends Model
{
    use HasPublicUlid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'buffer_before_minutes' => 'integer',
            'buffer_after_minutes' => 'integer',
            'min_notice_minutes' => 'integer',
            'max_days_ahead' => 'integer',
            'attribution_strategy' => AttributionStrategyEnum::class,
            'last_assigned_user_id' => 'integer',
            'custom_fields' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'booking_link_user')
            ->withPivot(['weight', 'position', 'is_active'])
            ->withTimestamps()
            ->orderByPivot('position')
            ->orderBy('users.id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function activeAssignedUsers(): BelongsToMany
    {
        return $this->assignedUsers()
            ->wherePivot('is_active', true)
            ->where('users.is_active', true);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}

