<?php

namespace Tests\Feature;

use App\Mail\GroupInviteMail;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GroupControllerTest extends TestCase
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

    public function test_join_group_with_valid_code(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);

        $response = $this->actingAs($user)->post(route('admin.groups.join'), [
            'invite_code' => 'AAAA1111',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('group_user', [
            'user_id' => $user->id,
            'group_id' => $group->id,
            'role' => Group::ROLE_MEMBER,
        ]);
    }

    public function test_rejoining_own_group_does_not_downgrade_capo(): void
    {
        // Group::addUser()/syncWithoutDetaching() aggiorna il ruolo anche
        // per un utente già nel gruppo: senza una guardia in join(), un
        // capo che riusa un vecchio link di invito (es. un segnalibro)
        // veniva silenziosamente retrocesso a membro semplice.
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->post(route('admin.groups.join'), [
            'invite_code' => 'AAAA1111',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('group_user', [
            'user_id' => $capo->id,
            'group_id' => $group->id,
            'role' => Group::ROLE_CAPO,
        ]);
    }

    public function test_join_group_with_invalid_code_fails(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.groups.join'), [
            'invite_code' => 'INVALID',
        ]);

        $response->assertSessionHasErrors('invite_code');
    }

    public function test_capo_can_update_member_role(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($capo)->patch(route('admin.groups.role', [$group, $member]), [
            'role' => 'sottocapo',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('group_user', [
            'user_id' => $member->id,
            'group_id' => $group->id,
            'role' => 'sottocapo',
        ]);
    }

    public function test_member_cannot_update_roles(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);
        $group->addUser($other, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->patch(route('admin.groups.role', [$group, $other]), [
            'role' => 'sottocapo',
        ]);

        $response->assertForbidden();
    }

    public function test_cannot_demote_last_capo(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.role', [$group, $capo]), [
            'role' => 'member',
        ]);

        $response->assertForbidden();
        $this->assertEquals(Group::ROLE_CAPO, $capo->roleIn($group->fresh()));
    }

    public function test_can_demote_capo_when_another_capo_exists(): void
    {
        $capo = User::factory()->create();
        $secondCapo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($secondCapo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.role', [$group, $secondCapo]), [
            'role' => 'member',
        ]);

        $response->assertRedirect();
        $this->assertEquals('member', $secondCapo->roleIn($group->fresh()));
    }

    public function test_capo_can_remove_member(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);
        // Il membro deve appartenere ad almeno un altro gruppo: non si può
        // rimuoverlo dal suo unico gruppo (vedi audit sicurezza 2026-10-09).
        $otherGroup = Group::create(['name' => 'Gruppo B', 'invite_code' => 'BBBB2222']);
        $otherGroup->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($capo)->delete(route('admin.groups.remove-member', [$group, $member]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('group_user', [
            'user_id' => $member->id,
            'group_id' => $group->id,
        ]);
    }

    public function test_cannot_remove_capo(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->delete(route('admin.groups.remove-member', [$group, $capo]));

        $response->assertForbidden();
    }

    public function test_capo_can_delete_user_whose_only_group_is_this_one(): void
    {
        // Complemento di test_capo_can_remove_member(): lì il membro aveva
        // un altro gruppo, qui è l'unico — removeMember() lo avrebbe
        // bloccato (audit sicurezza 2026-10-09), ma l'eliminazione
        // dell'intero account resta permessa proprio perché non lo
        // lascia senza gruppo: lo elimina del tutto (issue-713 follow-up,
        // 2026-11-28).
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($capo)->delete(route('admin.groups.users.destroy', [$group, $member]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('group_user', ['user_id' => $member->id]);
    }

    public function test_cannot_delete_user_belonging_to_other_groups_too(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);
        $otherGroup = Group::create(['name' => 'Gruppo B', 'invite_code' => 'BBBB2222']);
        $otherGroup->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($capo)->delete(route('admin.groups.users.destroy', [$group, $member]));

        $response->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $member->id]);
    }

    public function test_cannot_delete_capo_account(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->delete(route('admin.groups.users.destroy', [$group, $capo]));

        $response->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $capo->id]);
    }

    public function test_member_cannot_delete_another_user(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $target = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);
        $group->addUser($target, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->delete(route('admin.groups.users.destroy', [$group, $target]));

        $response->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_cannot_delete_user_not_in_group(): void
    {
        $capo = User::factory()->create();
        $outsider = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->delete(route('admin.groups.users.destroy', [$group, $outsider]));

        $response->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $outsider->id]);
    }

    public function test_user_cannot_access_other_group(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);

        $response = $this->actingAs($user)->get(route('admin.groups.show', $group));

        $response->assertForbidden();
    }

    public function test_capo_can_regenerate_invite_code(): void
    {
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.invite-code', $group));

        $response->assertRedirect();
        $this->assertNotEquals('AAAA1111', $group->fresh()->invite_code);
        $this->assertNotNull($group->fresh()->invite_code);
    }

    public function test_member_cannot_regenerate_invite_code(): void
    {
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->patch(route('admin.groups.invite-code', $group));

        $response->assertForbidden();
    }

    public function test_cannot_update_role_of_user_not_in_group(): void
    {
        $capo = User::factory()->create();
        $outsider = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->patch(route('admin.groups.role', [$group, $outsider]), [
            'role' => 'sottocapo',
        ]);

        $response->assertNotFound();
    }

    public function test_cannot_remove_user_not_in_group(): void
    {
        $capo = User::factory()->create();
        $outsider = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->delete(route('admin.groups.remove-member', [$group, $outsider]));

        $response->assertNotFound();
    }

    public function test_capo_can_send_invite_via_email(): void
    {
        Mail::fake();
        $capo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);

        $response = $this->actingAs($capo)->post(route('admin.groups.invite', $group), [
            'email' => 'invitato@example.com',
        ]);

        $response->assertRedirect();
        Mail::assertSent(GroupInviteMail::class, function ($mail) {
            return $mail->hasTo('invitato@example.com');
        });
    }

    public function test_member_cannot_send_invite(): void
    {
        Mail::fake();
        $capo = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($member, Group::ROLE_MEMBER);

        $response = $this->actingAs($member)->post(route('admin.groups.invite', $group), [
            'email' => 'invitato@example.com',
        ]);

        $response->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_sottocapo_cannot_manage_invites_by_default(): void
    {
        $capo = User::factory()->create();
        $sottocapo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($sottocapo, Group::ROLE_SOTTOCAPO);

        $response = $this->actingAs($sottocapo)->patch(route('admin.groups.invite-code', $group));

        $response->assertForbidden();
    }

    public function test_sottocapo_can_manage_invites_once_capo_enables_it(): void
    {
        $capo = User::factory()->create();
        $sottocapo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($sottocapo, Group::ROLE_SOTTOCAPO);

        $this->actingAs($capo)->patch(route('admin.groups.invite-permission.update', $group), [
            'sottocapo_can_manage_invites' => '1',
        ])->assertRedirect();

        $response = $this->actingAs($sottocapo)->patch(route('admin.groups.invite-code', $group));

        $response->assertRedirect();
        $this->assertNotEquals('AAAA1111', $group->fresh()->invite_code);
    }

    public function test_sottocapo_cannot_toggle_invite_permission(): void
    {
        $capo = User::factory()->create();
        $sottocapo = User::factory()->create();
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $group->addUser($capo, Group::ROLE_CAPO);
        $group->addUser($sottocapo, Group::ROLE_SOTTOCAPO);

        $response = $this->actingAs($sottocapo)->patch(route('admin.groups.invite-permission.update', $group), [
            'sottocapo_can_manage_invites' => '1',
        ]);

        $response->assertForbidden();
        $this->assertFalse($group->fresh()->sottocapo_can_manage_invites);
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
