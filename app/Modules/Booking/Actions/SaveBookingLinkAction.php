<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Models\User;
use App\Modules\Booking\Models\BookingLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SaveBookingLinkAction
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{user_id: int, weight?: int, position?: int, is_active?: bool}>  $assignedUsers
     */
    public function execute(User $actor, array $attributes, array $assignedUsers = [], ?BookingLink $bookingLink = null): BookingLink
    {
        return DB::transaction(static function () use ($actor, $attributes, $assignedUsers, $bookingLink): BookingLink {
            $payload = [
                'slug' => Str::slug((string) ($attributes['slug'] ?? $attributes['title'])),
                'title' => (string) $attributes['title'],
                'description' => $attributes['description'] ?? null,
                'duration_minutes' => (int) ($attributes['duration_minutes'] ?? 30),
                'buffer_before_minutes' => (int) ($attributes['buffer_before_minutes'] ?? 0),
                'buffer_after_minutes' => (int) ($attributes['buffer_after_minutes'] ?? 0),
                'min_notice_minutes' => (int) ($attributes['min_notice_minutes'] ?? 60),
                'max_days_ahead' => (int) ($attributes['max_days_ahead'] ?? 30),
                'attribution_strategy' => (string) ($attributes['attribution_strategy'] ?? 'fixed'),
                'custom_fields' => $attributes['custom_fields'] ?? [],
                'is_active' => (bool) ($attributes['is_active'] ?? true),
            ];

            if ($bookingLink === null) {
                $payload['created_by'] = $actor->id;
                $bookingLink = BookingLink::query()->create($payload);
            } else {
                $bookingLink->update($payload);
            }

            if ($assignedUsers !== []) {
                $syncData = [];
                foreach ($assignedUsers as $index => $entry) {
                    $syncData[(int) $entry['user_id']] = [
                        'weight' => max(1, (int) ($entry['weight'] ?? 1)),
                        'position' => (int) ($entry['position'] ?? $index),
                        'is_active' => (bool) ($entry['is_active'] ?? true),
                    ];
                }
                $bookingLink->assignedUsers()->sync($syncData);
            }

            return $bookingLink->load('assignedUsers');
        });
    }
}

