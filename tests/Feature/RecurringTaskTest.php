<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Group;
use App\Models\MileageLog;
use App\Models\RecurringTaskCheck;
use App\Models\RecurringTaskSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\RecurringTaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringTaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-05-20');
        $this->user = User::factory()->withRole('admin')->create();
        $this->group = $this->user->activeGroup();
        $this->actingAs($this->user);
    }

    private function vehicle(string $code, bool $oxygen = false, ?int $groupId = null): Vehicle
    {
        $brand = Brand::firstOrCreate(['name' => 'Fiat']);
        $type = VehicleType::firstOrCreate(['name' => $oxygen ? 'Ambulanza' : 'Auto'], [
            'needs_oxygen_check' => $oxygen, 'first_inspection_months' => 48, 'regular_inspection_months' => 24,
        ]);

        return Vehicle::create([
            'license_plate' => "AB{$code}CD", 'internal_code' => $code, 'vehicle_type_id' => $type->id,
            'brand_id' => $brand->id, 'fuel_type' => 'diesel', 'immatricolation_date' => '2024-01-01',
            'car_model_id' => CarModel::firstOrCreate(['name' => 'Ducato', 'brand_id' => $brand->id])->id,
            'group_id' => $groupId ?? $this->group->id,
        ]);
    }

    private function enable(string $key, string $period = 'monthly', ?int $due = null): RecurringTaskSetting
    {
        return RecurringTaskSetting::create([
            'group_id' => $this->group->id, 'task_key' => $key, 'enabled' => true, 'period' => $period, 'due_days' => $due,
        ]);
    }

    public function test_all_tasks_are_disabled_by_default(): void
    {
        $this->assertCount(0, app(RecurringTaskService::class)->enabled($this->group));
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Rileva i km dei mezzi</div>', false);
        $this->get(route('admin.recurring-tasks.index'))->assertOk()->assertSee('Controlla i livelli');
    }

    public function test_mileage_task_completes_from_data_and_resets_each_period(): void
    {
        $a = $this->vehicle('1001');
        $this->vehicle('1002');
        $s = $this->enable('mileage', due: 10);
        MileageLog::create(['vehicle_id' => $a->id, 'log_date' => '2026-05-03', 'mileage' => 100]);
        $service = app(RecurringTaskService::class);

        $status = $service->status($s);
        $this->assertSame([1, 2], [$status['done'], $status['total']]);
        $this->assertTrue($status['overdue']);
        $this->get(route('dashboard'))->assertSee('Rileva i km dei mezzi')->assertSee('in ritardo');

        Carbon::setTestNow('2026-06-02');
        $status = $service->status($s);
        $this->assertSame(0, $status['done']);
        $this->assertFalse($status['overdue']);
    }

    public function test_manual_task_is_checked_per_vehicle_with_author(): void
    {
        $a = $this->vehicle('1001');
        $this->vehicle('1002');
        $s = $this->enable('fluids');

        $this->get(route('admin.recurring-tasks.show', 'fluids'))->assertOk()->assertSee('1001');
        $this->post(route('admin.recurring-tasks.check', 'fluids'), ['vehicles' => [$a->id]])->assertRedirect();

        $this->assertSame($this->user->id, RecurringTaskCheck::sole()->user_id);
        $this->assertSame(1, app(RecurringTaskService::class)->status($s)['done']);

        $this->post(route('admin.recurring-tasks.check', 'fluids'), [])->assertRedirect();
        $this->assertDatabaseCount('recurring_task_checks', 0);
    }

    public function test_oxygen_applies_only_to_vehicles_that_need_it_and_other_groups_are_ignored(): void
    {
        $this->vehicle('1001', true);
        $this->vehicle('1002');
        $other = Group::create(['name' => 'Altro', 'invite_code' => 'ZZZZ9999']);
        $foreign = $this->vehicle('1003', true, $other->id);
        $s = $this->enable('oxygen');

        $this->assertSame(1, app(RecurringTaskService::class)->status($s)['total']);
        $this->post(route('admin.recurring-tasks.check', 'oxygen'), ['vehicles' => [$foreign->id]]);
        $this->assertDatabaseCount('recurring_task_checks', 0);
    }

    public function test_settings_are_saved_per_group(): void
    {
        $this->put(route('admin.recurring-tasks.update'), ['tasks' => [
            'mileage' => ['enabled' => '1', 'period' => 'quarterly', 'due_days' => '15'],
            'bogus' => ['enabled' => '1', 'period' => 'monthly'],
        ]])->assertRedirect();

        $s = RecurringTaskSetting::sole();
        $this->assertSame(['mileage', 'quarterly', 15], [$s->task_key, $s->period, $s->due_days]);
        $this->assertSame('2026-04-01', app(RecurringTaskService::class)->range('quarterly')[0]->toDateString());
    }

    public function test_disabled_or_automatic_task_has_no_checklist(): void
    {
        $this->enable('mileage');

        $this->get(route('admin.recurring-tasks.show', 'fluids'))->assertNotFound();
        $this->get(route('admin.recurring-tasks.show', 'mileage'))->assertNotFound();
    }

    public function test_member_cannot_access(): void
    {
        $this->actingAs(User::factory()->withRole('member')->create());

        $this->get(route('admin.recurring-tasks.index'))->assertForbidden();
        $this->put(route('admin.recurring-tasks.update'), ['tasks' => []])->assertForbidden();
    }
}
