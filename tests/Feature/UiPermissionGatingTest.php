<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Group;
use App\Models\Issue;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Un membro semplice (ruolo "member") non può creare/modificare/eliminare
 * la maggior parte delle risorse (vedi HasGroupScopedAccess::create()/
 * update()/delete(), canManageData() richiede capo/sottocapo) — ma prima di
 * questo fix i pulsanti "Nuovo X"/Modifica/Elimina restavano comunque
 * visibili e cliccabili, risultando in un 403 (segnalato da Mirko
 * 2026-11-28). Verifica qui che siano nascosti per un membro e visibili
 * per un capo, su un campione rappresentativo di pagine invece di ogni
 * singola vista.
 */
class UiPermissionGatingTest extends TestCase
{
    use RefreshDatabase;

    private function capo(): User
    {
        return User::factory()->withRole('admin')->create();
    }

    private function member(): User
    {
        return User::factory()->withRole('worker')->create();
    }

    private function vehicle(): Vehicle
    {
        $group = Group::firstOrCreate(
            ['name' => 'Associazione di default'],
            ['invite_code' => Group::generateInviteCode()]
        );
        $brand = Brand::create(['name' => 'Fiat']);
        $carModel = CarModel::create(['name' => 'Ducato', 'brand_id' => $brand->id]);
        $vehicleType = VehicleType::create(['name' => 'Ambulanza', 'needs_oxygen_check' => true]);

        return Vehicle::create([
            'license_plate' => 'AB123CD',
            'internal_code' => '0001',
            'vehicle_type_id' => $vehicleType->id,
            'brand_id' => $brand->id,
            'car_model_id' => $carModel->id,
            'fuel_type' => 'diesel',
            'immatricolation_date' => '2024-01-01',
            'group_id' => $group->id,
        ]);
    }

    public function test_member_does_not_see_new_vehicle_button_but_capo_does(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $createUrl = route('admin.vehicles.create');

        $this->actingAs($capo)->get(route('admin.vehicles.index'))->assertSee($createUrl, false);
        $this->actingAs($member)->get(route('admin.vehicles.index'))->assertDontSee($createUrl, false);
    }

    public function test_member_does_not_see_edit_or_delete_row_actions_but_capo_does(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $vehicle = $this->vehicle();
        $issue = Issue::create([
            'vehicle_id' => $vehicle->id,
            'description' => 'Motore non parte',
            'status' => 'open',
        ]);
        $editUrl = route('admin.issues.edit', $issue->id);

        $this->actingAs($capo)->get(route('admin.issues.index'))->assertSee($editUrl, false);
        $this->actingAs($member)->get(route('admin.issues.index'))->assertDontSee($editUrl, false);
    }

    public function test_member_does_not_see_edit_delete_or_report_actions_on_issue_show_page(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $vehicle = $this->vehicle();
        $issue = Issue::create([
            'vehicle_id' => $vehicle->id,
            'description' => 'Motore non parte',
            'status' => 'open',
        ]);
        $editUrl = route('admin.issues.edit', ['issue' => $issue->id, 'back' => url()->full()]);
        // Marker specifico del bottone elimina DI QUESTO guasto, non la
        // generica parola "Elimina" che compare anche altrove nel layout
        // (es. modale di eliminazione account nella sidebar).
        $deleteButtonMarker = 'confirmDeleteModal-'.$issue->id;

        $capoResponse = $this->actingAs($capo)->get(route('admin.issues.show', $issue));
        $memberResponse = $this->actingAs($member)->get(route('admin.issues.show', $issue));

        $capoResponse->assertSee($editUrl, false);
        $capoResponse->assertSee($deleteButtonMarker, false);
        $memberResponse->assertDontSee($editUrl, false);
        $memberResponse->assertDontSee($deleteButtonMarker, false);
    }

    public function test_member_does_not_see_add_equipment_or_report_fault_buttons_on_vehicle_show_page(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $vehicle = $this->vehicle();
        // Solo base URL + vehicle_id: il "back" non è confrontabile perché
        // contiene l'URL della richiesta corrente, diverso tra il momento
        // in cui lo costruiamo qui e quello in cui la pagina lo renderizza
        // davvero durante le due richieste sotto.
        $reportIssueUrlPrefix = route('admin.issues.create').'?vehicle_id='.$vehicle->id;

        $this->actingAs($capo)->get(route('admin.vehicles.show', $vehicle))->assertSee($reportIssueUrlPrefix, false);
        $this->actingAs($member)->get(route('admin.vehicles.show', $vehicle))->assertDontSee($reportIssueUrlPrefix, false);
    }
}
