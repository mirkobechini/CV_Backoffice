<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Tire;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithNotificationFixtures;
use Tests\TestCase;

class GenerateNotificationsTireSeasonTest extends TestCase
{
    use InteractsWithNotificationFixtures;
    use RefreshDatabase;

    public function test_generates_notification_for_vehicle_pending_seasonal_tire_change(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01'));

        $this->admin();
        $vehicle = $this->vehicle();
        Tire::create([
            'vehicle_id' => $vehicle->id,
            'season' => Tire::SEASON_SUMMER,
            'position' => Tire::POSITION_FRONT_LEFT,
            'status' => Tire::STATUS_MOUNTED,
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_TIRE_SEASON,
            'is_read' => false,
        ]);
    }

    public function test_does_not_notify_vehicle_already_on_the_right_season(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01'));

        $this->admin();
        $vehicle = $this->vehicle();
        Tire::create([
            'vehicle_id' => $vehicle->id,
            'season' => Tire::SEASON_WINTER,
            'position' => Tire::POSITION_FRONT_LEFT,
            'status' => Tire::STATUS_MOUNTED,
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_does_not_duplicate_tire_season_notification(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01'));

        $this->admin();
        $vehicle = $this->vehicle();
        Tire::create([
            'vehicle_id' => $vehicle->id,
            'season' => Tire::SEASON_SUMMER,
            'position' => Tire::POSITION_FRONT_LEFT,
            'status' => Tire::STATUS_MOUNTED,
        ]);

        $this->artisan('app:generate-notifications');
        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 1);
    }
}
