<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Models\GoogleAccount;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('allows admin and manager to manage booking links while forbidding comercial from creating them', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $payload = [
        'title' => 'Demo Producto Enterprise',
        'slug' => 'demo-enterprise',
        'duration_minutes' => 45,
        'attribution_strategy' => 'round_robin',
        'assigned_users' => [
            ['user_id' => $comercial->id, 'weight' => 2, 'position' => 0],
        ],
    ];

    $this->actingAs($comercial)
        ->post(route('booking-links.store'), $payload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('booking-links.store'), $payload)
        ->assertRedirect(route('booking-links.index'));

    $link = BookingLink::query()->where('slug', 'demo-enterprise')->first();

    expect($link)->not->toBeNull()
        ->and($link->duration_minutes)->toBe(45)
        ->and($link->assignedUsers()->count())->toBe(1);
});

it('encrypts Google OAuth access_token and refresh_token at rest in the database', function (): void {
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $account = GoogleAccount::query()->create([
        'user_id' => $comercial->id,
        'google_email' => 'ventas@empresa.com',
        'calendar_id' => 'primary',
        'access_token' => 'ya29.super-secret-access-token',
        'refresh_token' => '1//super-secret-refresh-token',
        'is_active' => true,
    ]);

    $rawRow = DB::table('google_accounts')->where('id', $account->id)->first();

    expect($rawRow->access_token)->not->toBe('ya29.super-secret-access-token')
        ->and($rawRow->refresh_token)->not->toBe('1//super-secret-refresh-token')
        ->and($account->refresh()->access_token)->toBe('ya29.super-secret-access-token')
        ->and($account->refresh()->refresh_token)->toBe('1//super-secret-refresh-token');
});

it('handles Google Calendar webhook notifications for registered channels', function (): void {
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    GoogleAccount::query()->create([
        'user_id' => $comercial->id,
        'google_email' => 'ventas@empresa.com',
        'calendar_id' => 'primary',
        'access_token' => 'token-123',
        'webhook_channel_id' => 'channel-uuid-001',
        'webhook_resource_id' => 'resource-xyz',
        'is_active' => true,
    ]);

    $this->post('/webhooks/google-calendar', [], [
        'X-Goog-Channel-ID' => 'channel-uuid-001',
        'X-Goog-Resource-ID' => 'resource-xyz',
        'X-Goog-Resource-State' => 'exists',
    ])->assertNoContent();

    $this->post('/webhooks/google-calendar', [], [
        'X-Goog-Channel-ID' => 'unknown-channel',
    ])->assertNotFound();
});

