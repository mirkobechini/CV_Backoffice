<?php

namespace Tests\Feature\Crud;

use App\Models\AppointmentPreset;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentPresetCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->withRole('admin')->create();
    }

    private function wash(array $o = []): AppointmentPreset
    {
        return AppointmentPreset::create($o + [
            'name' => 'Lavaggio',
            'activity_type' => 'Lavaggio',
            'cost' => 12.5,
            'notes' => 'Interno ed esterno',
            'same_day_return' => true,
        ]);
    }

    public function test_pages_are_reachable(): void
    {
        $u = $this->admin();
        $p = $this->wash();

        $this->actingAs($u)->get(route('admin.appointment-presets.index'))->assertOk()->assertSee('Lavaggio');
        $this->actingAs($u)->get(route('admin.appointment-presets.create'))->assertOk();
        $this->actingAs($u)->get(route('admin.appointment-presets.edit', $p))->assertOk();
    }

    public function test_store_update_and_destroy(): void
    {
        $u = $this->admin();
        $prov = Provider::create(['name' => 'Lavaggio Rossi', 'type' => 'Lavaggio']);

        $this->actingAs($u)->post(route('admin.appointment-presets.store'), [
            'name' => 'Lavaggio', 'activity_type' => 'Lavaggio', 'provider_id' => $prov->id,
            'cost' => '10', 'same_day_return' => '1',
        ])->assertRedirect(route('admin.appointment-presets.index'));

        $p = AppointmentPreset::first();
        $this->assertTrue($p->same_day_return);
        $this->assertSame($prov->id, $p->provider_id);

        $this->actingAs($u)->put(route('admin.appointment-presets.update', $p), [
            'name' => 'Lavaggio+', 'activity_type' => 'Lavaggio', 'same_day_return' => '0',
        ])->assertRedirect();
        $this->assertSame('Lavaggio+', $p->fresh()->name);
        $this->assertFalse($p->fresh()->same_day_return);

        $this->actingAs($u)->delete(route('admin.appointment-presets.destroy', $p))->assertRedirect();
        $this->assertDatabaseCount('appointment_presets', 0);
    }

    public function test_invalid_activity_type_is_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.appointment-presets.store'), [
            'name' => 'X', 'activity_type' => 'Inesistente',
        ])->assertSessionHasErrors('activity_type');
    }

    public function test_member_cannot_manage_presets(): void
    {
        $m = User::factory()->withRole('member')->create();

        $this->actingAs($m)->get(route('admin.appointment-presets.create'))->assertForbidden();
        $this->actingAs($m)->post(route('admin.appointment-presets.store'), [
            'name' => 'X', 'activity_type' => 'Lavaggio',
        ])->assertForbidden();
    }

    public function test_create_form_is_prefilled_from_preset(): void
    {
        $prov = Provider::create(['name' => 'Lavaggio Rossi', 'type' => 'Lavaggio']);
        $p = $this->wash(['provider_id' => $prov->id]);
        $today = today()->toDateString();

        $html = $this->actingAs($this->admin())
            ->get(route('admin.maintenance-records.create', ['preset' => $p->id]))
            ->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/value="'.$prov->id.'"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/name="appointment_date" value="'.$today.'"/', $html);
        $this->assertMatchesRegularExpression('/name="return_date" value="'.$today.'"/', $html);
        $this->assertMatchesRegularExpression('/name="cost" value="12.50"/', $html);
        $this->assertStringContainsString('Interno ed esterno', $html);
        $this->assertMatchesRegularExpression('/value="Lavaggio"\s+selected/', $html);
    }

    public function test_preset_without_same_day_return_leaves_return_date_empty(): void
    {
        $p = $this->wash(['same_day_return' => false]);

        $html = $this->actingAs($this->admin())
            ->get(route('admin.maintenance-records.create', ['preset' => $p->id]))->getContent();

        $this->assertMatchesRegularExpression('/name="return_date" value=""/', $html);
    }

    public function test_unknown_preset_is_ignored(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.maintenance-records.create', ['preset' => 9999]))->assertOk();
    }

    public function test_presets_appear_in_new_appointment_menu(): void
    {
        $p = $this->wash();

        $this->actingAs($this->admin())->get(route('admin.maintenance-records.index'))
            ->assertSee('preset='.$p->id, false);
    }
}
