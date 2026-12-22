<?php

namespace Tests\Feature;

use App\Mail\GroupInviteMail;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GroupInviteTest extends TestCase
{
    use RefreshDatabase;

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
}
