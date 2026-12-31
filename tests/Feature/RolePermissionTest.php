<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Deadline;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Group;
use App\Models\Issue;
use App\Models\Notification;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;

    private Vehicle $vehicle;

    private function defaultGroup(): Group
    {
        return Group::firstOrCreate(['name' => 'Associazione di default'], ['invite_code' => Group::generateInviteCode()]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->group = $this->defaultGroup();
        $brand = Brand::create(['name' => 'MarcaSegreta']);
        $this->vehicle = Vehicle::create([
            'license_plate' => 'AB123CD', 'internal_code' => '4321', 'brand_id' => $brand->id,
            'car_model_id' => CarModel::create(['name' => 'ModelloSegreto', 'brand_id' => $brand->id])->id,
            'vehicle_type_id' => VehicleType::create(['name' => 'TipoSegreto'])->id,
            'fuel_type' => 'diesel', 'immatricolation_date' => '2024-01-01', 'group_id' => $this->group->id,
        ]);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $this->group->addUser($u, $role);

        return $u;
    }

    private function grant(string $role, string $area, string $level): void
    {
        RolePermission::create(['group_id' => $this->group->id, 'role' => $role, 'area' => $area, 'level' => $level]);
    }

    public function test_member_limited_vehicle_pages_show_only_basic_data_and_open_issues(): void
    {
        Issue::create(['vehicle_id' => $this->vehicle->id, 'description' => 'Freno rumoroso', 'status' => 'in_progress']);
        $closed = Issue::create(['vehicle_id' => $this->vehicle->id, 'description' => 'Vecchio guasto', 'status' => 'closed']);
        $this->actingAs($this->user(Group::ROLE_MEMBER));

        foreach ([route('admin.vehicles.index'), route('admin.vehicles.show', $this->vehicle)] as $url) {
            $this->get($url)->assertOk()->assertSee('4321')->assertSee('AB123CD')
                ->assertDontSee('MarcaSegreta')->assertDontSee('ModelloSegreto')->assertDontSee('TipoSegreto');
        }
        $this->get(route('admin.issues.index'))->assertOk()->assertSee('Freno rumoroso')->assertDontSee('Vecchio guasto');
        $this->get(route('admin.issues.show', $closed))->assertNotFound();
    }

    public function test_member_limited_equipment_pages(): void
    {
        $e = Equipment::create([
            'equipment_type_id' => EquipmentType::create(['name' => 'Barella'])->id,
            'name' => 'Barella 1', 'vehicle_id' => $this->vehicle->id,
        ]);

        $this->actingAs($this->user(Group::ROLE_MEMBER))
            ->get(route('admin.equipments.show', $e))->assertOk()->assertSee('Barella 1')->assertSee('4321');
    }

    public function test_member_is_blocked_by_url_from_areas_without_permission(): void
    {
        $this->actingAs($this->user(Group::ROLE_MEMBER));

        foreach ([
            route('admin.deadlines.index'), route('admin.statistics.index'), route('admin.maintenance-records.index'),
            route('admin.fuel-logs.index'), route('admin.tires.index'), route('admin.documents.index'),
            route('admin.vehicles.pdf', $this->vehicle), route('admin.csv.export', 'vehicles'),
            route('admin.permissions.index'), route('admin.issues.create'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->getJson('/api/vehicles')->assertForbidden();
        $this->getJson('/api/v1/sync/deadlines')->assertForbidden();
    }

    public function test_granted_view_opens_pages_but_not_changes(): void
    {
        $this->grant(Group::ROLE_MEMBER, 'deadlines', 'view');
        $this->actingAs($this->user(Group::ROLE_MEMBER));

        $this->get(route('admin.deadlines.index'))->assertOk();
        $this->get(route('admin.deadlines.create'))->assertForbidden();
    }

    public function test_granted_edit_lets_member_create_issue(): void
    {
        $this->grant(Group::ROLE_MEMBER, 'issues', 'edit');

        $this->actingAs($this->user(Group::ROLE_MEMBER))->get(route('admin.issues.create'))->assertOk();
    }

    public function test_restricted_sottocapo_can_view_but_not_edit(): void
    {
        $this->grant(Group::ROLE_SOTTOCAPO, 'deadlines', 'view');
        $d = Deadline::create(['vehicle_id' => $this->vehicle->id, 'type' => Deadline::TYPE_TAGLIANDO, 'due_date' => today()]);
        $this->actingAs($this->user(Group::ROLE_SOTTOCAPO));

        $this->get(route('admin.deadlines.index'))->assertOk();
        $this->delete(route('admin.deadlines.destroy', $d))->assertForbidden();
        $this->get(route('admin.vehicles.create'))->assertOk();
    }

    public function test_only_capo_manages_permissions(): void
    {
        $this->actingAs($this->user(Group::ROLE_SOTTOCAPO))->get(route('admin.permissions.index'))->assertForbidden();

        $this->actingAs($this->user(Group::ROLE_CAPO));
        $this->get(route('admin.permissions.index'))->assertOk();
        $this->put(route('admin.permissions.update'), ['levels' => [
            'member' => ['tires' => 'view', 'statistics' => 'edit', 'fleet' => 'limited'],
            'capo' => ['tires' => 'none'],
        ]])->assertRedirect();

        $this->assertSame('view', RolePermission::where(['role' => 'member', 'area' => 'tires'])->value('level'));
        $this->assertDatabaseMissing('role_permissions', ['area' => 'statistics']);
        $this->assertDatabaseMissing('role_permissions', ['area' => 'fleet']);
        $this->assertDatabaseMissing('role_permissions', ['role' => 'capo']);
    }

    public function test_activity_log_and_settings_are_capo_only(): void
    {
        $this->actingAs($this->user(Group::ROLE_SOTTOCAPO));
        $this->get(route('admin.activity-log.index'))->assertForbidden();
        $this->get(route('admin.settings.index'))->assertForbidden();

        $this->actingAs($this->user(Group::ROLE_CAPO));
        $this->get(route('admin.activity-log.index'))->assertOk();
        $this->get(route('admin.settings.index'))->assertOk();
    }

    public function test_notifications_respect_area_permissions(): void
    {
        Issue::create(['vehicle_id' => $this->vehicle->id, 'description' => 'Freno', 'status' => 'open']);
        $this->grant(Group::ROLE_SOTTOCAPO, 'issues', 'none');
        $sottocapo = $this->user(Group::ROLE_SOTTOCAPO);
        $capo = $this->user(Group::ROLE_CAPO);

        $this->artisan('app:generate-notifications')->assertSuccessful();

        $this->assertTrue(Notification::where('user_id', $capo->id)->where('title', 'like', '%uasto%')->exists());
        $this->assertFalse(Notification::where('user_id', $sottocapo->id)->where('title', 'like', '%uasto%')->exists());
    }
}
