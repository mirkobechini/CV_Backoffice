<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\FuelLog;
use App\Models\Group;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\FuelForecastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFuelForecastTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->withRole('admin')->create();
        $this->actingAs($this->user);
    }

    private function vehicleRefueled(array $daysAgo, ?int $groupId = null): Vehicle
    {
        $brand = Brand::firstOrCreate(['name' => 'Fiat']);
        $type = VehicleType::firstOrCreate(['name' => 'Ambulanza'], [
            'needs_oxygen_check' => true, 'first_inspection_months' => 48, 'regular_inspection_months' => 24,
        ]);
        $n = Vehicle::count();
        $v = Vehicle::create([
            'license_plate' => "AB12{$n}CD", 'internal_code' => "100{$n}", 'vehicle_type_id' => $type->id,
            'brand_id' => $brand->id, 'fuel_type' => 'diesel', 'immatricolation_date' => '2024-01-01',
            'car_model_id' => CarModel::firstOrCreate(['name' => 'Ducato', 'brand_id' => $brand->id])->id,
            'group_id' => $groupId ?? $this->user->activeGroup()->id,
        ]);
        foreach ($daysAgo as $d) {
            FuelLog::create([
                'vehicle_id' => $v->id, 'fuel_type' => 'diesel', 'log_date' => today()->subDays($d),
                'liters' => 40, 'cost_total' => 70,
            ]);
        }

        return $v;
    }

    private function forecast(): array
    {
        return app(FuelForecastService::class)->forecast();
    }

    public function test_half_tank_is_half_of_median_interval(): void
    {
        $v = $this->vehicleRefueled([60, 25, 15, 5]);

        $row = $this->forecast()['due']->sole();

        $this->assertSame($v->id, $row['vehicle']->id);
        $this->assertSame(10, $row['every']);
        $this->assertSame(0, $row['days_left']);
    }

    public function test_recently_refueled_vehicle_is_not_listed(): void
    {
        $this->vehicleRefueled([21, 11, 1]);

        $f = $this->forecast();
        $this->assertCount(0, $f['due']);
        $this->assertCount(0, $f['stale']);
    }

    public function test_single_refuel_uses_fleet_interval(): void
    {
        $this->vehicleRefueled([21, 11, 1]);
        $v = $this->vehicleRefueled([7]);

        $row = $this->forecast()['due']->sole();

        $this->assertSame($v->id, $row['vehicle']->id);
        $this->assertTrue($row['from_fleet']);
        $this->assertSame(10, $row['every']);
        $this->assertSame(-2, $row['days_left']);
    }

    public function test_single_refuel_without_fleet_data_uses_default(): void
    {
        $this->vehicleRefueled([7]);

        $row = $this->forecast()['due']->sole();

        $this->assertSame(14, $row['every']);
        $this->assertSame(0, $row['days_left']);
    }

    public function test_long_silent_and_never_refueled_are_listed_apart(): void
    {
        $old = $this->vehicleRefueled([74, 67, 60]);
        $never = $this->vehicleRefueled([]);

        $f = $this->forecast();

        $this->assertCount(0, $f['due']);
        $this->assertSame([$never->id, $old->id], $f['stale']->pluck('vehicle.id')->all());
    }

    public function test_other_group_is_excluded(): void
    {
        $other = Group::create(['name' => 'Altro', 'invite_code' => 'ZZZZ9999']);
        $this->vehicleRefueled([21, 14, 7], $other->id);

        $f = $this->forecast();
        $this->assertCount(0, $f['due']);
        $this->assertCount(0, $f['stale']);
    }

    public function test_dashboard_shows_card_and_refreshes_after_new_log(): void
    {
        $v = $this->vehicleRefueled([24, 14, 5]);

        $this->get(route('dashboard'))->assertOk()->assertSee('Rifornimenti previsti')->assertSee('Forse serve gasolio')->assertSee('Lavati nel mese')->assertSee('Da rifornire');

        FuelLog::create([
            'vehicle_id' => $v->id, 'fuel_type' => 'diesel', 'log_date' => today(),
            'liters' => 40, 'cost_total' => 70,
        ]);

        $this->get(route('dashboard'))->assertSee('Nessun mezzo da rifornire');
    }
}
