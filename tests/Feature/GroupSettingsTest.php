<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GroupSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_user_groups(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($user, Group::ROLE_CAPO);

        $response = $this->actingAs($user)->get(route('admin.groups.index'));
        $response->assertOk();
        $response->assertSee('Gruppo A');
    }

    public function test_group_create_and_destroy_routes_no_longer_exist_in_admin(): void
    {
        $this->assertFalse(Route::has('admin.groups.create'));
        $this->assertFalse(Route::has('admin.groups.store'));
        $this->assertFalse(Route::has('admin.groups.destroy'));
    }

    public function test_capo_can_rename_group(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.update', $group), [
            'name' => 'Nuova Associazione',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'name' => 'Nuova Associazione',
        ]);
    }

    public function test_member_cannot_rename_group(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $member = User::factory()->create();
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->patch(route('admin.groups.update', $group), [
            'name' => 'Nuova Associazione',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'name' => 'Gruppo A',
        ]);
    }

    public function test_capo_can_update_tire_season_switch_dates(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.tire-season.update', $group), [
            'winter_switch_month' => 11,
            'winter_switch_day' => 1,
            'summer_switch_month' => 4,
            'summer_switch_day' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'winter_switch_date' => '11-01',
            'summer_switch_date' => '04-01',
        ]);
    }

    public function test_member_cannot_update_tire_season_switch_dates(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $member = User::factory()->create();
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->patch(route('admin.groups.tire-season.update', $group), [
            'winter_switch_month' => 11,
            'winter_switch_day' => 1,
            'summer_switch_month' => 4,
            'summer_switch_day' => 1,
        ]);

        $response->assertForbidden();
    }

    public function test_tire_season_switch_dates_reject_invalid_day_for_month(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.tire-season.update', $group), [
            'winter_switch_month' => 2,
            'winter_switch_day' => 30,
            'summer_switch_month' => 4,
            'summer_switch_day' => 15,
        ]);

        $response->assertSessionHasErrors(['winter_switch_day']);
    }

    public function test_capo_cannot_update_tire_season_dates_of_another_groups(): void
    {
        $capoA = User::factory()->create();
        $groupA = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $groupA->addUser($capoA, Group::ROLE_CAPO);

        $groupB = Group::create(['name' => 'Gruppo B', 'invite_code' => 'BBBB2222']);

        $response = $this->actingAs($capoA)->patch(route('admin.groups.tire-season.update', $groupB), [
            'winter_switch_month' => 11,
            'winter_switch_day' => 1,
            'summer_switch_month' => 4,
            'summer_switch_day' => 1,
        ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_access_other_group(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);

        $response = $this->actingAs($user)->get(route('admin.groups.show', $group));

        $response->assertForbidden();
    }

    public function test_member_cannot_reach_impostazioni_tab(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->get(route('admin.groups.show', ['group' => $group, 'tab' => 'impostazioni']));

        $response->assertOk();
        $response->assertDontSee(__('Cambio gomme stagionale'));
        $response->assertDontSee(__('Codice invito'));
    }

    public function test_sottocapo_sees_tire_season_in_day_month_format(): void
    {
        $capo = User::factory()->create();
        $sottocapo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($sottocapo, Group::ROLE_SOTTOCAPO);
        $group->update(['winter_switch_date' => '11-15', 'summer_switch_date' => '04-01']);

        $response = $this->actingAs($sottocapo)->get(route('admin.groups.show', ['group' => $group, 'tab' => 'impostazioni']));

        $response->assertOk();
        $response->assertSee('15/11', false);
        $response->assertSee('1/4', false);
        $response->assertDontSee('11-15');
    }
}
