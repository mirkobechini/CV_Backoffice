<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Deadline;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Group;
use App\Models\SyncTombstone;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    private Group $ga;

    private Group $gb;

    private User $ua;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ga = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $this->gb = Group::create(['name' => 'Gruppo B', 'invite_code' => 'BBBB2222']);
        $this->ua = User::factory()->create();
        $this->ga->addUser($this->ua, Group::ROLE_SOTTOCAPO);
    }

    private function veh(string $code, ?Group $g = null): Vehicle
    {
        $b = Brand::firstOrCreate(['name' => 'Fiat']);
        $m = CarModel::firstOrCreate(['name' => 'Ducato', 'brand_id' => $b->id]);
        $t = VehicleType::firstOrCreate(['name' => 'Ambulanza'], ['first_inspection_months' => 48, 'regular_inspection_months' => 24]);

        return Vehicle::create([
            'license_plate' => 'AB'.$code.'CD', 'internal_code' => $code, 'brand_id' => $b->id,
            'car_model_id' => $m->id, 'vehicle_type_id' => $t->id,
            'immatricolation_date' => '2024-01-01', 'group_id' => ($g ?? $this->ga)->id,
        ]);
    }

    private function equip(?Vehicle $v = null): Equipment
    {
        $t = EquipmentType::firstOrCreate(['name' => 'Estintore'], ['first_inspection_months' => 6, 'regular_inspection_months' => 6]);

        return Equipment::create(['name' => 'Estintore', 'equipment_type_id' => $t->id, 'vehicle_id' => $v?->id]);
    }

    private function pull(string $r, ?string $since = null, ?User $u = null, int $limit = 100)
    {
        $this->app['auth']->forgetGuards();
        $q = http_build_query(array_filter(['since' => $since, 'limit' => $limit]));

        return $this->withToken(($u ?? $this->ua)->createToken('t')->plainTextToken)->getJson("/api/v1/sync/$r?$q");
    }

    public function test_requires_authentication_and_known_resource(): void
    {
        $this->getJson('/api/v1/sync/vehicles')->assertUnauthorized();
        $this->pull('users')->assertNotFound();
    }

    public function test_snapshot_returns_only_own_group_with_names(): void
    {
        $mine = $this->veh('0001');
        $this->veh('0002', $this->gb);

        $r = $this->pull('vehicles')->assertOk();

        $this->assertSame([$mine->id], array_column($r->json('data'), 'id'));
        $this->assertSame('Fiat', $r->json('data.0.brand'));
        $this->assertSame($this->ga->id, $r->json('group_id'));
        $this->assertSame([], $r->json('deleted'));
        $this->assertFalse($r->json('has_more'));
    }

    public function test_delta_returns_only_changes_after_cursor(): void
    {
        $a = $this->veh('0001');
        $b = $this->veh('0002');
        $cursor = $this->pull('vehicles')->json('cursor');

        $this->assertSame([], $this->pull('vehicles', $cursor)->json('data'));

        $this->travel(5)->seconds();
        $b->update(['color' => 'rosso']);
        $this->veh('0003');

        $ids = array_column($this->pull('vehicles', $cursor)->json('data'), 'id');
        $this->assertCount(2, $ids);
        $this->assertNotContains($a->id, $ids);
        $this->assertContains($b->id, $ids);
    }

    public function test_pagination_with_identical_updated_at_has_no_gaps_or_duplicates(): void
    {
        foreach (['0001', '0002', '0003', '0004', '0005'] as $c) {
            $this->veh($c);
        }
        DB::table('vehicles')->update(['updated_at' => '2026-01-01 10:00:00']);

        $seen = [];
        $cursor = null;
        do {
            $r = $this->pull('vehicles', $cursor, null, 2)->assertOk();
            $seen = array_merge($seen, array_column($r->json('data'), 'id'));
            $cursor = $r->json('cursor');
        } while ($r->json('has_more'));

        $this->assertCount(5, $seen);
        $this->assertCount(5, array_unique($seen));
    }

    public function test_soft_deleted_vehicle_and_its_children_are_reported_as_deleted(): void
    {
        $v = $this->veh('0001');
        $d = Deadline::create(['vehicle_id' => $v->id, 'type' => Deadline::TYPE_MINISTERIAL, 'due_date' => '2030-06-01']);
        $vc = $this->pull('vehicles')->json('cursor');
        $dc = $this->pull('deadlines')->json('cursor');

        $all = Deadline::where('vehicle_id', $v->id)->pluck('id')->all();
        $this->assertContains($d->id, $all);

        $v->delete();

        $this->assertSame([$v->id], array_column($this->pull('vehicles', $vc)->json('deleted'), 'id'));
        $this->assertEqualsCanonicalizing($all, array_column($this->pull('deadlines', $dc)->json('deleted'), 'id'));
        $this->assertSame([], $this->pull('vehicles')->json('data'));
    }

    public function test_restored_vehicle_is_not_reported_as_deleted(): void
    {
        $v = $this->veh('0001');
        $cursor = $this->pull('vehicles')->json('cursor');
        $v->delete();
        $this->travel(5)->seconds();
        $v->restore();

        $r = $this->pull('vehicles', $cursor);
        $this->assertSame([], $r->json('deleted'));
        $this->assertSame([$v->id], array_column($r->json('data'), 'id'));
    }

    public function test_vehicle_moved_to_another_group_is_deleted_for_old_group_and_new_for_other(): void
    {
        $ub = User::factory()->create();
        $this->gb->addUser($ub, Group::ROLE_SOTTOCAPO);
        $v = $this->veh('0001');
        $cursor = $this->pull('vehicles')->json('cursor');
        $bCursor = $this->pull('vehicles', null, $ub)->json('cursor');

        $this->travel(5)->seconds();
        $v->update(['group_id' => $this->gb->id]);

        $old = $this->pull('vehicles', $cursor);
        $this->assertSame([$v->id], array_column($old->json('deleted'), 'id'));
        $this->assertSame([], $old->json('data'));
        $this->assertSame([$v->id], array_column($this->pull('vehicles', $bCursor, $ub)->json('data'), 'id'));
    }

    public function test_hard_deleted_equipment_is_reported_and_unassigned_equipment_is_shared(): void
    {
        $v = $this->veh('0001');
        $mine = $this->equip($v);
        $shared = $this->equip();
        $cursor = $this->pull('equipment')->json('cursor');

        $ids = array_column($this->pull('equipment')->json('data'), 'id');
        $this->assertEqualsCanonicalizing([$mine->id, $shared->id], $ids);

        $mine->delete();

        $this->assertSame([$mine->id], array_column($this->pull('equipment', $cursor)->json('deleted'), 'id'));
    }

    public function test_equipment_of_other_group_is_not_visible(): void
    {
        $this->equip($this->veh('0002', $this->gb));

        $this->assertSame([], $this->pull('equipment')->json('data'));
    }

    public function test_invalid_expired_or_foreign_group_cursor_requests_resync(): void
    {
        $this->veh('0001');
        $cursor = $this->pull('vehicles')->json('cursor');

        $this->pull('vehicles', 'non-un-cursore')->assertStatus(410)->assertJson(['resync' => true]);

        $ub = User::factory()->create();
        $this->gb->addUser($ub, Group::ROLE_SOTTOCAPO);
        $this->pull('vehicles', $cursor, $ub)->assertStatus(410);

        $this->travel(config('sync.tombstone_days') + 1)->days();
        $this->pull('vehicles', $cursor)->assertStatus(410);
    }

    public function test_user_without_group_gets_nothing(): void
    {
        $this->veh('0001');
        $u = User::factory()->create();

        $r = $this->pull('vehicles', null, $u)->assertOk();

        $this->assertSame([], $r->json('data'));
        $this->assertNull($r->json('group_id'));
    }

    public function test_query_count_does_not_grow_with_rows(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->veh("00$i");
        }
        DB::enableQueryLog();
        $this->pull('vehicles');
        $few = count(DB::getQueryLog());

        for ($i = 4; $i <= 12; $i++) {
            $this->veh("00$i");
        }
        DB::flushQueryLog();
        $this->pull('vehicles');

        $this->assertSame($few, count(DB::getQueryLog()));
    }

    public function test_prune_command_removes_only_old_tombstones(): void
    {
        $old = SyncTombstone::create(['resource' => 'vehicles', 'record_id' => 1, 'group_id' => 1]);
        $old->forceFill(['created_at' => now()->subDays(config('sync.tombstone_days') + 1)])->save();
        $new = SyncTombstone::create(['resource' => 'vehicles', 'record_id' => 2, 'group_id' => 1]);

        $this->artisan('sync:prune-tombstones')->assertSuccessful();

        $this->assertDatabaseMissing('sync_tombstones', ['id' => $old->id]);
        $this->assertDatabaseHas('sync_tombstones', ['id' => $new->id]);
    }
}
