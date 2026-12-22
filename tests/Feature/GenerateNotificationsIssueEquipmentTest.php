<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Issue;
use App\Models\MaintenanceRecord;
use App\Models\Notification;
use App\Models\NotificationSetting;
use App\Models\Provider;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithNotificationFixtures;
use Tests\TestCase;

class GenerateNotificationsIssueEquipmentTest extends TestCase
{
    use InteractsWithNotificationFixtures;
    use RefreshDatabase;

    public function test_generates_notification_for_open_issue(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        Issue::create([
            'vehicle_id' => $vehicle->id,
            'description' => 'Motore non parte',
            'status' => 'open',
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_ISSUE,
            'is_read' => false,
        ]);
    }

    public function test_respects_per_user_notify_toggle(): void
    {
        // Un utente che ha disattivato le notifiche sui guasti non deve
        // riceverne, anche se il guasto esiste ed è aperto.
        $admin = $this->admin();
        NotificationSetting::create(['user_id' => $admin->id, 'key' => 'notify_on_issue', 'value' => '0']);

        $vehicle = $this->vehicle();
        Issue::create([
            'vehicle_id' => $vehicle->id,
            'description' => 'Motore non parte',
            'status' => 'open',
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_generates_notification_for_expiring_equipment(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        $type = EquipmentType::create(['name' => 'Estintore']);
        Equipment::create([
            'vehicle_id' => $vehicle->id,
            'equipment_type_id' => $type->id,
            'name' => 'Estintore 5kg',
            'expiration_date' => Carbon::today()->addDays(3),
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_EQUIPMENT,
            'is_read' => false,
        ]);
    }

    public function test_generates_notification_for_expiring_collaudo(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        $type = EquipmentType::create([
            'name' => 'Estintore',
            'category' => EquipmentType::CATEGORY_FIRE_EXTINGUISHER,
        ]);
        Equipment::create([
            'vehicle_id' => $vehicle->id,
            'equipment_type_id' => $type->id,
            'name' => 'Estintore 5kg',
            'next_collaudo_date' => Carbon::today()->addDays(3),
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseHas('notifications', [
            'title' => 'Collaudo in scadenza: Estintore 5kg',
            'is_read' => false,
        ]);
    }

    public function test_does_not_duplicate_collaudo_notification(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        $type = EquipmentType::create([
            'name' => 'Estintore',
            'category' => EquipmentType::CATEGORY_FIRE_EXTINGUISHER,
        ]);
        Equipment::create([
            'vehicle_id' => $vehicle->id,
            'equipment_type_id' => $type->id,
            'name' => 'Estintore 5kg',
            'next_collaudo_date' => Carbon::today()->addDays(3),
        ]);

        $this->artisan('app:generate-notifications');
        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_generates_notification_for_upcoming_maintenance_appointment(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        $provider = Provider::create(['name' => 'Officina Rossi', 'type' => 'Meccanico']);
        MaintenanceRecord::create([
            'vehicle_id' => $vehicle->id,
            'provider_id' => $provider->id,
            'appointment_date' => Carbon::today()->addDays(2),
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_MAINTENANCE,
            'is_read' => false,
        ]);
    }
}
